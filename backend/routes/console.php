<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('about:erp', function (): void {
    $this->info('Modern Garment Addis ERP API foundation');
    $this->line('Database: PostgreSQL 18');
    $this->line('Tenant isolation: transaction-local context + Row-Level Security');
})->purpose('Display ERP application foundation information');


Schedule::command('regulatory:monitor-official-sources')
    ->everyFifteenMinutes()
    ->withoutOverlapping(30)
    ->onOneServer();
