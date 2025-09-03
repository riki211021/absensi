<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User; // <--- tambahkan ini jika belum ada

class Jadwal extends Model
{
    use HasFactory;

protected $fillable = [
    'user_id',
    'tanggal',
    'shift',
    'lokasi', // tambahkan ini
    'jam_masuk',
    'jam_pulang',
];


    // Tambahkan relasi ini
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
