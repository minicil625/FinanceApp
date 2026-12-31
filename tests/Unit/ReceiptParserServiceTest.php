<?php

use App\Services\ReceiptParserService;
use Illuminate\Support\Facades\Http;

test('parseReceipt calls configured Groq vision model and maps response to custom user categories', function () {
    config()->set('services.groq.api_key', 'test-groq-key');
    config()->set('services.groq.vision_model', 'meta-llama/llama-4-scout-17b-16e-instruct');

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => '{"title": "Kimia Farma Purchase", "category": "health_care", "amount": 125000}',
                ],
            ]],
        ], 200),
    ]);

    $tmpImage = tempnam(sys_get_temp_dir(), 'receipt_') . '.jpg';
    file_put_contents($tmpImage, 'fake-jpeg-bytes');

    try {
        $service = new ReceiptParserService();
        $result = $service->parseReceipt($tmpImage, [
            ['slug' => 'food', 'name' => 'Food & Dining'],
            ['slug' => 'health_care', 'name' => 'Health Care'],
        ]);

        expect($result['success'])->toBeTrue();
        expect($result['title'])->toBe('Kimia Farma Purchase');
        expect($result['category'])->toBe('health_care');
        expect($result['amount'])->toBe(125000);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
                && $request['model'] === 'meta-llama/llama-4-scout-17b-16e-instruct';
        });
    } finally {
        @unlink($tmpImage);
    }
});

test('word-boundary regex avoids false substring matches like chair matching air or total matching tol', function () {
    $service = new ReceiptParserService();

    // "chair" contains "air" and "total" contains "tol" — neither should falsely trigger home_utilities or transportation
    $extracted = $service->extractDataFromText("Wooden Chair\nTotal Rp 50.000");

    expect($extracted['success'])->toBeTrue();
    expect($extracted['amount'])->toBe(50000);
    expect($extracted['category'])->toBe('food'); // falls back cleanly instead of false positive

    // Actual whole-word matches still work accurately
    expect($service->detectCategory('Pembayaran Tol Jagorawi Rp 25000'))->toBe('transportation');
    expect($service->detectCategory('Tagihan PDAM Air Bersih Rp 120000'))->toBe('home_utilities');
    expect($service->detectCategory('Tiket Bioskop XXI Rp 55000'))->toBe('entertainment');
});

test('detectCategory matches custom user category names dynamically', function () {
    $service = new ReceiptParserService();

    $categories = [
        ['slug' => 'food', 'name' => 'Food & Dining'],
        ['slug' => 'dental_clinic', 'name' => 'Dental Clinic'],
    ];

    $matched = $service->detectCategory('Smile Dental Checkup Total 350000', $categories);

    expect($matched)->toBe('dental_clinic');
});

test('PDF receipts are routed through PDF text extraction and never sent raw to Vision API', function () {
    config()->set('services.groq.api_key', 'test-groq-key');

    Http::fake();

    $tmpPdf = tempnam(sys_get_temp_dir(), 'receipt_') . '.pdf';
    file_put_contents($tmpPdf, '%PDF-1.4 invalid minimal pdf');

    try {
        $service = new ReceiptParserService();
        $result = $service->parseReceipt($tmpPdf);

        // No vision API call should be made for raw PDF files
        Http::assertNothingSent();
        expect($result['success'])->toBeFalse();
    } finally {
        @unlink($tmpPdf);
    }
});

test('analyzeTextWithLLM uses configured Groq text model for extracted PDF/OCR text', function () {
    config()->set('services.groq.api_key', 'test-groq-key');
    config()->set('services.groq.text_model', 'llama-3.3-70b-versatile');

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => '{"title": "PLN Electricity Bill", "category": "home_utilities", "amount": 450000}',
                ],
            ]],
        ], 200),
    ]);

    $service = new ReceiptParserService();
    $result = $service->analyzeTextWithLLM("PLN POSTPAID\nTOTAL BAYAR Rp 450.000");

    expect($result['success'])->toBeTrue();
    expect($result['title'])->toBe('PLN Electricity Bill');
    expect($result['category'])->toBe('home_utilities');
    expect($result['amount'])->toBe(450000);

    Http::assertSent(function ($request) {
        return $request['model'] === 'llama-3.3-70b-versatile';
    });
});
