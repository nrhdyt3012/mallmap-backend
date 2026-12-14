<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Superadmin hanya satu: akun paling lama tetap superadmin, sisanya menjadi admin.
return new class extends Migration {
    public function up(): void
    {
        $keep = DB::table('users')->where('role', 'superadmin')->min('id');
        if ($keep) {
            DB::table('users')->where('role', 'superadmin')->where('id', '!=', $keep)->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        // peran lama tidak diketahui lagi, jadi tidak dikembalikan
    }
};
