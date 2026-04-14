<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ApiResponseResource;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        return ApiResponseResource::success(
            OrderResource::collection($orders),
            'Orders retrieved successfully'
        );
    }

    public function show(Request $request, $orderId)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->findOrFail($orderId);
        
        return ApiResponseResource::success(
            new OrderResource($order),
            'Order retrieved successfully'
        );
    }

    public function cancel(Request $request, $orderId)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->findOrFail($orderId);
        
        $order->markAsCancelled();
        
        return ApiResponseResource::success(
            new OrderResource($order->fresh('items')),
            'Order cancelled successfully'
        );
    }
}