<?php

namespace Database\Seeders;

use App\Support\BootstrapDefaults;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(BootstrapDefaults::class)->ensure();
    }
}
