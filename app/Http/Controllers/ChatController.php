<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class ChatController extends Controller
{
    protected OllamaService $ollamaService;

    public function __construct(OllamaService $ollamaService)
    {
        $this->ollamaService = $ollamaService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $models = [];

        try {
            $models = $this->ollamaService->listModels();
        } catch (Throwable $e) {
            // Halaman tetap bisa dibuka ketika Ollama tidak aktif.
        }

        $chatSessions = ChatSession::where('user_id', $user->id)
            ->with('chatMessages')
            ->latest()
            ->get();

        $activeSession = null;

        if ($request->filled('session')) {
            $activeSession = ChatSession::where('user_id', $user->id)
                ->with('chatMessages')
                ->find($request->session);
        }

        if (!$activeSession) {
            $activeSession = $chatSessions->first();
        }

        return view('chat.index', compact(
            'chatSessions',
            'activeSession',
            'models'
        ));
    }

    public function storeSessions(Request $request)
    {
        $user = Auth::user();

        $models = [];

        try {
            $models = $this->ollamaService->listModels();
        } catch (Throwable $e) {
            // Sesi tetap dapat dibuat walaupun Ollama tidak aktif.
        }

        $model = $request->input('model')
            ?? config('services.ollama.default_model');

        if (!$model || !in_array($model, $models, true)) {
            $model = $models[0] ?? null;
        }

        $chatSession = ChatSession::create([
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => $model,
        ]);

        return redirect()->route('chat.index');
    }

    public function storeMessages(Request $request, ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        @set_time_limit(180);

        $validated = $request->validate([
            'message' => 'required|string|max:10000',
            'model' => 'nullable|string|max:100',
        ]);

        $model = $validated['model'] ?? $chatSession->model;

        if (!$model) {
            return response()->json([
                'error' => 'Model AI belum dipilih.',
            ], 422);
        }

        $userContent = $validated['message'];

        try {
            // Ambil riwayat percakapan.
            $history = [];

            $previousMessages = $chatSession->chatMessages()
                ->orderBy('id')
                ->get();

            foreach ($previousMessages as $message) {
                $history[] = [
                    'role' => $message->role,
                    'content' => $message->content,
                ];
            }

            // Tambahkan pesan baru.
            $history[] = [
                'role' => 'user',
                'content' => $userContent,
            ];

            // Kirim pesan ke Ollama.
            $assistantContent = $this->ollamaService->chat(
                $model,
                $history
            );

            // Simpan pesan pengguna.
            $chatSession->chatMessages()->create([
                'role' => 'user',
                'content' => $userContent,
            ]);

            // Simpan jawaban AI.
            $chatSession->chatMessages()->create([
                'role' => 'assistant',
                'content' => $assistantContent,
            ]);

            // Perbarui model sesi.
            $chatSession->update([
                'model' => $model,
            ]);

            // Buat judul berdasarkan pesan pertama.
            if (
                $chatSession->title === 'New Chat' &&
                $previousMessages->isEmpty()
            ) {
                $chatSession->update([
                    'title' => Str::limit($userContent, 40),
                ]);
            }

            return response()->json([
                'message' => 'Pesan berhasil dikirim.',
                'user_message' => $userContent,
                'assistant_message' => $assistantContent,
                'session_title' => $chatSession->title,
            ]);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'error' => 'Gagal mengirim pesan ke Ollama: ' . $e->getMessage(),
            ], 502);
        }
    }

    public function destroySessions(ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $chatSession->delete();

        return redirect()->route('chat.index')
            ->with('success', 'Sesi chat berhasil dihapus.');
    }
}
