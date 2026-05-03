<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Jobs\ProcessOrder;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * Place a new order.
     * The order is created with 'pending' status and dispatched to queue for background processing.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->orderService->placeOrder(
            user: $request->user(),
            items: $request->validated('items')
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'errors' => $result['errors'] ?? [],
            ], 422);
        }

        // Dispatch to queue for background processing
        ProcessOrder::dispatch($result['order']);

        return response()->json([
            'success' => true,
            'message' => 'Order placed successfully. Processing in background.',
            'data' => new OrderResource($result['order']->load('items.product')),
        ], 201);
    }

    /**
     * Get order status with Redis caching (TTL: 5 minutes).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        // Only allow users to see their own orders
        $order = Order::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $cacheKey = "order_status:{$id}";

        $orderData = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($order) {
            return new OrderResource($order->load('items.product'));
        });

        $cacheHit = Cache::has($cacheKey);

        return response()->json([
            'success' => true,
            'data' => $orderData,
            'cache' => $cacheHit ? 'hit' : 'miss',
        ]);
    }

    /**
     * List all orders for authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items.product')
            ->latest()
            ->paginate($request->query('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }
}
