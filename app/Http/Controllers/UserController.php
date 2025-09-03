<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;


class UserController extends Controller
{
public function index()
    {
        return User::all();
    }

public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
       'email' => 'required|string|email|max:255',
        'password' => 'required|string|min:6',
        'birth_date' => 'required|date',
        'role' => 'in:admin,user',
        // tambahkan validasi jika perlu:
        'nip' => 'nullable|string|max:30',
        'jabatan' => 'nullable|string|max:100',
        'divisi' => 'nullable|string|max:100',
        'alamat' => 'nullable|string',
        'no_hp' => 'nullable|string|max:15',
        'foto_profil' => 'nullable|string|max:255',
    ]);

    // Jika valid, lanjut simpan
    $validated['password'] = bcrypt($validated['password']);
    User::create($validated);

    return response()->json(['message' => 'Data berhasil disimpan'], 201);
}

    // Menampilkan user tertentu
public function show($id)
{
    $user = User::find($id);
    if (!$user) {
        return response()->json(['message' => 'User not found'], 404);
    }
    return response()->json($user);
}

// Update user
public function update(Request $request)
{
    try {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'birth_date' => 'nullable|date',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'user' => $user
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Terjadi kesalahan saat update profil',
            'error' => $e->getMessage(),
        ], 500);
    }
}



// Hapus user
public function destroy($id)
{
    $user = User::find($id);
    if (!$user) {
        return response()->json(['message' => 'User not found'], 404);
    }
    $user->delete();
    return response()->json(['message' => 'User deleted']);
}

public function datauser()
    {
        $users = User::select(
            'id',
            'name',
            'email',
            'no_hp',
            'birth_date',
            'nip',
            'jabatan',
            'divisi',
            'alamat'
        )->get();

        return response()->json($users);
    }

    public function user(Request $request)
{
    return response()->json($request->user());
}

public function uploadFoto(Request $request)
{
    $request->validate([
        'foto_profil' => 'required|image|max:2048',
    ]);

    $user = $request->user();

    // Hapus foto lama jika ada
    if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
        Storage::disk('public')->delete($user->foto_profil);
    }

    $path = $request->file('foto_profil')->store('foto_profil', 'public');
    $user->foto_profil = $path;
    $user->save();

    return response()->json([
        'message' => 'Foto berhasil diunggah',
        'foto_profil' => $path,
    ]);
}


public function hapusFotoProfil(Request $request)
{
    $user = $request->user();

    if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
        Storage::disk('public')->delete($user->foto_profil);
    }

    $user->foto_profil = null;
    $user->save();

    return response()->json(['message' => 'Foto profil dihapus']);
}
public function updateadmin(Request $request, $id)
{
    $user = User::findOrFail($id);

    $validatedData = $request->validate([
        'name'      => 'required|string|max:255',
        'email'     => 'required|string|email|max:255|unique:users,email,' . $id,
        'password'  => 'nullable|string|min:6',
        'no_hp'     => 'nullable|string|max:20',
        'birth_date'=> 'nullable|date',
        'nip'       => 'nullable|string|max:50',
        'jabatan'   => 'nullable|string|max:100',
        'divisi'    => 'nullable|string|max:100',
        'alamat'    => 'nullable|string|max:255',
    ]);

    // kalau password kosong, jangan diubah
    if (!empty($validatedData['password'])) {
        $validatedData['password'] = bcrypt($validatedData['password']);
    } else {
        unset($validatedData['password']);
    }

    $user->update($validatedData);

    return response()->json([
        'message' => 'User berhasil diperbarui',
        'data' => $user
    ], 200);
}


}

