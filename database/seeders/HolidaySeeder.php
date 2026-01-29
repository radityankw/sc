<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Holiday;

class HolidaySeeder extends Seeder
{
    
    public function run(): void
    {
        $holidays = [
            ['tgl' => '2026-01-01', 'deskripsi' => 'Tahun Baru 2026 Masehi'],
            ['tgl' => '2026-01-16', 'deskripsi' => 'Isra Mikraj Nabi Muhammad SAW'],
            ['tgl' => '2026-02-17', 'deskripsi' => 'Tahun Baru Imlek 2577 Kongzili'],
            ['tgl' => '2026-03-19', 'deskripsi' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
            ['tgl' => '2026-03-21', 'deskripsi' => 'Hari Raya Idul Fitri 1447 H'],
            ['tgl' => '2026-03-22', 'deskripsi' => 'Hari Raya Idul Fitri 1447 H'],
            ['tgl' => '2026-04-03', 'deskripsi' => 'Wafat Yesus Kristus'],
            ['tgl' => '2026-04-05', 'deskripsi' => 'Kebangkitan Yesus Kristus (Paskah)'],
            ['tgl' => '2026-05-01', 'deskripsi' => 'Hari Buruh Internasional'],
            ['tgl' => '2026-05-14', 'deskripsi' => 'Kenaikan Yesus Kristus'],
            ['tgl' => '2026-05-27', 'deskripsi' => 'Hari Raya Idul Adha 1447 H'],
            ['tgl' => '2026-05-31', 'deskripsi' => 'Hari Raya Waisak 2570 BE'],
            ['tgl' => '2026-06-01', 'deskripsi' => 'Hari Lahir Pancasila'],
            ['tgl' => '2026-06-16', 'deskripsi' => 'Tahun Baru Islam 1448 H'],
            ['tgl' => '2026-08-17', 'deskripsi' => 'Hari Kemerdekaan Republik Indonesia'],
            ['tgl' => '2026-08-25', 'deskripsi' => 'Maulid Nabi Muhammad SAW'],
            ['tgl' => '2026-12-25', 'deskripsi' => 'Hari Raya Natal'],
        ];

        foreach ($holidays as $holiday) {
            Holiday::create($holiday);
        }
    }
}