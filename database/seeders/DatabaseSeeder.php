<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh acaraku.tech (seluruhnya fiktif), sama dengan versi PHP native:
 * 1 akun admin (admin / admin12345), 4 event, 512 peserta beserta tiketnya.
 * Jalankan: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sql = file_get_contents(database_path('seeders/data/data_contoh.sql'));
        // Pisahkan per pernyataan INSERT INTO.
        $perintah = preg_split('/;\s*\R(?=INSERT INTO)/', trim($sql));
        foreach ($perintah as $p) {
            $p = trim(preg_replace('/^--.*$/m', '', $p));
            if ($p !== '') {
                DB::unprepared(rtrim($p, ';'));
            }
        }
    }
}
