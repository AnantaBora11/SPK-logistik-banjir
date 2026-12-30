<?php

namespace Database\Seeders;

use App\Services\SpkDefaultResetService;
use Illuminate\Database\Seeder;

class SpkParameterSeeder extends Seeder
{
    public function run(): void
    {
        app(SpkDefaultResetService::class)->resetAll();
    }
}
