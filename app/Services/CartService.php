<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class CartService
{

    public function getCart($user = null, $sessionId = null)
    {
        if ($user) {
            return Cart::firstOrCreate(['user_id' => $user->id]);
        }
        
        return Cart::firstOrCreate(['session_id' => $sessionId]);
    }

    public function addItem(Cart $cart, Product $product, int $quantity): array
    {
        if (!$this->checkInventory($product, $quantity)) {
            return [
                'success' => false,
                'message' => 'Insufficient stock available'
            ];
        }

        return DB::transaction(function () use ($cart, $product, $quantity) {
            $cartItem = CartItem::updateOrCreate(
                [
                    'cart_id' => $cart->id,
                    'product_id' => $product->id
                ],
                [
                    'quantity' => DB::raw("quantity + {$quantity}"),
                    'price_at_time' => $product->current_price
                ]
            );

            // Reserve stock for flash sale items
            if ($product->is_flash_sale) {
                $this->reserveFlashSaleStock($product, $quantity);
            }

            // Sync to Redis for fast access
            $this->syncToRedis($cart);

            return [
                'success' => true,
                'message' => 'Item added to cart',
                'cart' => $cart->fresh(['items.product'])
            ];
        });
    }

    public function updateQuantity(Cart $cart, CartItem $cartItem, int $newQuantity): array
    {
        $product = $cartItem->product;
        $quantityDiff = $newQuantity - $cartItem->quantity;

        if ($newQuantity == 0) {
            return $this->removeItem($cart, $cartItem);
        }

        if ($quantityDiff > 0 && !$this->checkInventory($product, $quantityDiff)) {
            return [
                'success' => false,
                'message' => 'Insufficient stock available'
            ];
        }

        return DB::transaction(function () use ($cart, $cartItem, $newQuantity, $quantityDiff, $product) {
            $cartItem->quantity = $newQuantity;
            $cartItem->save();

            if ($product->is_flash_sale) {
                if ($quantityDiff > 0) {
                    $this->reserveFlashSaleStock($product, $quantityDiff);
                } elseif ($quantityDiff < 0) {
                    $this->releaseFlashSaleStock($product, abs($quantityDiff));
                }
            }

            $this->syncToRedis($cart);

            return [
                'success' => true,
                'message' => 'Cart updated',
                'cart' => $cart->fresh(['items.product'])
            ];
        });
    }

    public function removeItem(Cart $cart, CartItem $cartItem): array
    {
        return DB::transaction(function () use ($cart, $cartItem) {
            $product = $cartItem->product;
            
            if ($product && $product->is_flash_sale) {
                $this->releaseFlashSaleStock($product, $cartItem->quantity);
            }
            
            $cartItem->delete();
            $this->syncToRedis($cart);

            return [
                'success' => true,
                'message' => 'Item removed from cart',
                'cart' => $cart->fresh(['items.product'])
            ];
        });
    }

    public function applyCoupon(Cart $cart, string $couponCode): array
    {
        $coupon = Coupon::where('code', $couponCode)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$coupon) {
            return [
                'success' => false,
                'message' => 'Invalid or expired coupon'
            ];
        }

        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            return [
                'success' => false,
                'message' => 'Coupon usage limit reached'
            ];
        }

        $subtotal = $cart->subtotal;
        
        if ($subtotal < $coupon->min_order_amount) {
            return [
                'success' => false,
                'message' => "Minimum order amount of {$coupon->min_order_amount} required"
            ];
        }

        $discount = $coupon->type == 'percentage' 
            ? $subtotal * ($coupon->value / 100)
            : $coupon->value;

        $cart->coupon_code = $coupon->code;
        $cart->discount_amount = min($discount, $subtotal);
        $cart->save();

        $this->syncToRedis($cart);

        return [
            'success' => true,
            'message' => 'Coupon applied successfully',
            'cart' => $cart->fresh(['items.product']),
            'discount' => $cart->discount_amount
        ];
    }

    public function checkout(Cart $cart): array
    {
        if ($cart->items->isEmpty()) {
            return [
                'success' => false,
                'message' => 'Cart is empty'
            ];
        }

        $insufficientItems = [];

        DB::transaction(function () use ($cart, &$insufficientItems) {
            foreach ($cart->items as $item) {
                $product = Product::where('id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$this->validateStock($product, $item->quantity)) {
                    $insufficientItems[] = [
                        'product' => $product->name,
                        'requested' => $item->quantity,
                        'available' => $product->available_stock
                    ];
                }
            }

            if (empty($insufficientItems)) {
                $this->deductInventory($cart);
                $this->clearCart($cart);
            }
        });

        if (!empty($insufficientItems)) {
            return [
                'success' => false,
                'message' => 'Insufficient stock for some items',
                'insufficient_items' => $insufficientItems
            ];
        }

        $order = $this->createOrder($cart);

        return [
            'success' => true,
            'message' => 'Checkout successful',
            'order_id' => $order->id
        ];
    }

    public function mergeGuestCart(string $guestSessionId, User $user): void
    {
        DB::transaction(function () use ($guestSessionId, $user) {
            $guestCart = Cart::where('session_id', $guestSessionId)->first();
            
            if (!$guestCart) {
                return;
            }
            
            $userCart = Cart::firstOrCreate(['user_id' => $user->id]);
            
            // Merge items
            foreach ($guestCart->items as $guestItem) {
                $existingItem = $userCart->items()
                    ->where('product_id', $guestItem->product_id)
                    ->first();
                
                if ($existingItem) {
                    $existingItem->quantity += $guestItem->quantity;
                    $existingItem->save();
                } else {
                    $guestItem->cart_id = $userCart->id;
                    $guestItem->save();
                }
            }
            
            // Merge coupon
            if ($guestCart->coupon_code && !$userCart->coupon_code) {
                $userCart->coupon_code = $guestCart->coupon_code;
                $userCart->discount_amount = $guestCart->discount_amount;
                $userCart->save();
            }
            
            // Delete guest cart
            $guestCart->delete();
            $this->syncToRedis($userCart);
        });
    }

    public function syncToRedis(Cart $cart): void
    {
        $key = $cart->user_id ? "user:cart:{$cart->user_id}" : "guest:cart:{$cart->session_id}";
        
        $data = [
            'id' => $cart->id,
            'subtotal' => $cart->subtotal,
            'discount_amount' => $cart->discount_amount,
            'total' => $cart->total,
            'item_count' => $cart->items->sum('quantity'),
            'items' => $cart->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'price' => $item->price_at_time,
                    'total' => $item->price_at_time * $item->quantity
                ];
            })
        ];
        
        Redis::setex($key, 3600 * 24 * 7, json_encode($data));
    }

    private function checkInventory(Product $product, int $quantity): bool
    {
        if ($product->is_flash_sale) {
            return $this->checkFlashSaleAvailability($product, $quantity);
        }
        
        return $product->available_stock >= $quantity;
    }

    private function checkFlashSaleAvailability(Product $product, int $quantity): bool
    {
        $key = $product->getFlashSaleStockKey();
        $available = Redis::get($key);
        
        if (!$available) {
            $product->initFlashSaleStock();
            $available = Redis::get($key);
        }
        
        return $available >= $quantity;
    }

    private function reserveFlashSaleStock(Product $product, int $quantity): void
    {
        $key = $product->getFlashSaleStockKey();
        Redis::decrby($key, $quantity);
        
        // Dispatch async job to update database
        dispatch(new \App\Jobs\UpdateReservedStock($product->id, $quantity));
    }

    private function releaseFlashSaleStock(Product $product, int $quantity): void
    {
        $key = $product->getFlashSaleStockKey();
        Redis::incrby($key, $quantity);
    }

    private function validateStock(Product $product, int $quantity): bool
    {
        if ($product->is_flash_sale) {
            $key = $product->getFlashSaleStockKey();
            $available = Redis::get($key);
            return $available && $available >= $quantity;
        }
        
        return $product->available_stock >= $quantity;
    }

    private function deductInventory(Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $product = Product::find($item->product_id);
            
            if ($product->is_flash_sale) {
                $product->stock_quantity -= $item->quantity;
                $product->reserved_stock -= $item->quantity;
                $product->save();
            } else {
                $product->stock_quantity -= $item->quantity;
                $product->save();
            }
        }
    }


    private function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->coupon_code = null;
        $cart->discount_amount = 0;
        $cart->save();
        $this->syncToRedis($cart);
    }


    private function createOrder(Cart $cart)
    {
        $order = Order::create([
            'user_id' => $cart->user_id,
            'session_id' => $cart->session_id,
            'subtotal' => $cart->subtotal,
            'discount_amount' => $cart->discount_amount,
            'tax_amount' => 0, // Calculate based on your tax logic
            'shipping_amount' => 0, // Calculate based on shipping logic
            'total' => $cart->total,
            'coupon_code' => $cart->coupon_code,
            'status' => 'pending',
            'payment_status' => 'pending'
        ]);
        
        foreach ($cart->items as $cartItem) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $cartItem->product_id,
                'product_name' => $cartItem->product->name,
                'product_sku' => $cartItem->product->sku ?? null,
                'unit_price' => $cartItem->price_at_time,
                'quantity' => $cartItem->quantity,
                'subtotal' => $cartItem->price_at_time * $cartItem->quantity,
                'discount_amount' => 0, // Item-level discount if applicable
                'total' => $cartItem->price_at_time * $cartItem->quantity,
                'product_data' => [
                    'name' => $cartItem->product->name,
                    'price' => $cartItem->product->price,
                    'description' => $cartItem->product->description,
                    'image' => $cartItem->product->image ?? null
                ]
            ]);
        }
        
        return $order;
    }
}