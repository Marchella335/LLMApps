<?php

$model = 'qwen2.5-coder:7b';

$document = file_get_contents('dokumen_kebijakan_bank.txt');

$systemPrompt = file_get_contents('system_prompt_bank.txt');

$systemPrompt .= "\n\nDOKUMEN REFERENSI:\n" . $document;

$systemPrompt .= "\n\nATURAN TAMBAHAN:
Jawab hanya menggunakan informasi dalam dokumen.
Keluarkan hanya JSON valid tanpa Markdown.
Gunakan struktur:
{
  \"jawaban\": \"string\",
  \"sumber_ditemukan\": true,
  \"tingkat_keyakinan\": \"tinggi\"
}
Jika informasi tidak ditemukan, gunakan frasa:
Informasi tidak ditemukan dalam dokumen.";

$questions = [
    'Berapa limit transfer harian nasabah?',
    'Berapa biaya administrasi bulanan rekening?'
];

foreach ($questions as $question) {
    $payload = [
        'model' => $model,
        'stream' => false,
        'format' => json_decode(
            file_get_contents('response_schema.json'),
            true
        ),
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

    $ch = curl_init('http://127.0.0.1:11434/api/chat');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 300
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        echo "ERROR: " . curl_error($ch) . PHP_EOL;
        curl_close($ch);
        continue;
    }

    curl_close($ch);

    $result = json_decode($response, true);
    $answer = $result['message']['content'] ?? null;

    echo "\n========================================\n";
    echo "PERTANYAAN: " . $question . "\n";
    echo "HASIL JSON:\n";

    $decoded = json_decode($answer ?? '', true);

    if (is_array($decoded)) {
        echo json_encode(
            $decoded,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ) . PHP_EOL;
    } else {
        echo $answer ?? $response;
        echo PHP_EOL;
    }
}
