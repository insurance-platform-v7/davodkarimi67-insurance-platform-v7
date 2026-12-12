<?php
$files = [
    'routes/api.php' => [
        'QuoteController::class',
        "'store'",
        "Route::post('/quotes'",
        "Route::get('/health/ready'",
    ],
    'routes/web.php' => [
        "'status' => 'ready'",
        "'status' => 'unavailable'",
        "Route::get('/metrics'",
    ],
    'app/Http/Controllers/MetricsController.php' => [
        '# Metrics temporarily unavailable',
        "'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8'",
        'return response(',
    ],
];

foreach ($files as $file => $needles) {
    echo "\n--- {$file} ---\n";

    if (!is_file($file)) {
        echo "FILE MISSING\n";
        continue;
    }

    $lines = file($file);
    foreach ($lines as $index => $line) {
        foreach ($needles as $needle) {
            if (str_contains($line, $needle)) {
                printf("%03d: %s", $index + 1, $line);
                break;
            }
        }
    }

    echo "SHA256: " . hash_file('sha256', $file) . "\n";
}
