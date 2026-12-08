<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// DPPL 3.1.3 - Tabel kategori_tiket
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_tiket', function (Blueprint $t) {
            $t->increments('id_kategori');
            $t->unsignedInteger('id_event');
            $t->string('nama_kategori', 80);
            $t->decimal('harga', 12, 2)->default(0);
            $t->unsignedInteger('kuota');

            $t->unique(['id_event', 'nama_kategori'], 'uk_kategori_nama');
            $t->unique(['id_kategori', 'id_event'], 'uk_kategori_event');   // untuk FK komposit dari peserta
            $t->foreign('id_event', 'fk_kategori_event')->references('id_event')->on('event')->cascadeOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kategori_tiket ADD CONSTRAINT chk_harga CHECK (harga >= 0)');
            DB::statement('ALTER TABLE kategori_tiket ADD CONSTRAINT chk_kuota CHECK (kuota > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_tiket');
    }
};
