<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReceiptParserService
{
    /**
     * Default categories used when no user-specific categories are supplied.
     */
    protected const DEFAULT_CATEGORIES = [
        ['slug' => 'transportation', 'name' => 'Transportation'],
        ['slug' => 'food',           'name' => 'Food & Dining'],
        ['slug' => 'home_utilities', 'name' => 'Home & Utilities'],
        ['slug' => 'entertainment',  'name' => 'Entertainment'],
    ];

    /**
     * Parse receipt image or PDF and extract expense information.
     * Supports dynamic user categories, active configurable vision/text models, PDF text extraction, and word-boundary fallback.
     *
     * @param  string  $filePath
     * @param  array<int, array{slug: string, name: string}>  $userCategories
     */
    public function parseReceipt(string $filePath, array $userCategories = []): array
    {
        $categories = $this->normalizeCategories($userCategories);

        try {
            // Handle PDFs explicitly via text extraction instead of sending raw PDFs to vision APIs or Tesseract
            if ($this->isPdfFile($filePath)) {
                return $this->parsePdfReceipt($filePath, $categories);
            }

            // Method 1: Groq Vision API (configurable active model)
            if (config('services.groq.api_key')) {
                $result = $this->parseWithGroq($filePath, $categories);
                if ($result['success']) {
                    return $result;
                }
            }

            // Method 2: Together AI Vision API (configurable active model)
            if (config('services.together.api_key')) {
                $result = $this->parseWithTogether($filePath, $categories);
                if ($result['success']) {
                    return $result;
                }
            }

            // Method 3: Tesseract OCR + LLM text analysis
            $result = $this->parseWithTesseractAndLLM($filePath, $categories);
            if ($result['success']) {
                return $result;
            }

            // Method 4: Pure Tesseract with word-boundary pattern matching
            return $this->parseWithTesseract($filePath, $categories);
        } catch (\Exception $e) {
            Log::error('Receipt parsing exception', [
                'error' => $e->getMessage(),
                'file' => $filePath,
            ]);

            return $this->getDefaultResponse();
        }
    }

    protected function normalizeCategories(array $userCategories): array
    {
        $clean = [];
        foreach ($userCategories as $cat) {
            if (!empty($cat['slug']) && !empty($cat['name'])) {
                $clean[] = [
                    'slug' => (string) $cat['slug'],
                    'name' => (string) $cat['name'],
                ];
            }
        }

        return !empty($clean) ? $clean : self::DEFAULT_CATEGORIES;
    }

    protected function isPdfFile(string $filePath): bool
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            return true;
        }

        if (is_file($filePath)) {
            $mime = @mime_content_type($filePath);
            if ($mime === 'application/pdf') {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract text from PDF via pdftotext (if installed) and analyze with LLM or pattern matching.
     */
    protected function parsePdfReceipt(string $pdfPath, array $categories): array
    {
        $text = $this->extractTextFromPdf($pdfPath);

        if ($text === '') {
            Log::warning('PDF receipt text extraction returned empty output', ['file' => $pdfPath]);

            return $this->getDefaultResponse();
        }

        return $this->analyzeTextWithLLM($text, $categories);
    }

    protected function extractTextFromPdf(string $pdfPath): string
    {
        $binary = trim((string) @shell_exec('command -v pdftotext 2>/dev/null'));
        if ($binary === '') {
            return '';
        }

        $command = sprintf('%s %s - 2>/dev/null', escapeshellcmd($binary), escapeshellarg($pdfPath));
        $output = (string) @shell_exec($command);

        return trim($output);
    }

    /**
     * Method 1: Groq Vision API (configurable via services.groq.vision_model)
     */
    protected function parseWithGroq(string $imagePath, array $categories): array
    {
        try {
            $imageData = base64_encode(file_get_contents($imagePath));
            $mimeType = @mime_content_type($imagePath) ?: 'image/jpeg';

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.groq.api_key'),
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => config('services.groq.vision_model', 'meta-llama/llama-4-scout-17b-16e-instruct'),
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $this->getPrompt($categories),
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mimeType};base64,{$imageData}",
                                ],
                            ],
                        ],
                    ],
                ],
                'temperature' => 0.1,
                'max_tokens' => 512,
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content', '');

                return $this->parseAIResponse((string) $content, $categories);
            }

            Log::error('Groq API error', ['status' => $response->status(), 'response' => $response->body()]);

            return ['success' => false];
        } catch (\Exception $e) {
            Log::error('Groq exception', ['error' => $e->getMessage()]);

            return ['success' => false];
        }
    }

    /**
     * Method 2: Together AI Vision API (configurable via services.together.vision_model)
     */
    protected function parseWithTogether(string $imagePath, array $categories): array
    {
        try {
            $imageData = base64_encode(file_get_contents($imagePath));
            $mimeType = @mime_content_type($imagePath) ?: 'image/jpeg';

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.together.api_key'),
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://api.together.xyz/v1/chat/completions', [
                'model' => config('services.together.vision_model', 'meta-llama/Llama-4-Scout-17B-16E-Instruct'),
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $this->getPrompt($categories),
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mimeType};base64,{$imageData}",
                                ],
                            ],
                        ],
                    ],
                ],
                'temperature' => 0.1,
                'max_tokens' => 512,
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content', '');

                return $this->parseAIResponse((string) $content, $categories);
            }

            Log::error('Together AI error', ['status' => $response->status(), 'response' => $response->body()]);

            return ['success' => false];
        } catch (\Exception $e) {
            Log::error('Together exception', ['error' => $e->getMessage()]);

            return ['success' => false];
        }
    }

    /**
     * Method 3: Tesseract OCR + LLM text analysis
     */
    protected function parseWithTesseractAndLLM(string $imagePath, array $categories): array
    {
        try {
            $text = $this->extractTextWithTesseract($imagePath);

            if ($text === '') {
                return ['success' => false];
            }

            return $this->analyzeTextWithLLM($text, $categories);
        } catch (\Exception $e) {
            Log::error('Tesseract + LLM exception', ['error' => $e->getMessage()]);

            return ['success' => false];
        }
    }

    protected function extractTextWithTesseract(string $imagePath): string
    {
        $binary = trim((string) @shell_exec('command -v tesseract 2>/dev/null'));
        if ($binary === '') {
            return '';
        }

        foreach ([6, 11, 3, 4] as $mode) {
            $command = sprintf(
                '%s %s stdout --psm %d 2>/dev/null',
                escapeshellcmd($binary),
                escapeshellarg($imagePath),
                $mode
            );

            $text = (string) @shell_exec($command);
            $cleanLines = array_filter(explode("\n", $text), fn ($line) => !str_contains(strtolower($line), 'estimating resolution'));
            $text = trim(implode("\n", $cleanLines));

            if (strlen($text) > 10) {
                return $text;
            }
        }

        return '';
    }

    /**
     * Analyze extracted text with configured Groq text LLM (with pattern matching fallback)
     */
    public function analyzeTextWithLLM(string $text, array $userCategories = []): array
    {
        $categories = $this->normalizeCategories($userCategories);

        try {
            if (config('services.groq.api_key')) {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . config('services.groq.api_key'),
                    'Content-Type' => 'application/json',
                ])->timeout(30)->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => config('services.groq.text_model', 'llama-3.3-70b-versatile'),
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an expert at analyzing receipt text and extracting structured data. Always respond with valid JSON only.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $this->getTextAnalysisPrompt($text, $categories),
                        ],
                    ],
                    'temperature' => 0.1,
                    'max_tokens' => 512,
                ]);

                if ($response->successful()) {
                    $content = (string) $response->json('choices.0.message.content', '');
                    $parsed = $this->parseAIResponse($content, $categories);
                    if ($parsed['success']) {
                        return $parsed;
                    }
                }
            }

            return $this->extractDataFromText($text, $categories);
        } catch (\Exception $e) {
            Log::error('LLM analysis exception', ['error' => $e->getMessage()]);

            return $this->extractDataFromText($text, $categories);
        }
    }

    protected function parseWithTesseract(string $imagePath, array $categories): array
    {
        try {
            $text = $this->extractTextWithTesseract($imagePath);
            if ($text === '') {
                return $this->getDefaultResponse();
            }

            return $this->extractDataFromText($text, $categories);
        } catch (\Exception $e) {
            Log::error('Tesseract parsing error', ['error' => $e->getMessage()]);

            return $this->getDefaultResponse();
        }
    }

    protected function formatCategoryPromptList(array $categories): string
    {
        return implode("\n", array_map(
            fn ($cat) => "- {$cat['slug']} ({$cat['name']})",
            $categories
        ));
    }

    protected function getPrompt(array $categories): string
    {
        $categoryList = $this->formatCategoryPromptList($categories);
        $exampleSlug = $categories[0]['slug'];

        return <<<PROMPT
You are a receipt extraction system for expense tracking.
Extract structured data from the RECEIPT IMAGE and return VALID JSON ONLY (no markdown, no explanation).

1. TITLE: Identify the merchant/store name near the top (prefer known brands like Indomaret, Alfamart, Gramedia, Miniso, Grab, Gojek, Pertamina, Starbucks, Kopi Kenangan). Format as "<Merchant Name> Purchase" or "Receipt Purchase" if unclear.
2. AMOUNT: Extract ONLY the FINAL PAID AMOUNT (priority: GRAND TOTAL > TOTAL BAYAR > TOTAL > BAYAR / AMOUNT PAID). Ignore item prices, tax alone, discounts, and change (kembali). Return an INTEGER only.
3. CATEGORY: Choose EXACTLY ONE slug from this list:
{$categoryList}
4. EXPENSE_DATE: Purchase date on the receipt in YYYY-MM-DD format, or null if not clearly visible.
5. DETAILS: Concise comma-separated summary of main purchased items (max 200 chars), or empty string if unreadable.

Return ONLY valid JSON:
{
  "title": "Merchant Name Purchase",
  "category": "{$exampleSlug}",
  "amount": 123456,
  "expense_date": "2026-12-30",
  "details": "2x Latte, 1x Croissant"
}
PROMPT;
    }

    protected function getTextAnalysisPrompt(string $text, array $categories): string
    {
        $categoryList = $this->formatCategoryPromptList($categories);
        $exampleSlug = $categories[0]['slug'];

        return <<<PROMPT
You are analyzing OCR-extracted RECEIPT TEXT. Return VALID JSON ONLY (no markdown, no explanation).

1. TITLE: Identify the merchant name in the first lines (ignore addresses, phone numbers, dates, receipt IDs). Format as "<Merchant Name> Purchase" or "Receipt Purchase" if unclear.
2. AMOUNT: Extract the FINAL PAID AMOUNT (priority: GRAND TOTAL > TOTAL BAYAR > TOTAL > BAYAR > AMOUNT). Ignore item prices, tax, discounts, and change (kembali). Return an INTEGER only.
3. CATEGORY: Choose EXACTLY ONE slug from this list:
{$categoryList}
4. EXPENSE_DATE: Purchase date on the receipt in YYYY-MM-DD format, or null if not present.
5. DETAILS: Concise comma-separated summary of main purchased items (max 200 chars), or empty string if none.

RECEIPT TEXT:
{$text}

Return ONLY valid JSON:
{
  "title": "Merchant Name Purchase",
  "category": "{$exampleSlug}",
  "amount": 123456,
  "expense_date": "2026-12-30",
  "details": "Item 1, Item 2"
}
PROMPT;
    }

    protected function parseAIResponse(string $content, array $categories): array
    {
        try {
            $content = preg_replace('/```json\s*|\s*```/i', '', $content);
            $content = trim((string) $content);

            if (preg_match('/\{[^}]+\}/s', $content, $matches)) {
                $content = $matches[0];
            }

            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
                return ['success' => false];
            }

            return [
                'success' => true,
                'title' => $this->sanitizeTitle($data['title'] ?? ''),
                'category' => $this->validateCategory((string) ($data['category'] ?? ''), $categories),
                'amount' => $this->sanitizeAmount($data['amount'] ?? 0),
                'expense_date' => $this->sanitizeDate($data['expense_date'] ?? null),
                'details' => $this->sanitizeDetails($data['details'] ?? ''),
            ];
        } catch (\Exception $e) {
            Log::error('AI response parsing exception', ['error' => $e->getMessage()]);

            return ['success' => false];
        }
    }

    /**
     * Extract data from plain text using pattern matching & word-boundary category detection.
     */
    public function extractDataFromText(string $text, array $userCategories = []): array
    {
        $categories = $this->normalizeCategories($userCategories);
        $textLower = mb_strtolower($text, 'UTF-8');

        $amount = $this->extractAmount($textLower);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn ($l) => $l !== ''));
        $title = $this->extractTitle($lines);
        $category = $this->detectCategory($textLower, $categories);
        $expenseDate = $this->extractDate($text);
        $details = $this->extractDetails($lines, $title);

        return [
            'success' => true,
            'title' => $title,
            'category' => $category,
            'amount' => $amount,
            'expense_date' => $expenseDate,
            'details' => $details,
        ];
    }

    protected function extractDate(string $text): ?string
    {
        // Match YYYY-MM-DD or YYYY/MM/DD
        if (preg_match('/\b(20\d{2})[\-\/](0[1-9]|1[0-2])[\-\/](0[1-9]|[12]\d|3[01])\b/', $text, $m)) {
            return $this->sanitizeDate("{$m[1]}-{$m[2]}-{$m[3]}");
        }

        // Match DD/MM/YYYY or DD-MM-YYYY (common in Indonesia)
        if (preg_match('/\b(0[1-9]|[12]\d|3[01])[\-\/](0[1-9]|1[0-2])[\-\/](20\d{2})\b/', $text, $m)) {
            return $this->sanitizeDate("{$m[3]}-{$m[2]}-{$m[1]}");
        }

        return null;
    }

    protected function extractDetails(array $lines, string $title): string
    {
        $items = [];
        $titleLower = mb_strtolower($title, 'UTF-8');

        foreach ($lines as $line) {
            $lower = mb_strtolower($line, 'UTF-8');
            if ($lower === $titleLower) {
                continue;
            }
            if (preg_match('/\b(grand\s*total|total\s*bayar|total|subtotal|bayar|kembali|change|cash|tunai|tax|ppn|jl\.?|jalan|telp|phone)\b/u', $lower)) {
                continue;
            }
            if (preg_match('/^\d{2,4}[\-\/]\d{2}[\-\/]\d{2,4}/', $line)) {
                continue;
            }
            if (mb_strlen($line, 'UTF-8') >= 3) {
                $items[] = $line;
            }
            if (count($items) >= 4) {
                break;
            }
        }

        return $this->sanitizeDetails(implode(', ', $items));
    }

    protected function sanitizeDate(mixed $date): ?string
    {
        if (!is_string($date) || trim($date) === '') {
            return null;
        }

        $date = trim($date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y) ? $date : null;
    }

    protected function sanitizeDetails(mixed $details): string
    {
        $clean = trim(strip_tags((string) $details));
        $clean = (string) preg_replace('/\s+/', ' ', $clean);

        return mb_substr($clean, 0, 250, 'UTF-8');
    }

    protected function extractAmount(string $text): int
    {
        $lines = explode("\n", mb_strtolower($text, 'UTF-8'));
        $candidates = [];

        foreach ($lines as $line) {
            if (preg_match('/\b(grand\s*total|total\s*bayar|total|bayar|amount\s*paid)\b/u', $line)) {
                if (preg_match('/([0-9][0-9.,]*)/', $line, $m)) {
                    $value = intval(preg_replace('/[^0-9]/', '', $m[1]));
                    if ($value > 0) {
                        $candidates[] = $value;
                    }
                }
            }
        }

        return !empty($candidates) ? max($candidates) : 0;
    }

    protected function extractTitle(array $lines): string
    {
        foreach ($lines as $line) {
            $line = trim($line);

            if (strlen($line) < 3) {
                continue;
            }
            if (preg_match('/^[0-9\-\/\:\.\,\s]+$/', $line)) {
                continue;
            }
            if (preg_match('/\b(jl\.?|jalan|street|no\.|telp|phone)\b/iu', $line)) {
                continue;
            }
            if (preg_match('/\d{2}[\/\-]\d{2}[\/\-]\d{2,4}/', $line)) {
                continue;
            }

            return ucwords(strtolower(substr($line, 0, 100)));
        }

        return 'Receipt Purchase';
    }

    /**
     * Detect category using word-boundary regex (\b) to avoid substring false positives
     * (e.g., "chair" matching "air", or "total" matching "tol"), plus dynamic matching for custom category names.
     */
    public function detectCategory(string $text, array $userCategories = []): string
    {
        $categories = $this->normalizeCategories($userCategories);
        $validSlugs = array_column($categories, 'slug');
        $text = mb_strtolower($text, 'UTF-8');

        $keywordMap = [
            'transportation' => [
                'taxi', 'grab', 'gojek', 'uber', 'fuel', 'bensin', 'pertamina', 'shell',
                'parking', 'parkir', 'toll', 'tol', 'bus', 'kereta', 'train', 'motor', 'ojek', 'pesawat',
                'angkot', 'transjakarta', 'commuter', 'mrt', 'lrt', 'spbu', 'gas station',
                'stasiun', 'terminal', 'pelabuhan', 'damri', 'airport', 'bandara',
                'car rental', 'sewa mobil', 'carwash', 'cuci mobil', 'bengkel', 'ganti oli', 'ojol',
            ],
            'food' => [
                'restaurant', 'resto', 'cafe', 'kopi', 'coffee', 'makan', 'food',
                'indomaret', 'alfamart', 'supermarket', 'hypermart', 'grocery',
                'bakery', 'cake', 'roti', 'chocolate', 'coklat', 'snack',
                'gofood', 'grabfood', 'pizza', 'kfc', 'mcdonald', 'hampers', 'parcel',
                'warung', 'warteg', 'rumah makan', 'kedai', 'bistro', 'catering',
                'minuman', 'tea', 'teh', 'boba', 'juice', 'jus', 'martabak', 'burger',
                'steak', 'sushi', 'ramen', 'pasta', 'bakmi', 'sate', 'seafood', 'ayam',
                'gelato', 'donut', 'alfamidi', 'circle k', 'super indo', 'pasar',
                'shopeefood', 'starbucks', 'kopi kenangan', 'fore', 'janji jiwa', 'chatime',
            ],
            'home_utilities' => [
                'pln', 'listrik', 'electricity', 'pdam', 'air bersih', 'water bill',
                'wifi', 'internet', 'indihome', 'telkom', 'lpg', 'pulsa', 'token listrik',
                'household', 'detergent', 'sabun', 'briket', 'kerosin', 'kayu bakar', 'biosolar',
                'first media', 'biznet', 'myrepublic', 'xl home', 'tv kabel', 'iuran',
                'laundry', 'dry clean', 'setrika', 'service ac', 'water heater', 'pbb',
            ],
            'entertainment' => [
                'cinema', 'movie', 'film', 'bioskop', 'xxi', 'cgv', 'game', 'playstation', 'steam',
                'spotify', 'netflix', 'gym', 'fitness', 'gift', 'hadiah', 'kado', 'souvenir',
                'flower', 'bunga', 'toy', 'toys', 'boneka', 'book', 'buku', 'stationery', 'alat tulis',
                'miniso', 'mr diy', 'gramedia', 'ikea', 'kkv', 'disney+', 'prime video',
                'concert', 'konser', 'festival', 'museum', 'karaoke', 'bowling', 'billiard',
                'timezone', 'dufan', 'waterbom', 'zoo', 'aquarium', 'photobooth', 'komik', 'lego',
            ],
        ];

        $scores = array_fill_keys($validSlugs, 0);

        // Score built-in keyword sets when present in the user's categories
        foreach ($keywordMap as $slug => $keywords) {
            if (!array_key_exists($slug, $scores)) {
                continue;
            }
            foreach ($keywords as $word) {
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu', $text)) {
                    $scores[$slug] += 2;
                }
            }
        }

        // Also match user's custom category names/slugs directly against receipt text
        foreach ($categories as $cat) {
            $slug = $cat['slug'];
            $terms = array_unique(array_filter(preg_split('/[\s_&\/\-]+/', mb_strtolower($cat['name'], 'UTF-8'))));
            foreach ($terms as $term) {
                if (mb_strlen($term, 'UTF-8') < 3) {
                    continue;
                }
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . '(?![\p{L}\p{N}])/iu', $text)) {
                    $scores[$slug] += 3;
                }
            }
        }

        // Gift override logic when entertainment exists
        if (
            array_key_exists('entertainment', $scores)
            && preg_match('/\b(gift|hadiah|kado|souvenir|bunga|boneka|toy|toys)\b/iu', $text)
            && !preg_match('/\b(food|cake|coklat|snack|hampers)\b/iu', $text)
        ) {
            $scores['entertainment'] += 5;
        }

        arsort($scores);
        $top = array_key_first($scores);

        if ($top !== null && $scores[$top] > 0) {
            return $top;
        }

        return in_array('food', $validSlugs, true) ? 'food' : ($validSlugs[0] ?? 'food');
    }

    protected function sanitizeTitle(string $title): string
    {
        $title = trim(strip_tags($title));
        $title = substr($title, 0, 255);

        return $title !== '' ? $title : 'Expense from Receipt';
    }

    protected function validateCategory(string $category, array $categories): string
    {
        $validSlugs = array_column($categories, 'slug');
        $normalized = strtolower(trim($category));

        if (in_array($normalized, $validSlugs, true)) {
            return $normalized;
        }

        // Try matching by name if AI returned display name instead of slug
        foreach ($categories as $cat) {
            if (strtolower($cat['name']) === $normalized) {
                return $cat['slug'];
            }
        }

        return in_array('food', $validSlugs, true) ? 'food' : ($validSlugs[0] ?? 'food');
    }

    protected function sanitizeAmount(mixed $amount): int
    {
        $clean = preg_replace('/[^0-9.]/', '', (string) $amount);

        return max(0, intval(floatval($clean)));
    }

    protected function getDefaultResponse(): array
    {
        return [
            'success' => false,
            'title' => '',
            'category' => '',
            'amount' => 0,
            'error' => 'Could not parse receipt. Please fill in the details manually.',
        ];
    }
}