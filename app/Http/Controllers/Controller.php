<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Safely resolve and clamp month (1–12) and year (2000–2100) query inputs.
     *
     * @return array{0: int, 1: int}
     */
    protected function resolveMonthYear(Request $request): array
    {
        $rawMonth = $request->input('month');
        $rawYear = $request->input('year');

        $month = is_numeric($rawMonth) ? (int) $rawMonth : (int) now()->month;
        $year = is_numeric($rawYear) ? (int) $rawYear : (int) now()->year;

        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->year;
        }

        return [$month, $year];
    }
}
