<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('registration attempts are rate limited', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/register', [])->assertSessionHasErrors();
    }

    $this->post('/register', [])->assertTooManyRequests();
    $this->assertGuest();
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('spam registration is rejected without creating an account', function () {
    foreach ([
        ['name' => 'hodpzpgszs', 'email' => 'gehddnxz@formtests.info'],
        ['name' => 'cORFtxgdPWtKIKhozJaEGei', 'email' => 'person@example.com'],
        ['name' => 'Test User', 'email' => 'test@example.com', 'website' => 'https://spam.example'],
    ] as $case) {
        $this->post('/register', $case + [
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ])->assertSessionHasErrors('email');
    }

    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
});
