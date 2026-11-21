<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            return;
        }

        $this->call([
            RoleSeeder::class,
            Sprint2DemoSeeder::class,
            Sprint3DemoSeeder::class,
        ]);
    }
}
