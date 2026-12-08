<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Gọi bộ dữ liệu mẫu chính để tạo tài khoản và dữ liệu quản lý phòng trọ. */
    public function run(): void
    {
        $this->call(RentalDemoSeeder::class);
    }
}
