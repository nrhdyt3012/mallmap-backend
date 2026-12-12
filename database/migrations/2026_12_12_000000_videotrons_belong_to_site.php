<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Videotron wajib milik sebuah tempat; lantainya opsional (parkiran, fasad, dll.).
return new class extends Migration {
    // SQLite membangun ulang tabel saat kolom diubah. Di dalam transaksi, foreign key tidak bisa
    // dimatikan sehingga ad_schedules ikut terhapus (cascade).
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('videotrons', function (Blueprint $t) {
            $t->foreignId('site_id')->nullable()->constrained()->cascadeOnDelete();
        });

        DB::statement('UPDATE videotrons SET site_id = (SELECT site_id FROM floors WHERE floors.id = videotrons.floor_id)');

        Schema::table('videotrons', function (Blueprint $t) {
            $t->dropForeign(['floor_id']);
        });

        Schema::table('videotrons', function (Blueprint $t) {
            $t->unsignedBigInteger('site_id')->nullable(false)->change();
            $t->unsignedBigInteger('floor_id')->nullable()->change();
            $t->foreign('floor_id')->references('id')->on('floors')->nullOnDelete();
        });
    }

    // Perhatian: videotron tanpa lantai tidak bisa disimpan di skema lama, jadi ikut terhapus.
    public function down(): void
    {
        DB::table('videotrons')->whereNull('floor_id')->delete();

        Schema::table('videotrons', function (Blueprint $t) {
            $t->dropForeign(['floor_id']);
            $t->dropForeign(['site_id']);
        });

        Schema::table('videotrons', function (Blueprint $t) {
            $t->dropColumn('site_id');
        });

        Schema::table('videotrons', function (Blueprint $t) {
            $t->unsignedBigInteger('floor_id')->nullable(false)->change();
            $t->foreign('floor_id')->references('id')->on('floors')->cascadeOnDelete();
        });
    }
};
