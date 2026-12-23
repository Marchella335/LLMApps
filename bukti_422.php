<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AiPersona;

$personas = AiPersona::whereIn('name', [
    'Asisten Rekrutmen',
    'Asisten Payroll',
])->get();

$rules = [
    'temperature' => 'required|numeric|between:0,2',
    'top_p' => 'required|numeric|between:0,1',
];

$result = [];

foreach ($personas as $persona) {

    $tests = [
        'Konfigurasi Berhasil' => [
            'temperature' => $persona->temperature,
            'top_p' => $persona->top_p,
        ],

        'Gagal Temperature' => [
            'temperature' => 2.5,
            'top_p' => $persona->top_p,
        ],

        'Gagal Top P' => [
            'temperature' => $persona->temperature,
            'top_p' => 1.2,
        ],
    ];

    foreach ($tests as $testName => $data) {

        $validator = validator($data, $rules);

        $result[$persona->name][$testName] = [
            'input' => $data,
            'status' => $validator->fails() ? 422 : 200,
            'message' => $validator->errors()->toArray(),
        ];
    }
}

file_put_contents(
    __DIR__ . '/bukti_422.json',
    json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo "Pengujian Persona selesai.\n";
echo "File bukti_422.json berhasil dibuat.\n";
