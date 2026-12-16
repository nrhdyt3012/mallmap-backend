<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Masa kontrak pindah dari tiap blok tayang ke konten iklan; target spot per hari dihapus.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('ad_contents', function (Blueprint $t) {
            $t->string('start_date', 10)->default(''); // kosong = tanpa batas
            $t->string('end_date', 10)->default('');
        });

        // Gabungkan tanggal dari semua blok: mulai paling awal, selesai paling akhir.
        // Bila ada satu blok tanpa batas, kontennya juga tanpa batas.
        foreach (DB::table('ad_schedules')->get()->groupBy('ad_content_id') as $id => $rows) {
            DB::table('ad_contents')->where('id', $id)->update([
                'start_date' => $rows->contains('start_date', '') ? '' : $rows->min('start_date'),
                'end_date' => $rows->contains('end_date', '') ? '' : $rows->max('end_date'),
            ]);
        }

        Schema::table('ad_schedules', function (Blueprint $t) {
            $t->dropColumn(['start_date', 'end_date', 'daily_target']);
        });
    }

    public function down(): void
    {
        Schema::table('ad_schedules', function (Blueprint $t) {
            $t->string('start_date', 10)->default('');
            $t->string('end_date', 10)->default('');
            $t->unsignedInteger('daily_target')->default(0);
        });

        foreach (DB::table('ad_contents')->get() as $ad) {
            DB::table('ad_schedules')->where('ad_content_id', $ad->id)
                ->update(['start_date' => $ad->start_date, 'end_date' => $ad->end_date]);
        }

        Schema::table('ad_contents', function (Blueprint $t) {
            $t->dropColumn(['start_date', 'end_date']);
        });
    }
};
