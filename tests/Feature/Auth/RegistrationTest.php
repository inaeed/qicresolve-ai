<?php

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Test Registration',
        'email' => 'uninvited@example.com',
        'password' => 'Private-test!42-words',
        'password_confirmation' => 'Private-test!42-words',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'uninvited@example.com']);
});
