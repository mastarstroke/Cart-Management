<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResponseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => $this['success'] ?? true,
            'message' => $this['message'] ?? '',
            'data' => $this['data'] ?? null,
            'errors' => $this['errors'] ?? null,
            'meta' => $this['meta'] ?? null,
        ];
    }

    public static function success($data = null, string $message = 'Success', int $status = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(string $message = 'Error', $errors = null, int $status = 400)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}