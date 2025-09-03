<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\User;
use Carbon\Carbon; 
use App\Models\PengajuanIzin;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
public function absenMasuk(Request $request)
{
    $userId = $request->user()->id;
    $now = Carbon::now();
    $today = $now->toDateString();
    $jam = $now->format('H:i:s');

    $tanggalAbsen = $today;
    $shift = null;

    // Jika sebelum jam 08:00, mungkin shift sore kemarin
    if ($jam < '08:00:00') {
        $kemarin = Carbon::yesterday()->toDateString();
        $jadwalKemarin = Jadwal::where('user_id', $userId)
            ->where('tanggal', $kemarin)
            ->where('shift', 'sore')
            ->first();

        if ($jadwalKemarin) {
            $tanggalAbsen = $kemarin;
            $shift = 'sore';
        }
    }

    // Ambil jadwal berdasarkan tanggalAbsen
    $jadwal = Jadwal::where('user_id', $userId)
        ->where('tanggal', $tanggalAbsen)
        ->first();

    if (!$jadwal) {
        return response()->json(['message' => 'Jadwal tidak ditemukan'], 404);
    }

    // Cek apakah sudah absen
    $cekAbsen = Absensi::where('user_id', $userId)
        ->where('tanggal', $tanggalAbsen)
        ->first();

    if ($cekAbsen) {
        return response()->json(['message' => 'Anda sudah absen untuk shift ini.'], 400);
    }

    // Hitung terlambat
    $jamMasukSekarang = $now;
    $jamMasukJadwal = Carbon::parse($jadwal->jam_masuk);
    $terlambat = null;

    if ($jamMasukSekarang->gt($jamMasukJadwal)) {
        $terlambat = $jamMasukJadwal->diff($jamMasukSekarang)->format('%H:%I:%S');
    }

    $absensi = Absensi::create([
        'user_id' => $userId,
        'tanggal' => $tanggalAbsen,
        'jam_masuk' => $jamMasukSekarang->format('H:i:s'),
        'terlambat' => $terlambat,
        'shift' => $shift ?? $jadwal->shift,
    ]);

    return response()->json([
        'message' => 'Absen masuk berhasil',
        'data' => $absensi,
    ]);
}




public function absenPulang(Request $request)
{
    $userId = $request->user()->id;
    $now = Carbon::now();

    // Ambil absensi hari ini atau kemarin (karena shift bisa lintas hari)
    $absensi = Absensi::where('user_id', $userId)
                      ->whereIn('tanggal', [Carbon::today()->toDateString(), Carbon::yesterday()->toDateString()])
                      ->orderByDesc('tanggal')
                      ->first();

    if (!$absensi) {
        return response()->json(['message' => 'Anda belum absen masuk hari ini atau semalam.'], 400);
    }

    if ($absensi->jam_pulang) {
        return response()->json(['message' => 'Anda sudah absen pulang.'], 400);
    }

    // Ambil jadwal sesuai tanggal absensi
    $jadwal = Jadwal::where('user_id', $userId)
                    ->where('tanggal', $absensi->tanggal)
                    ->first();

    if (!$jadwal) {
        return response()->json(['message' => 'Jadwal tidak ditemukan untuk tanggal absen.'], 400);
    }

    $jamMasukShift = Carbon::createFromFormat('H:i:s', $jadwal->jam_masuk);
    $jamPulangShift = Carbon::createFromFormat('H:i:s', $jadwal->jam_pulang);

    // Buat waktu pulang shift berdasarkan tanggal jadwal
    $waktuPulangShift = Carbon::parse($jadwal->tanggal . ' ' . $jadwal->jam_pulang);
    if ($jamPulangShift->lt($jamMasukShift)) {
        // Shift lintas hari, tambahkan 1 hari
        $waktuPulangShift->addDay();
    }

    // Cek apakah sudah waktunya absen pulang
    if ($now->lt($waktuPulangShift)) {
        return response()->json([
            'message' => 'Belum waktunya absen pulang. Jam pulang shift Anda adalah ' . $waktuPulangShift->format('Y-m-d H:i'),
        ], 400);
    }

    // Simpan jam pulang
    $absensi->jam_pulang = $now->format('H:i:s');
    $absensi->save();

    return response()->json(['message' => 'Absen pulang berhasil', 'data' => $absensi]);
}




public function absenToday($id)
{
    $now = Carbon::now();
    $today = $now->toDateString();
    $yesterday = Carbon::yesterday()->toDateString();

    $absen = Absensi::where('user_id', $id)
        ->where(function ($query) use ($today, $yesterday, $now) {
            $query->where('tanggal', $today);
            
            // Jika sekarang sebelum jam 08:00, juga cek shift sore kemarin
            if ($now->format('H:i:s') < '08:00:00') {
                $query->orWhere(function ($q) use ($yesterday) {
                    $q->where('tanggal', $yesterday)->where('shift', 'sore');
                });
            }
        })
        ->first();

    if (!$absen) {
        return response()->json(null, 404);
    }

    return response()->json($absen);
}





public function statistikBulanan($id)
{
    $bulanIni = now()->format('m');
    $tahunIni = now()->format('Y');

    $hadir = Absensi::where('user_id', $id)
        ->whereMonth('tanggal', $bulanIni)
        ->whereYear('tanggal', $tahunIni)
        ->whereNotNull('jam_masuk')
        ->count();

    $izin = PengajuanIzin::where('user_id', $id)
        ->where('jenis', 'izin')
        ->where('status', 'disetujui') // hanya yang disetujui
        ->whereMonth('tanggal', $bulanIni)
        ->whereYear('tanggal', $tahunIni)
        ->count();

    $sakit = PengajuanIzin::where('user_id', $id)
        ->where('jenis', 'sakit')
        ->where('status', 'disetujui') // hanya yang disetujui
        ->whereMonth('tanggal', $bulanIni)
        ->whereYear('tanggal', $tahunIni)
        ->count();

    $terlambat = Absensi::where('user_id', $id)
        ->whereMonth('tanggal', $bulanIni)
        ->whereYear('tanggal', $tahunIni)
        ->whereNotNull('terlambat')
        ->count();

    return response()->json([
        'hadir' => $hadir,
        'izin' => $izin,
        'sakit' => $sakit,
        'terlambat' => $terlambat,
    ]);
}

public function getAbsenByMonth(Request $request)
{
    $user = $request->user();

    $bulan = $request->query('bulan') ?? now()->format('m'); // Default bulan ini
    $tahun = $request->query('tahun') ?? now()->format('Y'); // Default tahun ini

    $absensi = Absensi::where('user_id', $user->id)
        ->whereMonth('tanggal', $bulan)
        ->whereYear('tanggal', $tahun)
        ->orderBy('tanggal', 'asc')
        ->get(['tanggal', 'jam_masuk', 'jam_pulang', 'terlambat', 'shift']); // pilih field sesuai kebutuhan

    return response()->json($absensi);
}

public function rekapHariIni()
{
    $tanggalHariIni = Carbon::today();

    $rekap = [
        'pagi' => [
            'hadir' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'pagi')->whereNotNull('jam_masuk')->count(),
            'tidak_hadir' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'pagi')->whereNull('jam_masuk')->count(),
            'terlambat' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'pagi')->whereNotNull('terlambat')->count(),
        ],
        'sore' => [
            'hadir' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'sore')->whereNotNull('jam_masuk')->count(),
            'tidak_hadir' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'sore')->whereNull('jam_masuk')->count(),
            'terlambat' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'sore')->whereNotNull('terlambat')->count(),
        ],
        'malam' => [
            'hadir' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'malam')->whereNotNull('jam_masuk')->count(),
            'tidak_hadir' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'malam')->whereNull('jam_masuk')->count(),
            'terlambat' => Absensi::where('tanggal', $tanggalHariIni)->where('shift', 'malam')->whereNotNull('terlambat')->count(),
        ]
    ];

    return response()->json($rekap);
}


public function index(Request $request)
{
    $bulan = intval($request->input('bulan'));
    $tahun = intval($request->input('tahun'));
    $nama = $request->input('nama');

    // --- 1. Ambil data absensi + lembur ---
    $queryAbsensi = DB::table('absensis')
        ->join('users', 'absensis.user_id', '=', 'users.id')
        ->leftJoin('lemburs', function ($join) {
            $join->on('absensis.user_id', '=', 'lemburs.user_id')
                 ->on('absensis.tanggal', '=', 'lemburs.tanggal');
        })
        ->select(
            'users.id as user_id',
            'users.name as nama',
            'absensis.tanggal',
            DB::raw("COALESCE(lemburs.lembur_kerja, absensis.shift) as status")
        )
        ->whereMonth('absensis.tanggal', $bulan)
        ->whereYear('absensis.tanggal', $tahun);

    if (!empty($nama)) {
        $queryAbsensi->where('users.name', 'like', "%$nama%");
    }

    // --- 2. Ambil data izin yang disetujui ---
    $queryIzin = DB::table('pengajuan_izin')
        ->join('users', 'pengajuan_izin.user_id', '=', 'users.id')
        ->select(
            'users.id as user_id',
            'users.name as nama',
            'pengajuan_izin.tanggal',
            'pengajuan_izin.jenis as status'
        )
        ->where('pengajuan_izin.status', 'disetujui')
        ->whereMonth('pengajuan_izin.tanggal', $bulan)
        ->whereYear('pengajuan_izin.tanggal', $tahun);

    if (!empty($nama)) {
        $queryIzin->where('users.name', 'like', "%$nama%");
    }

    // --- 3. Gabungkan absensi + izin ---
    $data = $queryAbsensi->unionAll($queryIzin)->get();

    // --- 4. Format hasil per user & tanggal ---
   $result = [];
foreach ($data as $row) {
    $tanggalAngka = date('j', strtotime($row->tanggal));

    if (!isset($result[$row->user_id])) {
        $result[$row->user_id] = [
            'user_id' => $row->user_id,
            'nama'    => $row->nama,
            'absensi' => []
        ];
    }

    $result[$row->user_id]['absensi'][$tanggalAngka] = $row->status;
}

return response()->json(array_values($result));


  
}







public function harian(Request $request)
{
    $userId = $request->input('user_id');
    $bulan  = intval($request->input('bulan'));
    $tahun  = intval($request->input('tahun'));

    // --- 1. Data absensi + lembur ---
    $absensi = DB::table('absensis')
        ->leftJoin('lemburs', function($join) {
            $join->on('absensis.user_id', '=', 'lemburs.user_id')
                 ->on('absensis.tanggal', '=', 'lemburs.tanggal');
        })
        ->where('absensis.user_id', $userId)
        ->whereMonth('absensis.tanggal', $bulan)
        ->whereYear('absensis.tanggal', $tahun)
        ->select(
            'absensis.tanggal',
            'absensis.shift as keterangan',
            'absensis.terlambat',
            'absensis.jam_pulang',
            'lemburs.lembur_kerja as lembur'
        );

    // --- 2. Data izin yang disetujui ---
    $izin = DB::table('pengajuan_izin')
        ->where('user_id', $userId)
        ->where('status', 'disetujui')
        ->whereMonth('tanggal', $bulan)
        ->whereYear('tanggal', $tahun)
        ->select(
            'tanggal',
            DB::raw("jenis as keterangan"),
            DB::raw("NULL as terlambat"),
            DB::raw("NULL as jam_pulang"),
            DB::raw("NULL as lembur")
        );

    // --- 3. Gabungkan absensi + izin ---
    $data = $absensi->unionAll($izin)
        ->orderBy('tanggal')
        ->get();

    // --- 4. Tambahkan nama karyawan ---
    $nama = DB::table('users')->where('id', $userId)->value('name');

    return response()->json([
        'nama' => $nama,
        'absensi' => $data
    ]);
}






}
