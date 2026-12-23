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
        $baseUrl = config('services.ollama.base_url');
        $timeout = (int) config('services.ollama.timeout', 120);

        if (!$baseUrl) {
            throw new RuntimeException(
                'OLLAMA_BASE_URL belum dikonfigurasi di file .env.'
            );
        }

        $this->client = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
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
            $filteredOptions = array_filter(
                $options,
                fn ($value) => $value !== null
            );

            $payload = [
                'model' => $model,
                'messages' => $messages,
                'stream' => false,
            ];

            if (!empty($filteredOptions)) {
                $payload['options'] = $filteredOptions;
            }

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