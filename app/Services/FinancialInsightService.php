<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FinancialInsightService
{
    /**
     * Generate bilingual (EN/ID) monthly financial insights using configured Groq text LLM,
     * with a smart deterministic statistical fallback when API key is missing or unreachable.
     *
     * @return array{source: string, summary: string, highlights: array<int, string>, tip: string}
     */
    public function analyzeMonth(User $user, int $month, int $year, string $locale = 'en'): array
    {
        $month = max(1, min(12, $month));
        $year = max(2000, min(2100, $year));
        $locale = in_array($locale, ['en', 'id'], true) ? $locale : 'en';
        $metrics = $this->buildMetrics($user, $month, $year);

        if (config('services.groq.api_key')) {
            $aiResult = $this->generateWithGroq($metrics, $locale);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        return $this->buildDeterministicInsight($metrics, $locale);
    }

    protected function buildMetrics(User $user, int $month, int $year): array
    {
        $categories = $user->ensureDefaultCategories();
        $totalBudget = (int) round($user->getTotalBudget());

        $currentExpenses = Expense::where('user_id', $user->id)
            ->forMonth($month, $year)
            ->get(['category_id', 'category', 'amount', 'title']);

        $prevDate = now()->setDate($year, $month, 1)->subMonth();
        $prevTotalSpent = (int) Expense::where('user_id', $user->id)
            ->forMonth($prevDate->month, $prevDate->year)
            ->sum('amount');

        $totalSpent = (int) $currentExpenses->sum('amount');
        $monthlyIncomeLogged = (int) $user->incomes()->forMonth($month, $year)->sum('amount');
        $momDeltaPercent = $prevTotalSpent > 0
            ? round((($totalSpent - $prevTotalSpent) / $prevTotalSpent) * 100, 1)
            : null;

        $byCatId = $categories->keyBy('id');
        $byCatSlug = $categories->keyBy('slug');
        $catTotals = array_fill_keys($categories->pluck('id')->all(), 0);

        foreach ($currentExpenses as $exp) {
            $cid = $exp->category_id && $byCatId->has($exp->category_id)
                ? $exp->category_id
                : ($byCatSlug->get($exp->category)?->id);
            if ($cid && isset($catTotals[$cid])) {
                $catTotals[$cid] += (int) $exp->amount;
            }
        }

        $categoryBreakdown = [];
        foreach ($categories as $cat) {
            $spent = $catTotals[$cat->id] ?? 0;
            $budget = (int) round($totalBudget * ($cat->budget_percentage / 100));
            $categoryBreakdown[] = [
                'name' => $cat->displayName(),
                'spent' => $spent,
                'budget' => $budget,
                'over_budget' => $budget > 0 && $spent > $budget,
                'pct_used' => $budget > 0 ? round(($spent / $budget) * 100, 1) : 0,
            ];
        }

        usort($categoryBreakdown, fn ($a, $b) => $b['spent'] <=> $a['spent']);

        return [
            'period' => sprintf('%04d-%02d', $year, $month),
            'monthly_income_profile' => (int) $user->income,
            'monthly_income_logged' => $monthlyIncomeLogged,
            'spendable_budget' => $totalBudget,
            'total_spent' => $totalSpent,
            'prev_month_spent' => $prevTotalSpent,
            'mom_delta_percent' => $momDeltaPercent,
            'transaction_count' => $currentExpenses->count(),
            'categories' => $categoryBreakdown,
        ];
    }

    protected function generateWithGroq(array $metrics, string $locale): ?array
    {
        try {
            $langName = $locale === 'id' ? 'Bahasa Indonesia' : 'English';
            $jsonMetrics = json_encode($metrics, JSON_UNESCAPED_UNICODE);

            $prompt = <<<PROMPT
You are FillUp's friendly personal finance coach. Analyze this user's monthly spending data (all currency in IDR / Rp) and reply in {$langName}.
Return VALID JSON ONLY (no markdown, no explanation) with this exact schema:
{
  "summary": "1 concise sentence summarizing the month's health",
  "highlights": ["bullet 1", "bullet 2", "bullet 3"],
  "tip": "1 concrete, actionable tip for next week"
}

USER DATA:
{$jsonMetrics}
PROMPT;

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.groq.api_key'),
                'Content-Type' => 'application/json',
            ])->timeout(25)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => config('services.groq.text_model', 'llama-3.3-70b-versatile'),
                'messages' => [
                    ['role' => 'system', 'content' => 'Return valid JSON only. Never wrap in markdown code fences.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.3,
                'max_tokens' => 450,
            ]);

            if (!$response->successful()) {
                return null;
            }

            $content = (string) $response->json('choices.0.message.content', '');
            $content = trim((string) preg_replace('/```json\s*|\s*```/i', '', $content));

            if (preg_match('/\{.*\}/s', $content, $m)) {
                $content = $m[0];
            }

            $data = json_decode($content, true);
            if (!is_array($data) || empty($data['summary'])) {
                return null;
            }

            $highlights = is_array($data['highlights'] ?? null)
                ? array_values(array_slice(array_filter(array_map('strval', $data['highlights'])), 0, 4))
                : [];

            return [
                'source' => 'ai',
                'summary' => trim((string) $data['summary']),
                'highlights' => $highlights,
                'tip' => trim((string) ($data['tip'] ?? '')),
            ];
        } catch (\Exception $e) {
            Log::warning('AI monthly insight fallback triggered', ['error' => $e->getMessage()]);

            return null;
        }
    }

    protected function buildDeterministicInsight(array $metrics, string $locale): array
    {
        $spent = $metrics['total_spent'];
        $budget = $metrics['spendable_budget'];
        $delta = $metrics['mom_delta_percent'];
        $top = $metrics['categories'][0] ?? null;
        $overBudget = array_values(array_filter($metrics['categories'], fn ($c) => $c['over_budget']));

        $fmt = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');
        $usedPct = $budget > 0 ? round(($spent / $budget) * 100, 1) : 0;

        if ($locale === 'id') {
            $summary = $spent === 0
                ? 'Belum ada pengeluaran tercatat bulan ini—awal yang bersih untuk menjaga anggaran Anda.'
                : ($budget > 0 && $spent > $budget
                    ? "Pengeluaran bulan ini ({$fmt($spent)}) sudah melewati anggaran belanja ({$fmt($budget)}) sebesar {$usedPct}%."
                    : "Anda telah menggunakan {$usedPct}% dari anggaran bulan ini ({$fmt($spent)} dari {$fmt($budget)}).");

            $highlights = [];
            if ($top && $top['spent'] > 0) {
                $highlights[] = "Kategori terbesar: {$top['name']} ({$fmt($top['spent'])}).";
            }
            if ($delta !== null) {
                $dir = $delta > 0 ? 'naik' : 'turun';
                $highlights[] = "Total pengeluaran {$dir} " . abs($delta) . "% dibanding bulan lalu ({$fmt($metrics['prev_month_spent'])}).";
            }
            if (!empty($overBudget)) {
                $names = implode(', ', array_column($overBudget, 'name'));
                $highlights[] = "Kategori melebihi batas anggaran: {$names}.";
            } else {
                $highlights[] = 'Semua kategori masih berada dalam batas anggaran yang ditentukan.';
            }

            $tip = !empty($overBudget)
                ? "Pertimbangkan membatasi pengeluaran di kategori {$overBudget[0]['name']} selama sisa bulan ini."
                : 'Sisihkan sisa anggaran di akhir bulan langsung ke salah satu Target Tabungan Anda.';

            return [
                'source' => 'smart_summary',
                'summary' => $summary,
                'highlights' => $highlights,
                'tip' => $tip,
            ];
        }

        $summary = $spent === 0
            ? 'No expenses recorded yet this month—a clean slate to stay right on target.'
            : ($budget > 0 && $spent > $budget
                ? "This month's spending ({$fmt($spent)}) has exceeded your spendable budget ({$fmt($budget)}) at {$usedPct}%."
                : "You have used {$usedPct}% of your monthly spendable budget ({$fmt($spent)} of {$fmt($budget)}).");

        $highlights = [];
        if ($top && $top['spent'] > 0) {
            $highlights[] = "Top spending category: {$top['name']} ({$fmt($top['spent'])}).";
        }
        if ($delta !== null) {
            $dir = $delta > 0 ? 'up' : 'down';
            $highlights[] = "Spending is {$dir} " . abs($delta) . "% compared to last month ({$fmt($metrics['prev_month_spent'])}).";
        }
        if (!empty($overBudget)) {
            $names = implode(', ', array_column($overBudget, 'name'));
            $highlights[] = "Categories over budget: {$names}.";
        } else {
            $highlights[] = 'Every spending category is currently within its planned budget.';
        }

        $tip = !empty($overBudget)
            ? "Focus on trimming discretionary purchases in {$overBudget[0]['name']} for the rest of the month."
            : 'Consider transferring any leftover monthly budget straight into one of your Savings Goals.';

        return [
            'source' => 'smart_summary',
            'summary' => $summary,
            'highlights' => $highlights,
            'tip' => $tip,
        ];
    }
}
