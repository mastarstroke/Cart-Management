<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartQuantityRequest;
use App\Http\Requests\ApplyCouponRequest;
use App\Http\Resources\CartResource;
use App\Http\Resources\ApiResponseResource;
use App\Services\CartService;
use App\Models\Product;
use App\Models\CartItem;
use Illuminate\Http\Request;

class CartController extends Controller
{
    protected $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * Get cart
     */
    public function index(Request $request)
    {
        $cart = $this->cartService->getCart(
            $request->user(),
            $request->session()->getId()
        );
        
        $cart->load('items.product');
        
        return ApiResponseResource::success(
            new CartResource($cart),
            'Cart retrieved successfully'
        );
    }

    /**
     * Add item to cart
     */
    public function addItem(AddToCartRequest $request)
    {
        $cart = $this->cartService->getCart(
            $request->user(),
            $request->session()->getId()
        );
        
        $product = Product::findOrFail($request->product_id);
        
        $result = $this->cartService->addItem(
            $cart,
            $product,
            $request->quantity
        );
        
        if (!$result['success']) {
            return ApiResponseResource::error(
                $result['message'],
                null,
                400
            );
        }
        
        return ApiResponseResource::success(
            new CartResource($result['cart']),
            $result['message']
        );
    }

    /**
     * Update cart item quantity
     */
    public function updateQuantity(UpdateCartQuantityRequest $request, $itemId)
    {
        $cart = $this->cartService->getCart(
            $request->user(),
            $request->session()->getId()
        );
        
        $cartItem = CartItem::where('cart_id', $cart->id)
            ->where('id', $itemId)
            ->firstOrFail();
        
        $result = $this->cartService->updateQuantity(
            $cart,
            $cartItem,
            $request->quantity
        );
        
        if (!$result['success']) {
            return ApiResponseResource::error(
                $result['message'],
                null,
                400
            );
        }
        
        return ApiResponseResource::success(
            new CartResource($result['cart']),
            $result['message']
        );
    }

    /**
     * Remove item from cart
     */
    public function removeItem(Request $request, $itemId)
    {
        $cart = $this->cartService->getCart(
            $request->user(),
            $request->session()->getId()
        );
        
        $cartItem = CartItem::where('cart_id', $cart->id)
            ->where('id', $itemId)
            ->firstOrFail();
        
        $result = $this->cartService->removeItem($cart, $cartItem);
        
        return ApiResponseResource::success(
            new CartResource($result['cart']),
            $result['message']
        );
    }

    /**
     * Apply coupon
     */
    public function applyCoupon(ApplyCouponRequest $request)
    {
        $cart = $this->cartService->getCart(
            $request->user(),
            $request->session()->getId()
        );
        
        $result = $this->cartService->applyCoupon(
            $cart,
            $request->coupon_code
        );
        
        if (!$result['success']) {
            return ApiResponseResource::error(
                $result['message'],
                null,
                400
            );
        }
        
        return ApiResponseResource::success(
            new CartResource($result['cart']),
            $result['message']
        );
    }

    /**
     * Checkout
     */
    public function checkout(Request $request)
    {
        $cart = $this->cartService->getCart(
            $request->user(),
            $request->session()->getId()
        );
        
        $cart->load('items.product');
        
        $result = $this->cartService->checkout($cart);
        
        if (!$result['success']) {
            return ApiResponseResource::error(
                $result['message'],
                $result['insufficient_items'] ?? null,
                400
            );
        }
        
        return ApiResponseResource::success(
            ['order_id' => $result['order_id']],
            $result['message']
        );
    }
}