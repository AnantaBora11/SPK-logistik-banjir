<?php

namespace Database\Seeders;

use App\Services\SpkDefaultResetService;
use Illuminate\Database\Seeder;

class AlternatifSeeder extends Seeder
{
    public function run(): void
    {
        app(SpkDefaultResetService::class)->resetOperasiDefault();
    }
}
