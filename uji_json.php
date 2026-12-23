
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Ambil konfigurasi dari Laravel dan .env
$model = config('services.ollama.bank_model');
$baseUrl = rtrim(config('services.ollama.base_url'), '/');

$promptFile = base_path(config('services.ollama.system_prompt_file'));
$documentFile = base_path(config('services.ollama.document_file'));
$schemaFile = base_path(config('services.ollama.schema_file'));

// Pastikan konfigurasi dan file tersedia
if (!$model || !$baseUrl) {
    die("Konfigurasi Ollama belum lengkap.\n");
}

foreach ([$promptFile, $documentFile, $schemaFile] as $file) {
    if (!is_file($file)) {
        die("File tidak ditemukan: " . $file . "\n");
    }
}

// Baca system prompt, dokumen, dan schema
$systemPrompt = file_get_contents($promptFile);
$document = file_get_contents($documentFile);
$schema = json_decode(file_get_contents($schemaFile), true);

if (!is_array($schema)) {
    die("JSON Schema tidak valid.\n");
}

$systemPrompt .= "\n\nDOKUMEN REFERENSI:\n" . $document;

// Dua pertanyaan pengujian
$questions = [
    'Berapa limit transfer harian nasabah?',
    'Berapa biaya administrasi bulanan rekening?'
];

foreach ($questions as $question) {

    $payload = [
        'model' => $model,
        'stream' => false,
        'format' => $schema,
        'options' => [
            'temperature' => 0.0
        ],
        'messages' => [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ],
            [
                'role' => 'user',
                'content' => $question
            ]
        ]
    ];

    $ch = curl_init($baseUrl . '/api/chat');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => config('services.ollama.timeout', 120)
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        echo "\nERROR: " . curl_error($ch) . PHP_EOL;
        curl_close($ch);
        continue;
    }

    curl_close($ch);

    if ($httpCode !== 200) {
        echo "\nHTTP ERROR: " . $httpCode . PHP_EOL;
        echo $response . PHP_EOL;
        continue;
    }

    $result = json_decode($response, true);
    $answer = $result['message']['content'] ?? '';

    echo "\n========================================\n";
    echo "MODEL: " . $model . "\n";
    echo "PERTANYAAN: " . $question . "\n";
    echo "HASIL JSON:\n";

    $decoded = json_decode($answer, true);

    if (is_array($decoded)) {
        echo json_encode(
            $decoded,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ) . PHP_EOL;
    } else {
        echo "Respons bukan JSON valid:\n";
        echo $answer . PHP_EOL;
    }
}
