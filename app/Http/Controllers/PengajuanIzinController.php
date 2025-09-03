<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PengajuanIzin;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PengajuanIzinController extends Controller
{
    // Ambil semua pengajuan izin milik user yang sedang login
public function index(Request $request)
{
    $query = PengajuanIzin::with('user')->where('status', 'Menunggu');

    if ($request->has('user_id')) {
        $query->where('user_id', $request->user_id);
    }

    if ($request->has('bulan') && $request->has('tahun')) {
        $query->whereMonth('tanggal', $request->bulan)
              ->whereYear('tanggal', $request->tahun);
    }

    return response()->json($query->orderBy('tanggal', 'desc')->get());
}



    // Tambah pengajuan izin
 public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'jenis' => 'required|in:izin,sakit',
            'keterangan' => 'nullable|string',
        ]);

        if ($request->jenis === 'izin') {
            $bulanIni = Carbon::parse($request->tanggal)->format('Y-m');

            $jumlahCutiDisetujui = PengajuanIzin::where('user_id', Auth::id())
                ->where('jenis', 'izin')
                ->where('status', 'disetujui')
                ->where('tanggal', 'like', "$bulanIni%")
                ->count();

            if ($jumlahCutiDisetujui >= 3) {
                return response()->json([
                    'message' => 'Batas maksimal 3 cuti per bulan telah tercapai. Ajukan kembali bulan depan.',
                ], 403);
            }
        }

        $izin = PengajuanIzin::create([
            'user_id' => Auth::id(),
            'tanggal' => $request->tanggal,
            'jenis' => $request->jenis,
            'keterangan' => $request->keterangan,
            'status' => 'menunggu',
        ]);

        return response()->json([
            'message' => 'Pengajuan izin berhasil disimpan',
            'data' => $izin,
        ], 201);
    }


    // Admin update status
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:menunggu,disetujui,ditolak',
        ]);

        $izin = PengajuanIzin::findOrFail($id);
        $izin->update(['status' => $request->status]);

        return response()->json(['message' => 'Status diperbarui']);
    }

    // Hitung sisa cuti user berdasarkan login
  public function getSisaCuti()
    {
        $userId = Auth::id();
        $bulanIni = now()->format('Y-m');

        $jumlahDisetujui = PengajuanIzin::where('user_id', $userId)
            ->where('jenis', 'izin')
            ->where('status', 'disetujui')
            ->where('tanggal', 'like', $bulanIni . '%')
            ->count();

        $sisaCuti = max(0, 3 - $jumlahDisetujui);

        return response()->json(['sisa_cuti' => $sisaCuti]);
    }

public function jumlahMenunggu()
{
    $today = Carbon::today();

    $jumlah = PengajuanIzin::where('status', 'menunggu')
                ->where('tanggal', '>=', $today)
                ->count();

    return response()->json([
        'total' => $jumlah
    ]);
}

public function izinMenunggu(Request $request)
{
    $query = PengajuanIzin::query();

    // Filter berdasarkan status jika ada
    if ($request->has('status')) {
        $query->where('status', $request->status);
    }

    // Filter berdasarkan user_id jika ada
    if ($request->has('user_id')) {
        $query->where('user_id', $request->user_id);
    }

    // Filter berdasarkan bulan dan tahun jika ada
    if ($request->has('bulan') && $request->has('tahun')) {
        $query->whereMonth('tanggal', $request->bulan)
              ->whereYear('tanggal', $request->tahun);
    }

    return response()->json($query->orderBy('tanggal', 'desc')->get());
}






}
