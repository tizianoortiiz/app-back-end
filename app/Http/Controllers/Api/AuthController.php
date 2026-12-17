<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private const TOKEN_DAYS = 60;

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password'])); // el cast 'hashed' cifra la contraseña

        return $this->tokenResponse($user, $request->input('device_name'), 'Cuenta creada.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Email o contraseña incorrectos.'], 401);
        }

        return $this->tokenResponse($user, $request->input('device_name'), 'Sesión iniciada.', 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function tokenResponse(User $user, ?string $device, string $message, int $status): JsonResponse
    {
        $expires = now()->addDays(self::TOKEN_DAYS);

        return response()->json([
            'message' => $message,
            'data' => [
                'user' => new UserResource($user),
                'token' => $user->createToken($device ?: 'mobile', ['*'], $expires)->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expires,
            ],
        ], $status);
    }
}
