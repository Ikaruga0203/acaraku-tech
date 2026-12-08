<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DPPL 3.1.5 - Tabel tiket (relasi 1:1 dengan peserta)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiket', function (Blueprint $t) {
            $t->increments('id_tiket');
            $t->unsignedInteger('id_peserta')->unique();
            $t->string('kode_tiket', 30)->unique();            // mis. EVT01-000123
            $t->string('qr_token', 128)->unique();             // token acak isi QR Code
            $t->enum('status_tiket', ['aktif', 'hadir', 'dibatalkan'])->default('aktif');
            $t->enum('status_email', ['pending', 'terkirim', 'gagal'])->default('pending');
            $t->dateTime('waktu_terbit')->useCurrent();
            $t->dateTime('waktu_checkin')->nullable();         // disiapkan untuk fase berikutnya

            $t->foreign('id_peserta', 'fk_tiket_peserta')->references('id_peserta')->on('peserta')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiket');
    }
};
