<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('type', 30)->default('mall');
            $t->string('address')->default('');
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
        });
        Schema::create('floors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->smallInteger('level');
            $t->string('name', 50);
            $t->string('plan_url', 500)->default('');   // link gambar denah
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
        });
        Schema::create('venues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('floor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->constrained();
            $t->string('name', 150);
            $t->text('description')->default('');
            $t->float('x')->default(-1);   // pecahan 0..1 dari gambar denah; -1 = belum ada pin
            $t->float('y')->default(-1);
        });
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $t->string('title', 200);
            $t->text('description')->default('');
            $t->dateTime('start_at');
            $t->dateTime('end_at');
        });
        Schema::create('videotrons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('floor_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('location_desc')->default('');
            $t->float('x')->default(950);
            $t->float('y')->default(230);
        });
        Schema::create('ad_contents', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->string('advertiser', 150)->default('');
            $t->unsignedSmallInteger('duration_sec')->default(10);
            $t->string('video_url', 500)->default('');   // mp4, mp3, foto, atau YouTube
            $t->boolean('is_image')->default(false);
        });
        Schema::create('ad_schedules', function (Blueprint $t) {   // blok jam harian
            $t->id();
            $t->foreignId('videotron_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ad_content_id')->constrained('ad_contents')->cascadeOnDelete();
            $t->string('start_at', 5);   // 'HH:mm'
            $t->string('end_at', 5);     // 'HH:mm', boleh lebih kecil dari start_at (lewat tengah malam)
            $t->smallInteger('play_order')->default(1);
            $t->index('videotron_id');
        });
    }

    public function down(): void
    {
        foreach (['ad_schedules', 'ad_contents', 'videotrons', 'events', 'venues', 'categories', 'floors', 'sites'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};