<?php

use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

test('the login page hides the development quick access outside the local environment', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/login')
            ->where('demoAccounts', []));
});

test('the login page shares the development quick access accounts in the local environment', function () {
    $this->app->instance('env', 'local');

    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/login')
            ->has('demoAccounts', 7)
            ->where('demoAccounts.4.label', 'HR employee'));
});

test('every development quick access account signs in to its role dashboard', function () {
    $this->app->instance('env', 'local');
    $this->withoutMiddleware(ValidateCsrfToken::class);
    (new DemoAccountsSeeder)->run();

    $expectedRoutes = [
        'test@example.com' => 'dashboard',
        'inventory.staff@example.com' => 'inventory-dashboard',
        'sales.staff@example.com' => 'sales-dashboard',
        'finance.staff@example.com' => 'finance-dashboard',
        'hr.employee@example.com' => 'hr-dashboard',
        'subsidy.staff@example.com' => 'farmer-management-dashboard',
        'field.operations@example.com' => 'farmer-management-dashboard',
    ];

    foreach (DemoAccountsSeeder::accounts() as $account) {
        $this->assertDatabaseHas('users', [
            'email' => $account['email'],
            'role' => $account['role'],
        ]);
        $this->assertTrue(Hash::check($account['password'], $this->app['db']->table('users')->where('email', $account['email'])->value('password')));

        $response = $this->post('/login', [
            'email' => $account['email'],
            'password' => $account['password'],
        ]);

        $response->assertRedirect(route($expectedRoutes[$account['email']], absolute: false));
        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();

        $this->app['auth']->guard('web')->logout();
        $this->flushSession();
    }
});
