<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateReservedStock implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;
    
    protected $productId;
    protected $quantity;
    
    public function __construct($productId, $quantity)
    {
        $this->productId = $productId;
        $this->quantity = $quantity;
    }
    
    public function handle()
    {
        $product = Product::find($this->productId);
        if ($product) {
            $product->reserved_stock += $this->quantity;
            $product->save();
        }
    }
}