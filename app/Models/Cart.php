<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class Cart extends Model
{
    protected $fillable = ['user_id', 'session_id', 'coupon_code', 'discount_amount'];

    protected $with = ['items.product'];

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getSubtotalAttribute()
    {
        return $this->items->sum(function ($item) {
            return $item->price_at_time * $item->quantity;
        });
    }

    public function getTotalAttribute()
    {
        return max(0, $this->subtotal - $this->discount_amount);
    }

    // Store cart in Redis for faster access
    public function syncToRedis()
    {
        $key = $this->user_id ? "user:cart:{$this->user_id}" : "guest:cart:{$this->session_id}";
        
        $data = [
            'id' => $this->id,
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'total' => $this->total,
            'items' => $this->items->map(function ($item) {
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
        return $data;
    }

    // Merge guest cart with user cart
    public static function mergeGuestCart($guestSessionId, $userId)
    {
        DB::transaction(function () use ($guestSessionId, $userId) {
            // Get guest cart
            $guestCart = self::where('session_id', $guestSessionId)->first();
            
            if (!$guestCart) {
                return;
            }
            
            // Get or create user cart
            $userCart = self::firstOrCreate(['user_id' => $userId]);
            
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
            
            // Merge coupon if applicable
            if ($guestCart->coupon_code && !$userCart->coupon_code) {
                $userCart->coupon_code = $guestCart->coupon_code;
                $userCart->discount_amount = $guestCart->discount_amount;
                $userCart->save();
            }
            
            // Delete guest cart
            $guestCart->delete();
            
            // Sync to Redis
            $userCart->syncToRedis();
        });
    }
}