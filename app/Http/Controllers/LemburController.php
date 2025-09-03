<?php

namespace App\Http\Controllers;

use App\Models\Lembur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LemburController extends Controller
{
    // Ambil semua data lembur (kalau admin semua, kalau user hanya miliknya)
public function index()
{
    $user = Auth::user();

    $query = Lembur::with('user')
        ->whereExists(function ($q) {
            $q->select(DB::raw(1))
              ->from('absensis')
              ->whereColumn('absensis.user_id', 'lemburs.user_id')
              ->whereColumn('absensis.tanggal', 'lemburs.tanggal');
        })
        ->latest();

    if ($user->role !== 'admin') {
        $query->where('user_id', $user->id);
    }

    $data = $query->get();

    return response()->json($data);
}


    // Simpan data lembur
    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'lembur_kerja' => 'required|string',
            'jenis_lembur' => 'required|string',
        ]);

        $lembur = Lembur::create([
            'user_id' => Auth::id(),
            'tanggal' => $request->tanggal,
            'lembur_kerja' => $request->lembur_kerja,
            'jenis_lembur' => $request->jenis_lembur,
        ]);

        return response()->json($lembur, 201);
    }

    // Tampilkan detail lembur
    public function show($id)
    {
        $lembur = Lembur::with('user')->findOrFail($id);
        return response()->json($lembur);
    }

    // Update data lembur
    public function update(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'lembur_kerja' => 'required|string',
            'jenis_lembur' => 'required|string',
        ]);

        $lembur = Lembur::findOrFail($id);

        // Cek apakah user punya hak ubah
        if (Auth::user()->role !== 'admin' && $lembur->user_id !== Auth::id()) {
            return response()->json(['message' => 'Tidak punya akses'], 403);
        }

        $lembur->update($request->all());
        return response()->json($lembur);
    }

    // Hapus data lembur
    public function destroy($id)
    {
        $lembur = Lembur::findOrFail($id);

        // Cek apakah user punya hak hapus
        if (Auth::user()->role !== 'admin' && $lembur->user_id !== Auth::id()) {
            return response()->json(['message' => 'Tidak punya akses'], 403);
        }

        $lembur->delete();
        return response()->json(null, 204);
    }

    
}
