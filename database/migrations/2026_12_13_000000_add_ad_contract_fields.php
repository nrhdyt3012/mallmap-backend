<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Spesifikasi layar, hari tayang, masa kontrak, dan target spot per hari.
// Hanya menambah kolom dengan nilai bawaan, jadi data lama tetap berlaku.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('videotrons', function (Blueprint $t) {
            $t->string('screen_size', 40)->default('');
            $t->string('orientation', 10)->default('landscape');
            $t->string('resolution', 20)->default('');
            $t->string('aspect_ratio', 10)->default('');
            $t->string('open_at', 5)->default('');  // kosong = 24 jam
            $t->string('close_at', 5)->default('');
        });

        Schema::table('ad_schedules', function (Blueprint $t) {
            $t->string('days', 7)->default('1234567'); // 1 = Senin ... 7 = Minggu
            $t->string('start_date', 10)->default(''); // kosong = tanpa batas
            $t->string('end_date', 10)->default('');
            $t->unsignedInteger('daily_target')->default(0); // 0 = tanpa target
        });
    }

    public function down(): void
    {
        Schema::table('videotrons', function (Blueprint $t) {
            $t->dropColumn(['screen_size', 'orientation', 'resolution', 'aspect_ratio', 'open_at', 'close_at']);
        });
        Schema::table('ad_schedules', function (Blueprint $t) {
            $t->dropColumn(['days', 'start_date', 'end_date', 'daily_target']);
        });
    }
};
