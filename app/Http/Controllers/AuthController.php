<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        // Role tidak dibaca dari request, sehingga akun baru selalu ber-role 'user'.
        $user = User::create($request->only('name', 'email', 'password'))->refresh();

        return response()->json([
            'message' => 'Registrasi berhasil',
            'user' => $user,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->only('email', 'password'));

        if (!$token) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        return response()->json([
            'message' => 'Login berhasil',
            'user' => auth('api')->user(),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }

    public function me()
    {
        return response()->json(['user' => auth('api')->user()]);
    }

    // Token dimasukkan ke blacklist JWT sehingga tidak bisa dipakai lagi.
    public function logout()
    {
        auth('api')->logout();

        return response()->json(['message' => 'Logout berhasil']);
    }
}
