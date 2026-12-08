<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DPPL 3.1.1 - Tabel admin
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin', function (Blueprint $t) {
            $t->increments('id_admin');                        // INT UNSIGNED AUTO_INCREMENT
            $t->string('nama_lengkap', 100);
            $t->string('username', 50)->unique();
            $t->string('email', 100)->unique();
            $t->string('password_hash', 255);                  // hasil bcrypt, bukan plaintext
            $t->dateTime('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin');
    }
};
