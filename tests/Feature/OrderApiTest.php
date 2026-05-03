<?php

namespace Tests\Feature;

use App\Jobs\ProcessOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    /**
     * Helper to get auth headers.
     */
    private function authHeaders(): array
    {
        return [
            'Authorization' => "Bearer {$this->token}",
            'Accept' => 'application/json',
        ];
    }

    // =========================================
    // PLACE ORDER TESTS
    // =========================================

    public function test_can_place_order(): void
    {
        Queue::fake();

        $product1 = Product::factory()->create(['price' => 100.00, 'stock' => 50]);
        $product2 = Product::factory()->create(['price' => 200.00, 'stock' => 30]);

        $payload = [
            'items' => [
                ['product_id' => $product1->id, 'quantity' => 2],
                ['product_id' => $product2->id, 'quantity' => 1],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload, $this->authHeaders());

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Order placed successfully. Processing in background.',
            ])
            ->assertJsonPath('data.status', 'pending');

        // Verify total amount (JSON may return int or float)
        $responseData = $response->json('data.total_amount');
        $this->assertEquals(400, $responseData);

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->user->id,
            'status' => 'pending',
            'total_amount' => 400.00,
        ]);

        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_order_dispatches_job_to_queue(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['price' => 100.00, 'stock' => 50]);

        $payload = [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        $this->postJson('/api/orders', $payload, $this->authHeaders());

        Queue::assertPushed(ProcessOrder::class, function ($job) {
            return $job->order->user_id === $this->user->id;
        });
    }

    public function test_order_fails_with_insufficient_stock(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['price' => 100.00, 'stock' => 5]);

        $payload = [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 10],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload, $this->authHeaders());

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Order validation failed.',
            ]);

        Queue::assertNotPushed(ProcessOrder::class);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_fails_with_nonexistent_product(): void
    {
        Queue::fake();

        $payload = [
            'items' => [
                ['product_id' => 99999, 'quantity' => 1],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload, $this->authHeaders());

        $response->assertStatus(422);
    }

    public function test_order_fails_with_empty_items(): void
    {
        $response = $this->postJson('/api/orders', ['items' => []], $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_order_fails_with_invalid_quantity(): void
    {
        $product = Product::factory()->create();

        $payload = [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload, $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    // =========================================
    // ORDER STATUS TESTS
    // =========================================

    public function test_can_get_order_status(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
            'total_amount' => 500.00,
        ]);

        $response = $this->getJson("/api/orders/{$order->id}", $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $order->id,
                    'status' => 'completed',
                    'total_amount' => 500.00,
                ],
            ]);
    }

    public function test_cannot_see_other_users_orders(): void
    {
        $otherUser = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->getJson("/api/orders/{$order->id}", $this->authHeaders());

        $response->assertStatus(404);
    }

    public function test_order_status_is_cached(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
        ]);

        // First request — cache miss
        $response1 = $this->getJson("/api/orders/{$order->id}", $this->authHeaders());
        $response1->assertStatus(200);

        // Verify data is now cached
        $this->assertTrue(Cache::has("order_status:{$order->id}"));

        // Second request — should hit cache
        $response2 = $this->getJson("/api/orders/{$order->id}", $this->authHeaders());
        $response2->assertStatus(200)
            ->assertJson(['cache' => 'hit']);
    }

    // =========================================
    // LIST ORDERS TESTS
    // =========================================

    public function test_can_list_own_orders(): void
    {
        Order::factory()->count(3)->create(['user_id' => $this->user->id]);

        // Another user's orders should not appear
        $otherUser = User::factory()->create();
        Order::factory()->count(2)->create(['user_id' => $otherUser->id]);

        $response = $this->getJson('/api/orders', $this->authHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    // =========================================
    // AUTHENTICATION TESTS
    // =========================================

    public function test_unauthenticated_cannot_place_order(): void
    {
        $response = $this->postJson('/api/orders', [
            'items' => [['product_id' => 1, 'quantity' => 1]],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(401);
    }

    public function test_unauthenticated_cannot_view_orders(): void
    {
        $response = $this->getJson('/api/orders', ['Accept' => 'application/json']);

        $response->assertStatus(401);
    }
}
