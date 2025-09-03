<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jadwal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


class JadwalController extends Controller
{
public function today($user_id)
{
    $today = Carbon::today();
    $yesterday = Carbon::yesterday();

    $jadwal = Jadwal::where('user_id', $user_id)
        ->where(function ($query) use ($today, $yesterday) {
            $query->where('tanggal', $today)
                  ->orWhere(function ($q) use ($today, $yesterday) {
                      $q->where('tanggal', $yesterday)
                        ->where('jam_pulang', '<', '12:00:00'); // Asumsikan shift malam
                  });
        })
        ->first();

    if ($jadwal) {
        return response()->json($jadwal);
    } else {
        return response()->json(['message' => 'Jadwal tidak ditemukan'], 404);
    }
}



public function getJadwalUserHariIni(Request $request)
{
    $userId = $request->user()->id;
    $now = Carbon::now();
    $today = $now->toDateString();
    $yesterday = Carbon::yesterday()->toDateString();

    // Cek jadwal hari ini
    $jadwalToday = Jadwal::where('user_id', $userId)
                        ->where('tanggal', $today)
                        ->first();

    // Jika ada jadwal hari ini, langsung kembalikan
    if ($jadwalToday) {
        return response()->json($jadwalToday);
    }

    // Jika tidak ada jadwal hari ini, cek kemungkinan shift malam dari kemarin
    $jadwalKemarin = Jadwal::where('user_id', $userId)
                            ->where('tanggal', $yesterday)
                            ->first();

    if ($jadwalKemarin) {
        $jamMasuk = Carbon::createFromFormat('H:i:s', $jadwalKemarin->jam_masuk);
        $jamPulang = Carbon::createFromFormat('H:i:s', $jadwalKemarin->jam_pulang);

        // Jika shift melewati tengah malam
        if ($jamPulang->lt($jamMasuk)) {
            $tanggalPulang = Carbon::createFromFormat('Y-m-d H:i:s', $jadwalKemarin->tanggal . ' ' . $jadwalKemarin->jam_masuk)
                                   ->addHours($jamPulang->diffInHours($jamMasuk));

            // Cek apakah sekarang berada dalam rentang shift tersebut
            if ($now->lessThanOrEqualTo($tanggalPulang)) {
                return response()->json($jadwalKemarin);
            }
        }
    }

    // Tidak ditemukan jadwal
    return response()->json(['message' => 'Tidak ada jadwal untuk saat ini'], 404);
}
public function getRingkasan()
{
    $today = Carbon::today();

    $pagi = DB::table('jadwals')
        ->where('tanggal', $today)
        ->where('shift', 'pagi')
        ->distinct('user_id')
        ->count('user_id');

    $sore = DB::table('jadwals')
        ->where('tanggal', $today)
        ->where('shift', 'sore')
        ->distinct('user_id')
        ->count('user_id');

    $malam = DB::table('jadwals')
        ->where('tanggal', $today)
        ->where('shift', 'malam')
        ->distinct('user_id')
        ->count('user_id');

    return response()->json([
        'sift_pagi' => $pagi,
        'sift_sore' => $sore,
        'sift_malam' => $malam,
    ]);
}


public function index()
{
    $user = Auth::user();

    // Kalau admin -> semua jadwal, kalau bukan -> hanya jadwal miliknya
    if ($user->role === 'admin') {
        $data = Jadwal::with('user')->latest()->get();
    } else {
        $data = Jadwal::with('user')
            ->where('user_id', $user->id)
            ->latest()
            ->get();
    }

    return response()->json($data);
}

public function store(Request $request)
{
    $validated = $request->validate([
        'user_id' => 'required|exists:users,id',
        'tanggal' => 'required|date',
        'shift'   => 'required|in:pagi,sore,malam',
        'lokasi'  => 'required|string|max:255',
    ]);

    // Atur jam masuk dan jam pulang berdasarkan shift & lokasi
    if ($validated['shift'] === 'pagi') {
        if (strtolower($validated['lokasi']) === 'rumah sakit caruban') {
            $jamMasuk = '07:00:00'; // khusus RS Caruban
        } else {
            $jamMasuk = '08:00:00'; // default kantor
        }
        $jamPulang = '14:00:00';
    } elseif ($validated['shift'] === 'sore') {
        $jamMasuk = '14:00:00';
        $jamPulang = '21:00:00';
    } else { // shift malam
        $jamMasuk = '21:00:00';
        $jamPulang = '08:00:00'; // Pulang keesokan harinya
    }

    $jadwal = Jadwal::create([
        'user_id'   => $validated['user_id'],
        'tanggal'   => $validated['tanggal'],
        'shift'     => $validated['shift'],
        'lokasi'    => $validated['lokasi'],
        'jam_masuk' => $jamMasuk,
        'jam_pulang'=> $jamPulang,
    ]);

    return response()->json($jadwal, 201);
}



    public function destroy($id)
    {
        $jadwal = Jadwal::findOrFail($id);
        $jadwal->delete();
        return response()->json(['message' => 'Jadwal dihapus']);
    }

}

