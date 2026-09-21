<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            GlobalSettingSeeder::class,
            RABSeeder::class, // Sample Project 1
            RenovasiWitelNusaTenggaraSeeder::class, // Sample Project 2
            PekerjaanPlafonPengecatanPompaClsMandalikaSeeder::class, // Sample Project 3
        ]);
    }
}
