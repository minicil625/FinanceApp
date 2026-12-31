<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('expenses:cleanup-temp-receipts', function () {
    $cutoff = now()->subDay()->getTimestamp();
    $deleted = 0;

    foreach (['local', 'public'] as $disk) {
        if (!Storage::disk($disk)->exists('temp_receipts')) {
            continue;
        }

        foreach (Storage::disk($disk)->files('temp_receipts') as $file) {
            if (Storage::disk($disk)->lastModified($file) < $cutoff) {
                Storage::disk($disk)->delete($file);
                $deleted++;
            }
        }
    }

    $this->info("Cleaned up {$deleted} stale temporary receipt file(s).");
})->purpose('Delete temporary receipt uploads older than 24 hours');

Schedule::command('expenses:cleanup-temp-receipts')->daily();
