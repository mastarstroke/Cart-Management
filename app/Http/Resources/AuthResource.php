<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'token' => $this['token'],
            'user' => new UserResource($this['user']),
            'message' => $this['message'] ?? 'Authentication successful',
        ];
    }
}