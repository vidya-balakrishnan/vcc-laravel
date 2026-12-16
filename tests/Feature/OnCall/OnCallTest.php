<?php

declare(strict_types=1);

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Support\OnCallDatabase;

beforeEach(function (): void {
    config(['vcc.on_call.write_enabled' => true]);
    Carbon::setTestNow('2026-12-16 15:30:00');
    $this->site = Site::factory()->create(['siteName' => 'Atlanta']);
    $this->admin = User::factory()->siteAdmin()->create(['site' => $this->site->id, 'username' => 'dana.admin']);
    $this->client = User::factory()->create(['site' => $this->site->id, 'account' => '1001', 'onCall' => true, 'username' => 'acme.client']);

    $this->oa = OnCallDatabase::for($this->site)
        ->account(5, '1001', 'Acme Plumbing')->account(6, '2002', 'Other Co')
        ->did(50, 5, 'Acme Main', '+18005550100')->did(60, 6, 'Other Main', '8005550200')
        ->carrier(1, 'Verizon', 'vtext.com')->carrier(2, 'Atlanta SMS', 'atl.2waysms.answernet.com')
        ->employee(100, 50, 'Zoe Tech', ['sort' => 1, 'special_instructions' => 'Call after 8pm only'])
        ->employee(101, 50, 'Adam Lead', ['sort' => 1, 'gender' => 2])
        ->employee(102, 50, 'Gone Person', ['deleted' => 1])
        ->employee(200, 60, 'Other Person')
        ->contact(1000, 101, 1, 'Phone', '4045550100', ['ext' => '12'])
        ->contact(1001, 101, 3, 'Text', '8005550100_4045550111@atl.2waysms.answernet.com')
        ->contact(1002, 101, 7, 'Pager', '5550199')
        ->callList(300, 50, 'After hours')
        ->schedule(400, 300, '4', '100,101', ['start_day' => 51700, 'end_day' => 80800])
        ->schedule(401, 300, '2', '101', ['check_days' => 1, 'mon' => 1, 'wed' => 1, 'start_time' => '08:00:00', 'end_time' => '17:30:00'])
        ->schedule(402, 300, '1', '100', ['deleted' => 1])
        ->callList(301, 50, 'Old list', ['deleted' => 1])
        ->callList(302, 50, 'Paused', ['inactive' => 1])
        ->callList(310, 60, 'Other list')
        ->schedule(410, 310, '1', '200');
});

afterEach(fn() => Carbon::setTestNow());

/**
 * @return array<string, mixed>
 */
function employeeForm(array $overrides = []): array
{
    return [...['did' => 50, 'name' => 'New Person', 'sort' => 3, 'gender' => 1, 'special_instructions' => 'Prefers text', 'contacts' => []], ...$overrides];
}

describe('access (.NET OnCall/Index)', function (): void {
    it('needs the On call permission or an admin account', function (): void {
        $plain = User::factory()->create(['site' => $this->site->id, 'account' => '1001']);

        $this->actingAs($plain)->get('/on-call')->assertForbidden();
        $this->actingAs($plain)->post('/on-call/employees', employeeForm())->assertForbidden();
        $this->actingAs($this->admin)->get('/on-call')->assertOk();
        $this->actingAs($this->client)->get('/on-call')->assertOk();
    });

    it('shows On-Call in the menu only to those who can use it', function (): void {
        $this->actingAs($this->client)->get('/dashboard')->assertSee(route('on-call.index'));
        $this->actingAs(User::factory()->create(['site' => $this->site->id]))->get('/dashboard')->assertDontSee(route('on-call.index'));
    });

    it('lists every account of the site for admins', function (): void {
        $this->actingAs($this->admin)->get('/on-call')->assertSeeInOrder(['1001 - Acme Plumbing', '2002 - Other Co']);
    });

    it('opens a client\'s only account straight away', function (): void {
        $this->actingAs($this->client)->get('/on-call')->assertOk()->assertSee('Acme Main')->assertDontSee('Other Co')->assertDontSee('Select an account');
    });

    it('keeps clients to their own accounts on every page (.NET accepted any id)', function (string $method, string $url, array $data = []): void {
        $this->actingAs($this->client)->call($method, $url, $data)->assertNotFound();
        expect($this->oa->row('ccact_employees', 200)['deleted'])->toBe(0)
            ->and($this->oa->rows('ccact_call_lists'))->toHaveCount(4);
    })->with([
        'other DID page' => ['GET', '/on-call/employees/create?did=60'],
        'other employee' => ['GET', '/on-call/employees/200/edit'],
        'add to other DID' => ['POST', '/on-call/employees', ['did' => 60, 'name' => 'X', 'gender' => 0]],
        'delete other employee' => ['DELETE', '/on-call/employees/200'],
        'other list' => ['GET', '/on-call/lists/310/edit'],
        'add list to other DID' => ['POST', '/on-call/lists', ['did' => 60, 'title' => 'X', 'type' => '1']],
        'delete other list' => ['DELETE', '/on-call/lists/310'],
        'schedule of other list' => ['DELETE', '/on-call/lists/300/schedules/410'],
    ]);

    it('ignores another account\'s DID in the page address', function (): void {
        $this->actingAs($this->client)->get('/on-call?did=60')->assertOk()->assertDontSee('Other Person');
    });
});

describe('browsing (.NET loadDIDs / loadEmployees / loadOnCallLists)', function (): void {
    it('lists the DID\'s employees by sort then name', function (): void {
        $this->actingAs($this->admin)->get('/on-call?account=5&did=50')->assertOk()
            ->assertSeeInOrder(['Adam Lead', 'Zoe Tech'])->assertSee('Call after 8pm only')->assertDontSee('Gone Person');
    });

    it('lists on-call lists with their schedules and people in calling order', function (): void {
        $this->actingAs($this->admin)->get('/on-call?account=5&did=50&tab=lists')->assertOk()
            ->assertSee('After hours')->assertDontSee('Old list')->assertDontSee('Paused')
            ->assertSee('Friday 5:00 PM - Monday 8:00 AM')->assertSee('Mon, Wed 8:00 AM - 5:30 PM')
            ->assertSeeInOrder(['Friday 5:00 PM', 'Zoe Tech', 'Adam Lead'])->assertDontSee('Default (all the time)');
    });
});

describe('employees (.NET saveEmployee / deleteEmployee)', function (): void {
    it('adds an employee with contacts in order and records it in the account history', function (): void {
        $this->actingAs($this->client)->post('/on-call/employees', employeeForm(['contacts' => [
            'a' => ['type' => 1, 'contact' => '(404) 555-0123', 'ext' => '45'],
            'b' => ['type' => 3, 'contact' => 'new@example.com'],
            'c' => ['type' => 5, 'contact' => '4045550199', 'carrier' => 1],
            'd' => ['type' => 5, 'contact' => '4045550188', 'carrier' => 2],
            'e' => ['type' => 1, 'contact' => ''],
        ]]))->assertRedirect('/on-call?account=5&did=50&tab=employees');

        $employee = collect($this->oa->rows('ccact_employees'))->firstWhere('name', 'New Person');
        expect($employee)->toMatchArray(['account_id' => 5, 'did_id' => 50, 'sort' => 3, 'gender' => 1, 'special_instructions' => 'Prefers text', 'hide_hold' => 0, 'hide_unsure' => 0, 'deleted' => 0, 'legacy' => 0]);

        $contacts = array_values(array_filter($this->oa->rows('ccact_employees_contacts'), fn($c) => $c['employee_id'] === $employee['id']));
        expect($contacts)->toHaveCount(4)
            ->and($contacts[0])->toMatchArray(['contact' => '4045550123', 'contact_type' => 1, 'label' => 'Phone', 'ext' => '45', 'sort' => 1, 'did_id' => 50, 'account_id' => 0, 'visible' => 1])
            ->and($contacts[1])->toMatchArray(['contact' => 'new@example.com', 'contact_type' => 3, 'label' => 'Email', 'sort' => 2])
            ->and($contacts[2])->toMatchArray(['contact' => '4045550199', 'contact_type' => 5, 'label' => 'Text', 'carrier_id' => 1, 'sort' => 3])
            ->and($contacts[3])->toMatchArray(['contact' => '8005550100_4045550188@atl.2waysms.answernet.com', 'contact_type' => 3, 'label' => 'Text', 'carrier_id' => null, 'sort' => 4]);

        $edit = $this->oa->rows('ccact_accounts_edits')[0];
        expect($edit)->toMatchArray(['account_id' => 5, 'did_id' => 50, 'employee_id' => $employee['id'], 'change_type' => 'edit', 'section' => 'employee', 'user_username' => 'VCC Portal - Client', 'created' => '2026-12-16 15:30:00', 'messages_summary_id' => 0]);
        $logged = unserialize($edit['description']);
        expect($logged['label'])->toBe(['Portal Edit'])
            ->and($logged['new_values'][0])->toContain('<br>Changed by: acme.client<br>Name: New Person')->toContain('Text: 4045550188 (Atlanta SMS)');
    });

    it('changes an employee, keeping contact types OpenAnswer added and removing ticked contacts', function (): void {
        $this->actingAs($this->admin)->put('/on-call/employees/101', employeeForm(['name' => 'Adam Lead Jr', 'contacts' => [
            'c1002' => ['id' => 1002, 'type' => 7, 'contact' => '5550200'],
            'c1000' => ['id' => 1000, 'type' => 1, 'contact' => '4045550101', 'ext' => ''],
            'c1001' => ['id' => 1001, 'type' => 5, 'contact' => '4045550111', 'carrier' => 2, 'remove' => '1'],
            'c9999' => ['id' => 9999, 'type' => 1, 'contact' => '1112223333'],
        ]]))->assertRedirect();

        expect($this->oa->row('ccact_employees', 101))->toMatchArray(['name' => 'Adam Lead Jr', 'sort' => 3, 'gender' => 1])
            ->and($this->oa->row('ccact_employees_contacts', 1002))->toMatchArray(['contact' => '5550200', 'contact_type' => 7, 'label' => 'Pager', 'sort' => 1])
            ->and($this->oa->row('ccact_employees_contacts', 1000))->toMatchArray(['contact' => '4045550101', 'ext' => null, 'sort' => 2])
            ->and($this->oa->row('ccact_employees_contacts', 1001))->toBe([])
            ->and(collect($this->oa->rows('ccact_employees_contacts'))->where('employee_id', 101))->toHaveCount(2)
            ->and($this->oa->rows('ccact_accounts_edits')[0]['user_username'])->toBe('VCC Portal - Site Admin');
    });

    it('shows a 2-way SMS contact as a text to the mobile number', function (): void {
        $this->actingAs($this->admin)->get('/on-call/employees/101/edit')->assertOk()
            ->assertSee('value="4045550111"', false)->assertSee('Pager')->assertSee('value="12"', false);
    });

    it('preselects the carrier named after the site for new texts', function (): void {
        $this->actingAs($this->admin)->get('/on-call/employees/create?did=50')->assertOk()
            ->assertSee('<option value="2" selected>Atlanta SMS</option>', false);
    });

    it('validates the employee and contacts', function (array $change, string $field): void {
        $this->actingAs($this->admin)->post('/on-call/employees', employeeForm($change))->assertSessionHasErrors($field);
        expect(collect($this->oa->rows('ccact_employees'))->where('name', 'New Person'))->toBeEmpty();
    })->with([
        'no name' => [['name' => ''], 'name'],
        'bad gender' => [['gender' => 9], 'gender'],
        'bad email' => [['contacts' => ['a' => ['type' => 3, 'contact' => 'not-an-email']]], 'contacts.a.contact'],
        'bad phone' => [['contacts' => ['a' => ['type' => 1, 'contact' => 'call me']]], 'contacts.a.contact'],
        'text without carrier' => [['contacts' => ['a' => ['type' => 5, 'contact' => '4045550199', 'carrier' => '']]], 'contacts.a.carrier'],
        'unknown carrier' => [['contacts' => ['a' => ['type' => 5, 'contact' => '4045550199', 'carrier' => 77]]], 'contacts.a.carrier'],
    ]);

    it('marks an employee deleted and records it', function (): void {
        $this->actingAs($this->admin)->delete('/on-call/employees/100')->assertRedirect('/on-call?account=5&did=50&tab=employees');

        expect($this->oa->row('ccact_employees', 100))->toMatchArray(['deleted' => 1, 'deleted_ts' => '2026-12-16 15:30:00'])
            ->and($this->oa->rows('ccact_accounts_edits')[0])->toMatchArray(['change_type' => 'delete', 'employee_id' => 100])
            ->and(unserialize($this->oa->rows('ccact_accounts_edits')[0]['description'])['new_values'][0])->toContain('Employee &#039;Zoe Tech&#039; deleted');
    });

    it('changes nothing while On-Call is read-only', function (): void {
        config(['vcc.on_call.write_enabled' => false]);

        $this->actingAs($this->admin)->from('/on-call/employees/create?did=50')->post('/on-call/employees', employeeForm())->assertSessionHasErrors('on_call');
        $this->actingAs($this->admin)->delete('/on-call/employees/100')->assertSessionHasErrors('on_call');
        $this->actingAs($this->admin)->get('/on-call')->assertSee('read-only');

        expect($this->oa->rows('ccact_employees'))->toHaveCount(4)->and($this->oa->row('ccact_employees', 100)['deleted'])->toBe(0)
            ->and($this->oa->rows('ccact_accounts_edits'))->toBeEmpty();
    });
});

describe('on-call lists and schedules (.NET saveList / deleteList / deleteSchedule)', function (): void {
    it('adds a list with its first schedule', function (): void {
        $this->actingAs($this->client)->post('/on-call/lists', [
            'did' => 50, 'title' => 'Weekend', 'type' => '4', 'start_day' => '5', 'from_time' => '17:00', 'end_day' => '1', 'to_time' => '08:00', 'employees' => ['101', '100'],
        ])->assertRedirect('/on-call?account=5&did=50&tab=lists');

        $list = collect($this->oa->rows('ccact_call_lists'))->firstWhere('title', 'Weekend');
        expect($list)->toMatchArray(['account_id' => 5, 'did_id' => 50, 'hide_from_operator' => 0, 'deleted' => 0, 'inactive' => 0, 'created' => '2026-12-16 15:30:00']);

        $schedule = collect($this->oa->rows('ccact_call_lists_schedules'))->firstWhere('call_list_id', $list['id']);
        expect($schedule)->toMatchArray([
            'did_id' => 50, 'list_type' => '4', 'employee_ids' => '101,100', 'start_day' => 51700, 'end_day' => 80800, 'start_time' => null,
            'check_days' => 0, 'mon' => 0, 'active' => 1, 'deleted' => 0, 'legacy' => 0, 'created' => Carbon::now()->getTimestamp(), 'deleted_ts' => '0001-01-01 00:00:00',
        ]);
    });

    it('stores days and times, and date ranges', function (): void {
        $this->actingAs($this->admin)->post('/on-call/lists/300/schedules', ['type' => '2', 'days' => ['2', '4'], 'from_time' => '09:05', 'to_time' => '17:00', 'employees' => ['100']]);
        $this->actingAs($this->admin)->post('/on-call/lists/300/schedules', ['type' => '3', 'start_date' => '2026-12-24', 'from_time' => '18:00', 'end_date' => '2026-12-26', 'to_time' => '07:00']);

        $rows = collect($this->oa->rows('ccact_call_lists_schedules'))->where('call_list_id', 300)->values();
        expect($rows[3])->toMatchArray(['list_type' => '2', 'check_days' => 1, 'mon' => 0, 'tue' => 1, 'thu' => 1, 'start_time' => '09:05:00', 'end_time' => '17:00:00', 'start_day' => null])
            ->and($rows[4])->toMatchArray(['list_type' => '3', 'start_date' => '2026-12-24 18:00:00', 'end_date' => '2026-12-26 07:00:00', 'employee_ids' => '', 'check_days' => 0]);
    });

    it('validates schedules', function (array $data, string $field): void {
        $this->actingAs($this->admin)->post('/on-call/lists/300/schedules', $data)->assertSessionHasErrors($field);
        expect(collect($this->oa->rows('ccact_call_lists_schedules'))->where('call_list_id', 300))->toHaveCount(3);
    })->with([
        'days without a day' => [['type' => '2', 'from_time' => '08:00', 'to_time' => '17:00'], 'days'],
        'time off the list' => [['type' => '2', 'days' => ['1'], 'from_time' => '08:03', 'to_time' => '17:00'], 'from_time'],
        'dates ending first' => [['type' => '3', 'start_date' => '2026-12-24', 'from_time' => '18:00', 'end_date' => '2026-12-24', 'to_time' => '07:00'], 'end_date'],
        'day range without days' => [['type' => '4', 'from_time' => '18:00', 'to_time' => '07:00'], 'start_day'],
        'another DID\'s employee' => [['type' => '1', 'employees' => ['200']], 'employees.0'],
        'unknown type' => [['type' => '9'], 'type'],
    ]);

    it('changes a schedule, clearing the fields of its old type', function (): void {
        $this->actingAs($this->admin)->get('/on-call/lists/300/schedules/400/edit')->assertOk()
            ->assertSee('<option value="5" selected>Friday</option>', false)->assertSeeInOrder(['Zoe Tech', 'Adam Lead']);

        $this->actingAs($this->admin)->put('/on-call/lists/300/schedules/400', ['type' => '1', 'employees' => ['101']])->assertRedirect();

        expect($this->oa->row('ccact_call_lists_schedules', 400))->toMatchArray(['list_type' => '1', 'employee_ids' => '101', 'start_day' => null, 'end_day' => null]);
    });

    it('renames and deletes lists and schedules', function (): void {
        $this->actingAs($this->admin)->put('/on-call/lists/300', ['title' => 'Nights'])->assertRedirect();
        $this->actingAs($this->admin)->delete('/on-call/lists/300/schedules/401')->assertRedirect();
        $this->actingAs($this->admin)->delete('/on-call/lists/300')->assertRedirect('/on-call?account=5&did=50&tab=lists');

        expect($this->oa->row('ccact_call_lists', 300))->toMatchArray(['title' => 'Nights', 'updated' => '2026-12-16 15:30:00', 'deleted' => 1, 'deleted_ts' => '2026-12-16 15:30:00'])
            ->and($this->oa->row('ccact_call_lists_schedules', 401))->toMatchArray(['deleted' => 1, 'deleted_ts' => '2026-12-16 15:30:00']);
    });

    it('does not open deleted schedules', function (): void {
        $this->actingAs($this->admin)->get('/on-call/lists/300/schedules/402/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/on-call/lists/301/edit')->assertNotFound();
    });

    it('renders the list and schedule forms', function (): void {
        $this->actingAs($this->admin)->get('/on-call/lists/create?did=50')->assertOk()->assertSee('Zoe Tech')->assertSee('11:55 PM');
        $this->actingAs($this->admin)->get('/on-call/lists/300/edit')->assertOk()->assertSee('value="After hours"', false);
        $this->actingAs($this->admin)->get('/on-call/lists/300/schedules/create')->assertOk()->assertSee('Employees to call');
    });
});

describe('when the OpenAnswer server is down', function (): void {
    beforeEach(function (): void {
        $this->site->forceFill(['oaDatabase' => '/nonexistent/dir/oa.sqlite'])->save();
        config(['database.connections.oa.database' => '/nonexistent/dir/oa.sqlite']);
        Illuminate\Support\Facades\DB::purge("oa_site_{$this->site->id}");
    });

    it('says so instead of failing', function (): void {
        $this->actingAs($this->admin)->get('/on-call/employees/create?did=50')->assertStatus(503);
        $this->actingAs($this->admin)->get('/on-call')->assertStatus(503);
    });
});
