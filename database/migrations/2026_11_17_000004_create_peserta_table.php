<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DPPL 3.1.4 - Tabel peserta (satu baris = satu pendaftaran)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peserta', function (Blueprint $t) {
            $t->increments('id_peserta');
            $t->unsignedInteger('id_event');
            $t->unsignedInteger('id_kategori');
            $t->string('nama_lengkap', 100);
            $t->string('email', 100);
            $t->string('no_whatsapp', 20);
            $t->string('institusi', 100)->nullable();
            $t->string('nim_nik', 30)->nullable();
            $t->dateTime('waktu_registrasi')->useCurrent();

            $t->unique(['id_event', 'email'], 'uk_peserta_email');
            $t->foreign('id_event', 'fk_peserta_event')->references('id_event')->on('event')->cascadeOnDelete();
            // FK komposit: kategori harus milik event yang sama
            $t->foreign(['id_kategori', 'id_event'], 'fk_peserta_kategori')
                ->references(['id_kategori', 'id_event'])->on('kategori_tiket')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta');
    }
};
