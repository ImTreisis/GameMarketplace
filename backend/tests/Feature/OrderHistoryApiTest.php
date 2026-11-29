<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OrderHistoryApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_order_history_and_receipts_require_authentication(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->getJson('/api/orders/DEMO-ORDER')->assertUnauthorized();
    }

    public function test_history_is_paginated_newest_first_and_only_contains_the_owners_orders(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherOrder = $otherUser->orders()->create(['order_number' => 'HISTORY-OTHER', 'placed_at' => now()]);

        $this->actingAs($owner)->getJson('/api/orders')->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);

        foreach (range(1, 11) as $day) {
            $owner->orders()->create([
                'order_number' => "HISTORY-{$day}",
                'placed_at' => now()->subDays($day),
            ]);
        }

        $this->getJson('/api/orders')->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.order_number', 'HISTORY-1')
            ->assertJsonPath('data.0.currency', 'GBP')
            ->assertJsonPath('data.0.item_count', 0)
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.last_page', 2)
            ->assertDontSee($otherOrder->order_number);

        $this->getJson('/api/orders?page=2')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_number', 'HISTORY-11')
            ->assertJsonPath('meta.current_page', 2);

        $this->getJson('/api/orders?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->getJson('/api/orders/MISSING')->assertNotFound();
    }
}
