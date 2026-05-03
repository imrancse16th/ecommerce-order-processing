<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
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
    // CREATE PRODUCT TESTS
    // =========================================

    public function test_can_create_product(): void
    {
        $payload = [
            'name' => 'Test Product',
            'description' => 'A test product description.',
            'price' => 299.99,
            'stock' => 50,
        ];

        $response = $this->postJson('/api/products', $payload, $this->authHeaders());

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Product created successfully.',
                'data' => [
                    'name' => 'Test Product',
                    'price' => 299.99,
                    'stock' => 50,
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'price' => 299.99,
        ]);
    }

    public function test_create_product_requires_name(): void
    {
        $payload = [
            'price' => 299.99,
            'stock' => 50,
        ];

        $response = $this->postJson('/api/products', $payload, $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_create_product_requires_valid_price(): void
    {
        $payload = [
            'name' => 'Test Product',
            'price' => -10,
            'stock' => 50,
        ];

        $response = $this->postJson('/api/products', $payload, $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['price']);
    }

    public function test_create_product_requires_non_negative_stock(): void
    {
        $payload = [
            'name' => 'Test Product',
            'price' => 299.99,
            'stock' => -5,
        ];

        $response = $this->postJson('/api/products', $payload, $this->authHeaders());

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['stock']);
    }

    // =========================================
    // LIST PRODUCTS TESTS
    // =========================================

    public function test_can_list_products(): void
    {
        Product::factory()->count(5)->create();

        $response = $this->getJson('/api/products', ['Accept' => 'application/json']);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data');
    }

    public function test_products_are_paginated(): void
    {
        Product::factory()->count(20)->create();

        $response = $this->getJson('/api/products?per_page=10', ['Accept' => 'application/json']);

        $response->assertStatus(200)
            ->assertJsonCount(10, 'data');
    }

    // =========================================
    // SHOW PRODUCT TESTS
    // =========================================

    public function test_can_show_product(): void
    {
        $product = Product::factory()->create([
            'name' => 'Specific Product',
            'price' => 499.00,
        ]);

        $response = $this->getJson("/api/products/{$product->id}", ['Accept' => 'application/json']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $product->id,
                    'name' => 'Specific Product',
                    'price' => 499.00,
                ],
            ]);
    }

    public function test_show_nonexistent_product_returns_404(): void
    {
        $response = $this->getJson('/api/products/99999', ['Accept' => 'application/json']);

        $response->assertStatus(404);
    }

    // =========================================
    // UPDATE PRODUCT TESTS
    // =========================================

    public function test_can_update_product(): void
    {
        $product = Product::factory()->create();

        $payload = [
            'name' => 'Updated Product Name',
            'price' => 799.99,
        ];

        $response = $this->putJson("/api/products/{$product->id}", $payload, $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Product updated successfully.',
                'data' => [
                    'name' => 'Updated Product Name',
                    'price' => 799.99,
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
        ]);
    }

    public function test_can_partially_update_product(): void
    {
        $product = Product::factory()->create(['name' => 'Original Name']);

        $response = $this->putJson(
            "/api/products/{$product->id}",
            ['stock' => 200],
            $this->authHeaders()
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Original Name',
            'stock' => 200,
        ]);
    }

    // =========================================
    // DELETE PRODUCT TESTS
    // =========================================

    public function test_can_delete_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/products/{$product->id}", [], $this->authHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Product deleted successfully.',
            ]);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    // =========================================
    // AUTHENTICATION TESTS
    // =========================================

    public function test_unauthenticated_cannot_create_product(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Test',
            'price' => 100,
            'stock' => 10,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(401);
    }

    public function test_unauthenticated_can_browse_products(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/products', ['Accept' => 'application/json']);

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }
}
