<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ChatSession;
use App\Services\OllamaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Mockery;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private array $models = [
        'qwen2.5-coder:3b',
        'qwen2.5-coder:7b',
        'llama3.2:3b',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Mock Ollama agar pengujian tidak membutuhkan server Ollama.
        $ollama = Mockery::mock(OllamaService::class);

        $ollama->shouldReceive('listModels')
            ->andReturn($this->models);

        $ollama->shouldReceive('chat')
            ->andReturn('Halo! Saya adalah AI Assistant.');

        $this->app->instance(OllamaService::class, $ollama);
    }

    private function createVerifiedUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    public function testUserCanCreateSession(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $response = $this->get('/chat');

        $response->assertStatus(Response::HTTP_OK);

        $response = $this->post('/chat/sessions', [
            'model' => $this->models[0],
        ]);

        $response->assertRedirect(route('chat.index'));

        $this->assertDatabaseHas('chat_sessions', [
            'user_id' => $user->id,
            'model' => $this->models[0],
            'title' => 'New Chat',
        ]);

        $this->assertDatabaseCount('chat_sessions', 1);
    }

    public function testUserCanSendMessage(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $session = $user->chatSessions()->create([
            'model' => $this->models[0],
            'title' => 'New Chat',
        ]);

        $message = 'Halo, perkenalkan dirimu.';

        $response = $this->postJson(
            route('chat.messages.store', $session),
            [
                'message' => $message,
            ]
        );

        $response->assertStatus(Response::HTTP_OK);

        $response->assertJson([
            'user_message' => $message,
            'assistant_message' => 'Halo! Saya adalah AI Assistant.',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => $message,
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Halo! Saya adalah AI Assistant.',
        ]);
    }

    public function testUserCannotSendMessageToAnotherUserSession(): void
    {
        $owner = $this->createVerifiedUser();

        $session = $owner->chatSessions()->create([
            'model' => $this->models[0],
            'title' => 'New Chat',
        ]);

        $anotherUser = $this->createVerifiedUser();

        $this->actingAs($anotherUser);

        $response = $this->postJson(
            route('chat.messages.store', $session),
            [
                'message' => 'Halo AI',
            ]
        );

        $response->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function testUserCannotDeleteAnotherUserSession(): void
    {
        $owner = $this->createVerifiedUser();

        $session = $owner->chatSessions()->create([
            'model' => $this->models[0],
            'title' => 'New Chat',
        ]);

        $anotherUser = $this->createVerifiedUser();

        $this->actingAs($anotherUser);

        $response = $this->deleteJson(
            route('chat.sessions.destroy', $session)
        );

        $response->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('chat_sessions', [
            'id' => $session->id,
            'user_id' => $owner->id,
        ]);
    }

    public function testUserCannotSendEmptyMessage(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $session = $user->chatSessions()->create([
            'model' => $this->models[0],
            'title' => 'New Chat',
        ]);

        $response = $this->postJson(
            route('chat.messages.store', $session),
            [
                'message' => '',
            ]
        );

        $response->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function testUserCanSeeModelsFromOllamaApi(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        $response = $this->get('/chat');

        $response->assertStatus(Response::HTTP_OK);

        $response->assertSee('qwen2.5-coder:3b');
        $response->assertSee('qwen2.5-coder:7b');
        $response->assertSee('llama3.2:3b');
    }
}
