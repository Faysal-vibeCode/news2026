<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed only safe structural reference data (no demo news or insecure admin accounts).
     */
    public function run(): void
    {
        $this->call(FoundationReferenceSeeder::class);
    }
}
