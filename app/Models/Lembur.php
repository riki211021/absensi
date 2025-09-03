<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Lembur extends Model
{
    protected $fillable = ['user_id', 'tanggal', 'lembur_kerja', 'jenis_lembur'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

