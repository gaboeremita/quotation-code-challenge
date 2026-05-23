<?php

use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('authenticated', function () {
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

    it('returns 422 when quotation id does not exist', function () {
        $response = $this->getJson('/api/quotation/999999', [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'id' => 'Quotation not found.',
            ]);
    });

    it('returns method not allowed when no id is provided', function () {
        $response = $this->getJson('/api/quotation/', [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(405);
    });

    it('returns the quotation when id is valid', function () {
        $quotation = Quotation::factory()->create([
            'currency_id' => 'EUR',
            'total' => 117.00,
        ]);

        $response = $this->getJson("/api/quotation/{$quotation->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'quotation_id' => $quotation->id,
                    'total' => '117.00',
                    'currency_id' => 'EUR',
                ],
            ]);
    });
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

it('returns 401 when fetching a quotation while unauthenticated', function () {
    $quotation = Quotation::factory()->create();

    $response = $this->getJson("/api/quotation/{$quotation->id}");

    $response->assertStatus(401);
});
