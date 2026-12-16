<?php

declare(strict_types=1);

use App\Domain\Users\SystemPermission;
use App\Models\User;

it('sends guests to the login page', function (): void {
    $this->get('/admin/system-users')->assertRedirect('/login');
});

it('forbids clients and site admins', function (User $user): void {
    $this->actingAs($user)->get('/admin/system-users')->assertForbidden();
})->with([
    'client' => fn(): User => User::factory()->create(),
    'site admin' => fn(): User => User::factory()->siteAdmin()->create(['systemAdmins' => true]),
]);

it('forbids System Admins without the System Admins permission', function (): void {
    $admin = User::factory()->systemAdmin()->withPermissions(SystemPermission::ManageManuals)->create();

    $this->actingAs($admin)->get('/admin/system-users')->assertForbidden();
    $this->actingAs($admin)->get('/admin/system-users/create')->assertForbidden();
    $this->actingAs($admin)->post('/admin/system-users', [])->assertForbidden();
});

it('lets System Admins with the permission in', function (): void {
    $this->actingAs(User::factory()->systemUserManager()->create())
        ->get('/admin/system-users')
        ->assertOk();
});

it('shows the System Users module on the dashboard only to those who may use it', function (): void {
    $this->actingAs(User::factory()->systemUserManager()->create())
        ->get('/dashboard')->assertSee(route('admin.system-users.index'));

    $this->actingAs(User::factory()->systemAdmin()->create())
        ->get('/dashboard')->assertOk()->assertDontSee(route('admin.system-users.index'));
});

it('hides the root account and non-admin accounts entirely (404, not 403)', function (): void {
    $manager = User::factory()->systemUserManager()->create();
    $root = User::factory()->systemAdmin()->create(['id' => User::ROOT_ID]);
    $client = User::factory()->create();

    foreach ([$root, $client] as $target) {
        $this->actingAs($manager)->get("/admin/system-users/{$target->id}")->assertNotFound();
        $this->actingAs($manager)->get("/admin/system-users/{$target->id}/edit")->assertNotFound();
        $this->actingAs($manager)->put("/admin/system-users/{$target->id}", [])->assertNotFound();
        $this->actingAs($manager)->delete("/admin/system-users/{$target->id}")->assertNotFound();
    }

    expect(User::query()->count())->toBe(3);
});
