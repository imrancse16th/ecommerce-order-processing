<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    /**
     * Place a new order.
     *
     * Validates stock availability, creates the order with items,
     * and calculates total amount. Does NOT dispatch queue job — 
     * the controller handles that.
     *
     * @param User $user
     * @param array $items Array of ['product_id' => int, 'quantity' => int]
     * @return array{success: bool, message: string, order?: Order, errors?: array}
     */
    public function placeOrder(User $user, array $items): array
    {
        // Validate stock availability before placing order
        $errors = [];
        $orderItems = [];
        $totalAmount = 0;

        // Get all product IDs from the request
        $productIds = collect($items)->pluck('product_id')->toArray();
        $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

        foreach ($items as $index => $item) {
            $product = $products->get($item['product_id']);

            if (!$product) {
                $errors[] = "Product ID {$item['product_id']} not found.";
                continue;
            }

            if ($product->stock < $item['quantity']) {
                $errors[] = "Insufficient stock for '{$product->name}'. Available: {$product->stock}, Requested: {$item['quantity']}.";
                continue;
            }

            $orderItems[] = [
                'product' => $product,
                'quantity' => $item['quantity'],
                'unit_price' => $product->price,
            ];

            $totalAmount += $product->price * $item['quantity'];
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Order validation failed.',
                'errors' => $errors,
            ];
        }

        // Create order in a transaction
        try {
            $order = DB::transaction(function () use ($user, $orderItems, $totalAmount) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'status' => Order::STATUS_PENDING,
                    'total_amount' => $totalAmount,
                ]);

                foreach ($orderItems as $item) {
                    $order->items()->create([
                        'product_id' => $item['product']->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                    ]);
                }

                return $order;
            });

            Log::info("Order #{$order->id} placed by User #{$user->id}. Total: {$totalAmount}");

            return [
                'success' => true,
                'message' => 'Order placed successfully.',
                'order' => $order,
            ];
        } catch (\Exception $e) {
            Log::error("Failed to place order for User #{$user->id}: {$e->getMessage()}");

            return [
                'success' => false,
                'message' => 'Failed to place order. Please try again.',
            ];
        }
    }
}
