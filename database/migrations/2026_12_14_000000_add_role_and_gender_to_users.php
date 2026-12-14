<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('gender', 10)->default('');        // laki-laki | perempuan
            $t->string('role', 12)->default('viewer');    // viewer | admin | superadmin
        });

        // akun yang sudah ada adalah akun pengelola: jadikan superadmin agar tetap bisa masuk
        DB::table('users')->update(['role' => 'superadmin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['gender', 'role']);
        });
    }
};
