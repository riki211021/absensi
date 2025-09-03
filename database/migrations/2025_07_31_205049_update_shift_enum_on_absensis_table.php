<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE absensis MODIFY shift ENUM('pagi', 'sore', 'malam') NOT NULL");
    }

    public function down()
    {
        DB::statement("ALTER TABLE absensis MODIFY shift ENUM('pagi', 'sore') NOT NULL");
    }
};
