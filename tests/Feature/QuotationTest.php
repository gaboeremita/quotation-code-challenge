<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create([
        'password' => bcrypt('password'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $this->user->email,
        'password' => 'password',
    ]);

    $this->token = $response->json('data.token');
});

it('returns 401 when unauthenticated', function () {
    $response = $this->postJson('/api/quotation', [
        'age' => '28,35',
        'currency_id' => 'EUR',
        'start_date' => '2020-10-01',
        'end_date' => '2020-10-30',
    ]);

    $response->assertStatus(401);
});

it('calculates a quotation', function () {

    $response = $this->postJson('/api/quotation', [
        'age' => '28,35',
        'currency_id' => 'EUR',
        'start_date' => '2020-10-01',
        'end_date' => '2020-10-30',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'data' => [
                'total' => 117.00,
                'currency_id' => 'EUR',
            ],
        ]);
});

it('rejects request with missing fields', function () {
    $response = $this->postJson('/api/quotation', [], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['age', 'currency_id', 'start_date', 'end_date']);
});

it('rejects invalid currency', function () {
    $response = $this->postJson('/api/quotation', [
        'age' => '28',
        'currency_id' => 'MXN',
        'start_date' => '2020-10-01',
        'end_date' => '2020-10-30',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'currency_id' => 'Currency must be one of: EUR, GBP, USD.',
        ]);
});

it('rejects malformed age string', function () {
    $response = $this->postJson('/api/quotation', [
        'age' => '28, 35, abc',
        'currency_id' => 'EUR',
        'start_date' => '2020-10-01',
        'end_date' => '2020-10-30',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'age' => 'Ages must be a comma-separated list of integers (e.g., "28,35").',
        ]);
});

it('rejects ages outside supported range', function () {
    $response = $this->postJson('/api/quotation', [
        'age' => '15,80',
        'currency_id' => 'EUR',
        'start_date' => '2020-10-01',
        'end_date' => '2020-10-30',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['age']);
});

it('rejects invalid date format', function () {
    $response = $this->postJson('/api/quotation', [
        'age' => '28',
        'currency_id' => 'EUR',
        'start_date' => '01/10/2020',
        'end_date' => '2020-10-30',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['start_date']);
});

it('rejects end date before start date', function () {
    $response = $this->postJson('/api/quotation', [
        'age' => '28',
        'currency_id' => 'EUR',
        'start_date' => '2020-10-30',
        'end_date' => '2020-10-01',
    ], [
        'Authorization' => "Bearer {$this->token}",
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['end_date']);
});
