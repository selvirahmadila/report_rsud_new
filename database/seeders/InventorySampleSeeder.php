<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class InventorySampleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MasterBarangRsudSeeder::class);
    }
}
