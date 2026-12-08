<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('rol', ['admin', 'barbero'])->default('barbero')->after('password');
            $table->boolean('activo')->default(true)->after('rol');
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT ck_users_nombre CHECK (CHAR_LENGTH(TRIM(name)) >= 2)");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CHECK ck_users_nombre');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['rol', 'activo']);
        });
    }
};
