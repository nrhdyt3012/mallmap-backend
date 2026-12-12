<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Event boleh punya banyak tempat dan banyak venue, atau tanpa venue sama sekali.
return new class extends Migration {
    // Lihat catatan di migrasi videotron: SQLite membangun ulang tabel.
    public $withinTransaction = false;

    public function up(): void
    {
        // venue dihapus tidak lagi ikut menghapus event
        Schema::table('events', function (Blueprint $t) {
            $t->dropForeign(['venue_id']);
        });
        Schema::table('events', function (Blueprint $t) {
            $t->unsignedBigInteger('venue_id')->nullable()->change();
            $t->foreign('venue_id')->references('id')->on('venues')->nullOnDelete();
        });

        Schema::create('event_venue', function (Blueprint $t) {
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $t->smallInteger('position')->default(0); // 0 = venue utama
            $t->primary(['event_id', 'venue_id']);
        });
        Schema::create('event_site', function (Blueprint $t) {
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->primary(['event_id', 'site_id']);
        });

        // pindahkan data lama
        DB::statement('INSERT INTO event_venue (event_id, venue_id, position)
            SELECT id, venue_id, 0 FROM events WHERE venue_id IS NOT NULL');
        DB::statement('INSERT INTO event_site (event_id, site_id)
            SELECT e.id, f.site_id FROM events e
            JOIN venues v ON v.id = e.venue_id
            JOIN floors f ON f.id = v.floor_id');
    }

    // Perhatian: skema lama hanya menampung satu venue; event tanpa venue ikut terhapus.
    public function down(): void
    {
        DB::statement('UPDATE events SET venue_id = (SELECT venue_id FROM event_venue
            WHERE event_venue.event_id = events.id ORDER BY position LIMIT 1)');

        Schema::dropIfExists('event_venue');
        Schema::dropIfExists('event_site');
        DB::table('events')->whereNull('venue_id')->delete();

        Schema::table('events', function (Blueprint $t) {
            $t->dropForeign(['venue_id']);
        });
        Schema::table('events', function (Blueprint $t) {
            $t->unsignedBigInteger('venue_id')->nullable(false)->change();
            $t->foreign('venue_id')->references('id')->on('venues')->cascadeOnDelete();
        });
    }
};
