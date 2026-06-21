<?php

use App\Mail\AdminCredentialsMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

test('superadmin user creation flow allows login with emailed password', function () {
    Mail::fake();

    $superadmin = User::factory()->superadmin()->create();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)->post('/users', [
        'fname' => 'New',
        'lname' => 'Admin',
        'email' => 'newadmin@example.com',
        'role' => 'editor',
    ])->assertRedirect(route('users.index'));

    $plainPassword = null;

    Mail::assertSent(AdminCredentialsMail::class, function (AdminCredentialsMail $mail) use (&$plainPassword) {
        $plainPassword = $mail->plainPassword;

        return $mail->hasTo('newadmin@example.com');
    });

    expect($plainPassword)->not->toBeNull();
    expect($plainPassword)->toMatch('/[a-zA-Z]/');
    expect($plainPassword)->toMatch('/\d/');
    expect(\Illuminate\Support\Facades\Hash::check($plainPassword, User::where('email', 'newadmin@example.com')->value('password')))->toBeTrue();

    auth()->logout();

    $this->post('/signin', [
        'email' => 'newadmin@example.com',
        'password' => $plainPassword,
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

test('superadmin can resend credentials and new password works', function () {
    Mail::fake();

    $superadmin = User::factory()->superadmin()->create();
    Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
    $superadmin->assignRole('superadmin');

    $admin = User::factory()->create([
        'email' => 'resend@example.com',
        'signup_method' => 'admin',
        'status' => 'active',
    ]);
    $admin->assignRole('editor');

    $this->actingAs($superadmin)
        ->post(route('users.resend-credentials', $admin))
        ->assertRedirect();

    $plainPassword = null;
    Mail::assertSent(AdminCredentialsMail::class, function (AdminCredentialsMail $mail) use (&$plainPassword) {
        $plainPassword = $mail->plainPassword;

        return $mail->hasTo('resend@example.com');
    });

    expect($plainPassword)->toMatch('/[a-zA-Z]/')->toMatch('/\d/');

    auth()->logout();

    $this->post('/signin', [
        'email' => 'resend@example.com',
        'password' => $plainPassword,
    ])->assertRedirect(route('dashboard'));
});
