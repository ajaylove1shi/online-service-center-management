<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('csc:recurring', function () {
    $n = \App\Services\RecurringService::run();
    $this->info("Generated $n recurring expense(s).");
})->purpose('Create due recurring expenses');

\Illuminate\Support\Facades\Schedule::command('csc:recurring')->daily();
