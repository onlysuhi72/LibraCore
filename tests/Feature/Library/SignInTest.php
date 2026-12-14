<?php

use App\Models\User;

test('signing in from the landing page clears an existing session first', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('sign-in'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('guests clicking sign in are taken straight to the login page', function () {
    $this->get(route('sign-in'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('the login page is shown after signing out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('sign-in'))
        ->assertRedirect(route('login'));

    $this->get(route('login'))->assertOk();
});
