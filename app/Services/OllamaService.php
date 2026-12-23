<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use RuntimeException;

class OllamaService
{
    private Client $client;

    public function __construct()
    {
        $baseUrl = rtrim(
            config('services.ollama.base_url', 'http://127.0.0.1:11434'),
            '/'
        );

        $timeout = (int) config('services.ollama.timeout', 120);

        $this->client = new Client([
            'base_uri' => $baseUrl . '/',
            'connect_timeout' => 10,
            'timeout' => $timeout,
        ]);
    }

    public function listModels(): array
    {
        try {
            $response = $this->client->get('api/tags');

            $data = json_decode(
                $response->getBody()->getContents(),
                true
            );

            return array_map(
                fn ($model) => $model['name'],
                $data['models'] ?? []
            );
        } catch (GuzzleException $e) {
            throw new RuntimeException(
                'Gagal mengambil daftar model Ollama: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    public function chat(
        string $model,
        array $messages,
        array $options = [],
        string|array|null $format = null
    ): string {
        try {
            // Menghapus parameter yang bernilai null.
            $filteredOptions = array_filter(
                $options,
                fn ($value) => $value !== null
            );

            $payload = [
                'model' => $model,
                'messages' => $messages,
                'stream' => false,
            ];

            // Mengirim options hanya jika tersedia.
            if (!empty($filteredOptions)) {
                $payload['options'] = $filteredOptions;
            }

            // Mengirim format JSON atau JSON Schema.
            if ($format !== null) {
                $payload['format'] = $format;
            }

            $response = $this->client->post('api/chat', [
                'json' => $payload,
            ]);

            $data = json_decode(
                $response->getBody()->getContents(),
                true
            );

            $content = $data['message']['content'] ?? null;

            if (!is_string($content) || trim($content) === '') {
                throw new RuntimeException(
                    'Ollama tidak mengembalikan jawaban yang valid.'
                );
            }

            return $content;

        } catch (GuzzleException $e) {
            throw new RuntimeException(
                'Ollama gagal memberikan respons: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
}
