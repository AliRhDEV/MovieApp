<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('badges') as $key => $rule) {
            Badge::firstOrCreate(['key' => $key], [
                'name' => $rule['name'],
                'description' => $rule['description'],
                'icon' => $rule['icon'],
            ]);
        }
    }
}
