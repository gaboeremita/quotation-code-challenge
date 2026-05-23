<?php

use App\Models\User;

it('returns a jwt when credentials are valid', function () {

    $testingPassword = 'testing password';

    $user = User::factory()->create([
        'password' => bcrypt($testingPassword),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => $testingPassword,
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['data' => ['token']]);
});

it('returns 401 when credentials are invalid', function () {
    $user = User::factory()->create([
        'password' => bcrypt('password'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(401);
});
