<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 5;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Order $order
    ) {}

    /**
     * Execute the job.
     *
     * Processes the order in background:
     * 1. Update status to 'processing'
     * 2. Deduct stock from products
     * 3. Simulate payment processing
     * 4. Update status to 'completed' or 'failed'
     * 5. Invalidate Redis cache
     */
    public function handle(): void
    {
        Log::info("Processing Order #{$this->order->id}");

        try {
            // Step 1: Mark as processing
            $this->order->update(['status' => Order::STATUS_PROCESSING]);
            $this->invalidateCache();

            // Step 2: Deduct stock in a transaction
            DB::transaction(function () {
                $items = $this->order->items()->with('product')->get();

                foreach ($items as $item) {
                    $product = $item->product;

                    if ($product->stock < $item->quantity) {
                        throw new \Exception(
                            "Insufficient stock for '{$product->name}'. Available: {$product->stock}, Requested: {$item->quantity}"
                        );
                    }

                    $product->decrement('stock', $item->quantity);
                }
            });

            // Step 3: Simulate payment processing (1-2 second delay)
            sleep(1);

            // Step 4: Mark as completed
            $this->order->update(['status' => Order::STATUS_COMPLETED]);
            $this->invalidateCache();

            Log::info("Order #{$this->order->id} processed successfully.");

        } catch (\Exception $e) {
            Log::error("Order #{$this->order->id} failed: {$e->getMessage()}");

            $this->order->update(['status' => Order::STATUS_FAILED]);
            $this->invalidateCache();

            // Don't rethrow — we've handled the failure by marking the order as failed
        }
    }

    /**
     * Handle a job failure (after all retries exhausted).
     */
    public function failed(?\Throwable $exception): void
    {
        Log::error("Order #{$this->order->id} failed permanently: {$exception?->getMessage()}");

        $this->order->update(['status' => Order::STATUS_FAILED]);
        $this->invalidateCache();
    }

    /**
     * Invalidate the cached order status.
     */
    private function invalidateCache(): void
    {
        Cache::forget("order_status:{$this->order->id}");
    }
}
