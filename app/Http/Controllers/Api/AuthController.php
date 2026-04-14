<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\AuthResource;
use App\Http\Resources\ApiResponseResource;
use App\Services\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterRequest $request)
    {
        $result = $this->authService->register($request->validated());
        
        return ApiResponseResource::success(
            new AuthResource($result),
            'Registration successful',
            201
        );
    }

    public function login(LoginRequest $request)
    {
        $guestSessionId = $request->session()->getId();
        
        $result = $this->authService->login(
            $request->only('email', 'password'),
            $guestSessionId
        );
        
        return ApiResponseResource::success(
            new AuthResource($result),
            'Login successful'
        );
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request->user());
        
        return ApiResponseResource::success(
            null,
            'Logged out successfully'
        );
    }

    public function me(Request $request)
    {
        $user = $this->authService->getUser($request->user());
        
        return ApiResponseResource::success($user);
    }
}