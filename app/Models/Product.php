<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    protected $fillable = [
        'name', 'description', 'price', 'stock_quantity', 
        'reserved_stock', 'is_flash_sale', 'flash_sale_price', 
        'flash_sale_ends_at'
    ];

    protected $casts = [
        'flash_sale_ends_at' => 'datetime',
        'is_flash_sale' => 'boolean'
    ];

    public function getCurrentPriceAttribute()
    {
        if ($this->is_flash_sale && 
            $this->flash_sale_ends_at && 
            now()->lessThan($this->flash_sale_ends_at)) {
            return $this->flash_sale_price ?? $this->price;
        }
        return $this->price;
    }

    public function getAvailableStockAttribute()
    {
        return $this->stock_quantity - $this->reserved_stock;
    }

    public function getFlashSaleStockKey()
    {
        return "flash_sale:product:{$this->id}:stock";
    }

    public function initFlashSaleStock()
    {
        $key = $this->getFlashSaleStockKey();
        Redis::set($key, $this->available_stock);
        Redis::expire($key, $this->flash_sale_ends_at->diffInSeconds(now()) + 3600);
    }

    public function decrementFlashSaleStock($quantity)
    {
        $key = $this->getFlashSaleStockKey();
        return Redis::decrby($key, $quantity);
    }
}