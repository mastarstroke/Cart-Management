<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'name' => $this->product->name,
            'quantity' => $this->quantity,
            'price' => (float) $this->price_at_time,
            'total' => (float) ($this->price_at_time * $this->quantity),
            'image' => $this->product->image ?? null,
        ];
    }
}