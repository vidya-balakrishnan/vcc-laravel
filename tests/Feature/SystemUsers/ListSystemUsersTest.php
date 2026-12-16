<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->manager = User::factory()->systemUserManager()->create(['fname' => 'Mia', 'lname' => 'Manager']);
});

it('lists System Admins alphabetically by last name', function (): void {
    User::factory()->systemAdmin()->create(['fname' => 'Zed', 'lname' => 'Zulu']);
    User::factory()->systemAdmin()->create(['fname' => 'Amy', 'lname' => 'Alpha']);

    $this->actingAs($this->manager)->get('/admin/system-users')
        ->assertOk()
        ->assertSeeInOrder(['Alpha', 'Manager', 'Zulu']);
});

it('leaves out the root account, clients and site admins', function (): void {
    User::factory()->systemAdmin()->create(['id' => User::ROOT_ID, 'lname' => 'Rootperson']);
    User::factory()->create(['lname' => 'Clientperson']);
    User::factory()->siteAdmin()->create(['lname' => 'Siteperson']);

    $this->actingAs($this->manager)->get('/admin/system-users')
        ->assertDontSee('Rootperson')
        ->assertDontSee('Clientperson')
        ->assertDontSee('Siteperson');
});

it('searches by name, username and email', function (string $term): void {
    User::factory()->systemAdmin()->create(['fname' => 'Grace', 'lname' => 'Hopper', 'username' => 'ghopper', 'email' => 'grace@navy.example']);
    User::factory()->systemAdmin()->create(['lname' => 'Unrelated']);

    $this->actingAs($this->manager)->get('/admin/system-users?q=' . urlencode($term))
        ->assertSee('Hopper')
        ->assertDontSee('Unrelated');
})->with(['Grace', 'hopp', 'ghopper', 'navy.example']);

it('treats search wildcards literally', function (): void {
    User::factory()->systemAdmin()->create(['lname' => 'Visible']);

    $this->actingAs($this->manager)->get('/admin/system-users?q=%25')->assertDontSee('Visible');
});

it('filters by sign-in method', function (): void {
    User::factory()->systemAdmin()->ldap()->create(['lname' => 'Directoryperson']);
    User::factory()->systemAdmin()->create(['lname' => 'Localperson']);

    $this->actingAs($this->manager)->get('/admin/system-users?auth=ldap')
        ->assertSee('Directoryperson')->assertDontSee('Localperson');
    $this->actingAs($this->manager)->get('/admin/system-users?auth=local')
        ->assertSee('Localperson')->assertDontSee('Directoryperson');
});

it('paginates 25 accounts per page', function (): void {
    User::factory()->systemAdmin()->count(30)->create();

    $this->actingAs($this->manager)->get('/admin/system-users')->assertViewHas('users', fn($users): bool => $users->count() === 25 && $users->total() === 31);
});

it('loads the list with a constant number of queries', function (): void {
    User::factory()->systemAdmin()->count(30)->create();
    $this->actingAs($this->manager);

    DB::enableQueryLog();
    $this->get('/admin/system-users')->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(4);
});
