<?php
namespace Database\Seeders;

use App\Models\{AdContent, AdSchedule, Category, Event, Floor, Site, User, Venue, Videotron};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Superadmin demo hanya dibuat bila belum ada superadmin sama sekali.
        if (!User::where('role', 'superadmin')->exists()) {
            // firstOrCreate: kata sandi yang sudah diganti tidak tertimpa saat seed dijalankan lagi
            User::firstOrCreate(['email' => 'admin@mallmap.test'], [
                'name' => 'Superadmin Demo',
                'role' => 'superadmin',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'admin123')),
            ]);
        }

        if (Site::exists()) return;   // data demo hanya diisi sekali

        foreach (['Makanan & Minuman', 'Retail', 'Hiburan', 'Buku & Alat Tulis', 'Layanan'] as $n) {
            Category::create(['name' => $n]);
        }
        $cat = Category::pluck('id', 'name');

        $royal = Site::create(['name' => 'Royal Plaza', 'type' => 'mall',
            'address' => 'Jl. Jend. A. Yani, Surabaya', 'lat' => -7.3125, 'lng' => 112.734]);
        $tp = Site::create(['name' => 'Tunjungan Plaza (demo)', 'type' => 'mall',
            'address' => 'Jl. Basuki Rahmat, Surabaya', 'lat' => -7.2624, 'lng' => 112.738]);

        $raw = 'https://raw.githubusercontent.com/nrhdyt3012/mallmap/main/denah/';
        $fl = [
            1 => Floor::create(['site_id' => $royal->id, 'level' => 1, 'name' => 'Lantai 1', 'plan_url' => $raw . 'royal-plaza-lantai-1.png'])->id,
            2 => Floor::create(['site_id' => $royal->id, 'level' => 2, 'name' => 'Lantai 2'])->id,
            3 => Floor::create(['site_id' => $tp->id, 'level' => 1, 'name' => 'Lantai 1'])->id,
        ];

        $vid = [];
        foreach ([
            [1, 'Retail', 'ACE Hardware', 'Perkakas dan perlengkapan rumah.', 0.75, 0.66],
            [1, 'Retail', 'Sport Station', 'Perlengkapan olahraga.', 0.21, 0.72],
            [1, 'Retail', 'Eiger Factory', 'Perlengkapan outdoor.', 0.57, 0.67],
            [1, 'Layanan', 'Bank Mandiri', 'Layanan perbankan.', 0.55, 0.54],
            [1, 'Retail', 'Payless', 'Sepatu dan fesyen.', 0.25, 0.825],
            [1, 'Retail', 'Proteam', 'Toko olahraga.', 0.57, 0.77],
            [1, 'Layanan', 'Christopher Salon', 'Salon dan perawatan rambut.', 0.27, 0.56],
            [1, 'Hiburan', 'Atrium Lantai 1', 'Area panggung untuk acara dan pameran.', 0.71, 0.51],
            [2, 'Hiburan', 'XXI Cinema', 'Bioskop.', -1, -1],
            [2, 'Hiburan', 'Timezone', 'Arena permainan keluarga.', -1, -1],
            [2, 'Makanan & Minuman', 'Food Court', 'Berbagai pilihan makanan.', -1, -1],
            [3, 'Makanan & Minuman', 'Toko Roti Sederhana', 'Roti dan kue.', -1, -1],
            [3, 'Makanan & Minuman', 'Cafe Tunjungan', 'Kafe santai.', -1, -1],
        ] as [$f, $c, $name, $desc, $x, $y]) {
            $vid[$name] = Venue::create(['floor_id' => $fl[$f], 'category_id' => $cat[$c],
                'name' => $name, 'description' => $desc, 'x' => $x, 'y' => $y])->id;
        }

        foreach ([
            ['Atrium Lantai 1', 'Konser JKT48', 'Penampilan spesial akhir tahun.', '2026-12-20 15:00:00', '2026-12-20 18:00:00'],
            ['ACE Hardware', 'Diskon Akhir Tahun ACE Hardware', 'Diskon hingga 30% untuk perkakas pilihan.', '2026-12-15 10:00:00', '2026-12-31 21:00:00'],
            ['Atrium Lantai 1', 'Band Tipe-X Live', 'Penampilan band live.', '2026-12-12 19:00:00', '2026-12-12 21:00:00'],
            ['XXI Cinema', 'Nonton Bareng Premiere', 'Pemutaran perdana film terbaru.', '2026-12-18 19:00:00', '2026-12-18 22:00:00'],
        ] as [$v, $t, $d, $s, $e]) {
            Event::create(['title' => $t, 'description' => $d, 'start_at' => $s, 'end_at' => $e])
                ->link([$vid[$v]], [Venue::find($vid[$v])->floor->site_id]);
        }

        $vt = Videotron::create(['site_id' => $royal->id, 'floor_id' => $fl[1], 'name' => 'Videotron Lantai 1 Timur',
            'location_desc' => 'Dekat pintu timur lantai 1', 'x' => 950, 'y' => 230]);

        $ads = [];
        foreach ([
            ['Promo Akhir Tahun', 'Gramedia', 'https://www.w3schools.com/html/mov_bbb.mp4'],
            ['Menu Burger Baru', 'McDonald\'s', 'https://media.w3.org/2010/05/sintel/trailer.mp4'],
            ['Diskon Perkakas', 'Mr DIY', 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4'],
        ] as $i => [$t, $adv, $url]) {
            $ads[$i + 1] = AdContent::create(['title' => $t, 'advertiser' => $adv, 'duration_sec' => 120, 'video_url' => $url])->id;
        }

        // [iklan, mulai, selesai, urutan]
        foreach ([[1, '06:00', '12:00', 1], [2, '06:00', '12:00', 2], [2, '12:00', '18:00', 1],
                  [3, '12:00', '18:00', 2], [3, '18:00', '06:00', 1], [1, '18:00', '06:00', 2]] as [$ad, $s, $e, $o]) {
            AdSchedule::create(['videotron_id' => $vt->id, 'ad_content_id' => $ads[$ad],
                'start_at' => $s, 'end_at' => $e, 'play_order' => $o]);
        }
    }
}