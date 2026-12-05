<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'pelanggan'])->default('pelanggan')->after('password');
            $table->string('no_hp', 20)->nullable()->after('role');
            $table->string('alamat')->nullable()->after('no_hp');
            $table->enum('wilayah', ['Kota Blitar', 'Kabupaten Blitar'])->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'no_hp', 'alamat', 'wilayah']);
        });
    }
};