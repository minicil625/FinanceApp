<?php

use App\Models\RecurringExpense;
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

Artisan::command('expenses:process-recurring', function () {
    $today = now()->toDateString();
    $dueBills = RecurringExpense::with(['user', 'category', 'wallet'])
        ->where('is_active', true)
        ->whereDate('next_due_date', '<=', $today)
        ->get();

    $processed = 0;

    foreach ($dueBills as $bill) {
        // Process missed occurrences up to today (safety cap of 12 iterations)
        $guard = 0;
        while ($bill->next_due_date->toDateString() <= $today && $guard < 12) {
            $bill->processOccurrence($bill->next_due_date);
            $bill->refresh();
            $processed++;
            $guard++;
        }
    }

    $this->info("Processed {$processed} due recurring bill(s).");
})->purpose('Auto-log due recurring expenses and advance their next due dates');

Schedule::command('expenses:cleanup-temp-receipts')->daily();
Schedule::command('expenses:process-recurring')->daily();
