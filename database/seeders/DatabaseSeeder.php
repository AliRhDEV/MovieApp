<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(Sprint2DemoSeeder::class);
        $this->call(Sprint3DemoSeeder::class);
        $this->call(BadgeSeeder::class);
    }
}
