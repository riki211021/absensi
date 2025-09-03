<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\PengajuanIzinController;
use App\Http\Controllers\LemburController;


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', fn(Request $request) => response()->json([
        'message' => 'Data user berhasil diambil',
        'user' => $request->user()
    ]));

    Route::put('/users1/{id}', [UserController::class, 'updateadmin']);
    Route::put('/user/update', [UserController::class, 'update']);
    Route::apiResource('users', UserController::class);
    Route::get('/users1', [UserController::class, 'datauser']);
    Route::post('/users1', [UserController::class, 'store']);
    Route::get('/users', [UserController::class, 'index']);

    Route::get('/jadwal-today/{user_id}', [JadwalController::class, 'today']);
    Route::get('/jadwal-user-today', [JadwalController::class, 'getJadwalUserHariIni']);
    Route::get('/dashboard/ringkasan', [JadwalController::class, 'getRingkasan']);
    Route::get('/jadwal', [JadwalController::class, 'index']); 
    Route::post('/jadwal', [JadwalController::class, 'store']);
    Route::delete('/jadwal/{id}', [JadwalController::class, 'destroy']); 

    Route::post('/absen-masuk', [AbsensiController::class, 'absenMasuk']);
    Route::post('/absen-pulang', [AbsensiController::class, 'absenPulang']);
    Route::get('/absensi-today/{id}', [AbsensiController::class, 'absenToday']);
    Route::get('/statistik-bulanan/{user_id}', [AbsensiController::class, 'statistikBulanan']);
    Route::get('/rekap-absensi', [AbsensiController::class, 'rekapHariIni']);
    Route::get('/absensi', [AbsensiController::class, 'getAbsenByMonth']);
    Route::get('/rekap-absensi-bulanan', [AbsensiController::class, 'index']);
    Route::get('/absensi-harian', [AbsensiController::class, 'harian']);




    Route::get('/pengajuan-izin', [PengajuanIzinController::class, 'index']);
    Route::post('/pengajuan-izin', [PengajuanIzinController::class, 'store']);
    Route::put('/pengajuan-izin/{id}/status', [PengajuanIzinController::class, 'updateStatus']);
    Route::get('/sisa-cuti', [PengajuanIzinController::class, 'getSisaCuti']);
    Route::get('/pengajuan-izin/menunggu', [PengajuanIzinController::class, 'izinMenunggu']);

    Route::apiResource('lembur', LemburController::class);
    

    
Route::post('/user/upload-foto', [UserController::class, 'uploadFoto'])->middleware('auth:sanctum');
Route::delete('/user/delete-foto', [UserController::class, 'hapusFotoProfil']);


});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


