<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;

class PersonaHr422Test extends TestCase
{
    use RefreshDatabase;

    public function testHrPersonasRejectInvalidTemperatureAndTopP(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $personas = [
            [
                'name' => 'Asisten Rekrutmen',
                'description' => 'Membantu proses seleksi dan rekrutmen karyawan.',
                'system_prompt' => 'Kamu adalah asisten HR yang membantu seleksi kandidat, analisis CV, dan wawancara.',
                'default_model' => 'llama3.2:3b',
                'temperature' => 2.5,
                'top_p' => 1.2,
                'num_ctx' => 4096,
                'max_tokens' => 1000,
            ],
            [
                'name' => 'Asisten Payroll',
                'description' => 'Membantu pengelolaan dan perhitungan gaji karyawan.',
                'system_prompt' => 'Kamu adalah asisten HR yang membantu perhitungan gaji, tunjangan, dan potongan karyawan.',
                'default_model' => 'qwen2.5-coder:7b',
                'temperature' => 2.5,
                'top_p' => 1.2,
                'num_ctx' => 8192,
                'max_tokens' => 1500,
            ],
        ];

        $evidence = [];

        foreach ($personas as $persona) {
            $response = $this->postJson(
                route('personas.store'),
                $persona
            );

            $response->assertStatus(
                Response::HTTP_UNPROCESSABLE_ENTITY
            );

            $response->assertJsonValidationErrors([
                'temperature',
                'top_p',
            ]);

            $evidence[] = [
                'persona' => $persona['name'],
                'http_status' => $response->status(),
                'request' => [
                    'temperature' => $persona['temperature'],
                    'top_p' => $persona['top_p'],
                ],
                'response' => $response->json(),
            ];
        }

        file_put_contents(
            base_path('bukti_422_hr.json'),
            json_encode(
                $evidence,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            )
        );

        $this->assertDatabaseCount('ai_personas', 0);
    }
}
