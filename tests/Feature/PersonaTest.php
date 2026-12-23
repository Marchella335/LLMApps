<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;

class PersonaTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    private function personaData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asisten Akademik',
            'description' => 'Persona untuk membantu kegiatan akademik.',
            'system_prompt' => 'Kamu adalah asisten akademik yang membantu mahasiswa.',
            'temperature' => 0.7,
            'top_p' => 0.9,
            'num_ctx' => 4096,
            'max_tokens' => 2048,
            'default_model' => 'llama3.2:3b',
            'is_default' => false,
        ], $overrides);
    }

    public function testUserCanCreatePersona(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $response = $this->post(
            route('personas.store'),
            $this->personaData()
        );

        $response->assertRedirect(route('personas.index'));

        $this->assertDatabaseHas('ai_personas', [
            'user_id' => $user->id,
            'name' => 'Asisten Akademik',
            'default_model' => 'llama3.2:3b',
        ]);
    }

    public function testUserCanUpdateOwnPersona(): void
    {
        $user = $this->createVerifiedUser();

        $persona = $user->aiPersonas()->create(
            $this->personaData()
        );

        $this->actingAs($user);

        $response = $this->put(
            route('personas.update', $persona),
            $this->personaData([
                'name' => 'Asisten Coding',
                'temperature' => 0.5,
            ])
        );

        $response->assertRedirect(route('personas.index'));

        $this->assertDatabaseHas('ai_personas', [
            'id' => $persona->id,
            'name' => 'Asisten Coding',
            'temperature' => 0.5,
        ]);
    }

    public function testUserCanDeleteOwnPersona(): void
    {
        $user = $this->createVerifiedUser();

        $persona = $user->aiPersonas()->create(
            $this->personaData()
        );

        $this->actingAs($user);

        $response = $this->delete(
            route('personas.destroy', $persona)
        );

        $response->assertRedirect(route('personas.index'));

        $this->assertDatabaseMissing('ai_personas', [
            'id' => $persona->id,
        ]);
    }

    public function testUserCannotUpdateAnotherUsersPersona(): void
    {
        $owner = $this->createVerifiedUser();

        $persona = $owner->aiPersonas()->create(
            $this->personaData()
        );

        $anotherUser = $this->createVerifiedUser();

        $this->actingAs($anotherUser);

        $response = $this->put(
            route('personas.update', $persona),
            $this->personaData([
                'name' => 'Persona Diubah',
            ])
        );

        $response->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('ai_personas', [
            'id' => $persona->id,
            'name' => 'Asisten Akademik',
            'user_id' => $owner->id,
        ]);
    }

    public function testUserCannotDeleteAnotherUsersPersona(): void
    {
        $owner = $this->createVerifiedUser();

        $persona = $owner->aiPersonas()->create(
            $this->personaData()
        );

        $anotherUser = $this->createVerifiedUser();

        $this->actingAs($anotherUser);

        $response = $this->delete(
            route('personas.destroy', $persona)
        );

        $response->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('ai_personas', [
            'id' => $persona->id,
            'user_id' => $owner->id,
        ]);
    }

    public function testUserCanOnlyHaveOneDefaultPersona(): void
    {
        $user = $this->createVerifiedUser();

        $firstPersona = $user->aiPersonas()->create(
            $this->personaData([
                'name' => 'Persona Pertama',
                'is_default' => true,
            ])
        );

        $this->actingAs($user);

        $response = $this->post(
            route('personas.store'),
            $this->personaData([
                'name' => 'Persona Kedua',
                'is_default' => true,
            ])
        );

        $response->assertRedirect(route('personas.index'));

        $this->assertDatabaseHas('ai_personas', [
            'id' => $firstPersona->id,
            'is_default' => false,
        ]);

        $this->assertDatabaseHas('ai_personas', [
            'name' => 'Persona Kedua',
            'user_id' => $user->id,
            'is_default' => true,
        ]);

        $this->assertSame(
            1,
            $user->aiPersonas()->where('is_default', true)->count()
        );
    }

    public function testTemperatureAboveMaximumIsRejected(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $response = $this->postJson(
            route('personas.store'),
            $this->personaData([
                'temperature' => 2.5,
            ])
        );

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('temperature');

        file_put_contents(
            base_path('bukti_422.json'),
            json_encode(
                $response->json(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            )
        );

        $this->assertDatabaseCount('ai_personas', 0);
    }

    public function testTopPAboveMaximumIsRejected(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $response = $this->postJson(
            route('personas.store'),
            $this->personaData([
                'top_p' => 1.2,
            ])
        );

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('top_p');

        $this->assertDatabaseCount('ai_personas', 0);
    }

    public function testNumCtxBelowMinimumIsRejected(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $response = $this->postJson(
            route('personas.store'),
            $this->personaData([
                'num_ctx' => 256,
            ])
        );

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
        $response->assertJsonValidationErrors('num_ctx');
    }
}
