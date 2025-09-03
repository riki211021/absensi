<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    // Register
    public function register(Request $request)
{
    Log::info('Masuk ke method register');

    try {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255',
            'email'      => 'required|string|email|max:255|unique:users',
            'password'   => 'required|string|min:6',
            'no_hp'      => 'required|string|max:15',
            'alamat'     => 'required|string|max:255',
            'birth_date' => 'required|date',
            // Optional field jika kamu ingin masukkan juga:
            'nip'        => 'nullable|string|max:30',
            'jabatan'    => 'nullable|string|max:100',
            'divisi'     => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            Log::warning('Validasi gagal', ['errors' => $validator->errors()]);
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();

        $user = User::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'password'   => bcrypt($validated['password']),
            'role'       => 'user', // default role
            'no_hp'      => $validated['no_hp'],
            'alamat'     => $validated['alamat'],
            'birth_date' => $validated['birth_date'],
            'nip'        => $validated['nip'] ?? null,
            'jabatan'    => $validated['jabatan'] ?? null,
            'divisi'     => $validated['divisi'] ?? null,
        ]);

        Log::info('User berhasil dibuat', ['user_id' => $user->id]);

        return response()->json([
            'message' => 'Register berhasil',
            'user'    => $user
        ], 201);

    } catch (\Throwable $e) {
        Log::error('Terjadi kesalahan saat register', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'message' => 'Terjadi kesalahan pada server',
            'error'   => $e->getMessage()
        ], 500);
    }
}

    // Login
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');
    
        $user = User::where('email', $credentials['email'])->first();
    
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }
    
        $token = $user->createToken('auth_token')->plainTextToken;
    
        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $user
        ], 200);
    }
    
    

    // Logout
    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }
}