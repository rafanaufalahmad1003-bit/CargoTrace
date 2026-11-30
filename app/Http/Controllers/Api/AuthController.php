<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Support\Presenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a customer account. Staff accounts are provisioned by admins only.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'company' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'customer',
            'company' => $data['company'] ?? null,
            'phone' => $data['phone'] ?? null,
            'is_active' => true,
        ]);

        app(AuditService::class)->log('api.register', 'user', $user->id, ['email' => $user->email], $user, $request->ip());

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Account created.',
            'token' => $token,
            'user' => Presenter::user($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device' => ['nullable', 'string', 'max:60'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an active CargoTrace account.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'This account has been deactivated. Contact a CargoTrace administrator.',
            ]);
        }

        $tokenName = $data['device'] ?? 'api-token';
        $token = $user->createToken($tokenName)->plainTextToken;

        app(AuditService::class)->log('api.login', 'user', $user->id, ['email' => $user->email], $user, $request->ip());

        return response()->json([
            'message' => 'Authenticated.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => Presenter::user($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Token revoked.']);
    }

    public function user(Request $request)
    {
        return response()->json([
            'data' => Presenter::user($request->user()),
        ]);
    }
}
