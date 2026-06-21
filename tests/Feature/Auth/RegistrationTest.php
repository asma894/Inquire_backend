<?php

// Registration is disabled in our app — users are created by superadmin only

test('registration route is not available', function () {
    $this->get('/register')->assertStatus(404);
});

test('self registration is not allowed', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(404);
});
