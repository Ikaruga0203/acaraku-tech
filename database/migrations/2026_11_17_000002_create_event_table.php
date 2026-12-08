<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// DPPL 3.1.2 - Tabel event
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event', function (Blueprint $t) {
            $t->increments('id_event');
            $t->unsignedInteger('id_admin');
            $t->string('nama_event', 150);
            $t->text('deskripsi')->nullable();
            $t->dateTime('tanggal_mulai');
            $t->dateTime('tanggal_selesai');
            $t->string('lokasi', 200);
            $t->unsignedInteger('kapasitas');
            $t->dateTime('buka_daftar');
            $t->dateTime('tutup_daftar');
            $t->enum('status_event', ['draft', 'aktif', 'ditutup', 'dibatalkan'])->default('draft');
            $t->dateTime('created_at')->useCurrent();
            $t->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $t->foreign('id_admin', 'fk_event_admin')->references('id_admin')->on('admin')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `event` ADD CONSTRAINT chk_kapasitas CHECK (kapasitas > 0)');
            DB::statement('ALTER TABLE `event` ADD CONSTRAINT chk_tanggal CHECK (tanggal_selesai >= tanggal_mulai)');
            DB::statement('ALTER TABLE `event` ADD CONSTRAINT chk_daftar CHECK (tutup_daftar > buka_daftar)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event');
    }
};
