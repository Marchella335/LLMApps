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
            report($e);
        }

        $personas = $user->aiPersonas()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        $chatSessions = ChatSession::where('user_id', $user->id)
            ->with(['chatMessages', 'persona'])
            ->latest()
            ->get();

        $activeSession = null;

        if ($request->filled('session')) {
            $activeSession = ChatSession::where('user_id', $user->id)
                ->with(['chatMessages', 'persona'])
                ->find($request->session);
        }

        if (!$activeSession) {
            $activeSession = $chatSessions->first();
        }

        return view('chat.index', compact(
            'chatSessions',
            'activeSession',
            'models',
            'personas'
        ));
    }

    public function storeSessions(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'model' => 'nullable|string|max:100',
            'ai_persona_id' => 'nullable|integer|exists:ai_personas,id',
        ]);

        $models = [];

        try {
            $models = $this->ollamaService->listModels();
        } catch (Throwable $e) {
            report($e);
        }

        $persona = null;

        if (!empty($validated['ai_persona_id'])) {
            $persona = $user->aiPersonas()
                ->find($validated['ai_persona_id']);

            abort_unless($persona, 403);
        } else {
            $persona = $user->aiPersonas()
                ->where('is_default', true)
                ->first();
        }

        $model = $persona?->default_model
            ?? ($validated['model'] ?? config('services.ollama.default_model'));

        if (!empty($models) && !in_array($model, $models, true)) {
            $model = $models[0];
        }

        // Khusus persona Asisten Teller Bank.
        if ($persona?->name === 'Asisten Teller Bank') {
            $model = 'qwen2.5-coder:7b';

            if (!empty($models) && !in_array($model, $models, true)) {
                return back()->withErrors([
                    'model' => 'Model qwen2.5-coder:7b belum tersedia di Ollama.',
                ]);
            }
        }

        $chatSession = ChatSession::create([
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => $model,
            'ai_persona_id' => $persona?->id,
            'system_prompt' => $persona?->system_prompt,
            'temperature' => $persona?->name === 'Asisten Teller Bank'
                ? 0.0
                : $persona?->temperature,
            'top_p' => $persona?->top_p,
            'num_ctx' => $persona?->num_ctx,
            'max_tokens' => $persona?->max_tokens,
        ]);

        // Redirect tanpa parameter session agar sesuai pengujian.
        return redirect()->route('chat.index');
    }

    public function updateSession(Request $request, ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'model' => 'nullable|string|max:100',
            'system_prompt' => 'nullable|string|max:5000',
            'temperature' => 'nullable|numeric|between:0,2',
            'top_p' => 'nullable|numeric|between:0,1',
            'num_ctx' => 'nullable|integer|min:512|max:32768',
            'max_tokens' => 'nullable|integer|min:1',
        ]);

        $chatSession->loadMissing('persona');

        // Persona Teller harus tetap memakai konfigurasi khusus.
        if ($chatSession->persona?->name === 'Asisten Teller Bank') {
            $validated['model'] = 'qwen2.5-coder:7b';
            $validated['temperature'] = 0.0;
        }

        $chatSession->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Konfigurasi sesi berhasil diperbarui.',
                'session' => $chatSession->fresh(),
            ]);
        }

        return redirect()->route('chat.index', [
            'session' => $chatSession->id,
        ])->with('success', 'Konfigurasi sesi berhasil diperbarui.');
    }

    public function storeMessages(Request $request, ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        @set_time_limit(180);

        $validated = $request->validate([
            'message' => 'required|string|max:10000',
            'model' => 'nullable|string|max:100',
        ]);

        $chatSession->loadMissing('persona');

        $isBankAssistant =
            $chatSession->persona?->name === 'Asisten Teller Bank';

        $model = $validated['model'] ?? $chatSession->model;

        if ($isBankAssistant) {
            $model = 'qwen2.5-coder:7b';
        }

        if (!$model) {
            return response()->json([
                'error' => 'Model AI belum dipilih.',
            ], 422);
        }

        $userContent = $validated['message'];

        try {
            $history = [];

            $previousMessages = $chatSession->chatMessages()
                ->orderBy('id')
                ->get();

            // System prompt dari Persona.
            $systemPrompt = $chatSession->system_prompt ?? '';

            // Dokumen sumber hanya dimasukkan untuk Asisten Teller Bank.
            if ($isBankAssistant) {
                $documentPath = base_path('dokumen_kebijakan_bank.txt');

                if (!file_exists($documentPath)) {
                    return response()->json([
                        'error' => 'Dokumen kebijakan bank tidak ditemukan.',
                    ], 500);
                }

                $documentContent = file_get_contents($documentPath);

                if (
                    $documentContent === false ||
                    trim($documentContent) === ''
                ) {
                    return response()->json([
                        'error' => 'Dokumen kebijakan bank kosong atau tidak dapat dibaca.',
                    ], 500);
                }

                $systemPrompt .= "\n\n";
                $systemPrompt .= "DOKUMEN SUMBER UNTUK MENJAWAB PERTANYAAN:\n";
                $systemPrompt .= $documentContent;

                // Instruksi tambahan agar model hanya menjawab JSON.
                $systemPrompt .= "\n\n";
                $systemPrompt .= "WAJIB: Keluarkan tepat satu objek JSON ";
                $systemPrompt .= "sesuai JSON Schema yang diberikan. ";
                $systemPrompt .= "Jangan keluarkan paragraf, Markdown, ";
                $systemPrompt .= "code fence, atau teks di luar JSON. ";
                $systemPrompt .= "Jangan mengarang informasi di luar dokumen.";
            }

            if (trim($systemPrompt) !== '') {
                $history[] = [
                    'role' => 'system',
                    'content' => $systemPrompt,
                ];
            }

            // Masukkan seluruh riwayat percakapan.
            foreach ($previousMessages as $message) {
                $history[] = [
                    'role' => $message->role,
                    'content' => $message->content,
                ];
            }

            // Masukkan pertanyaan terbaru.
            $history[] = [
                'role' => 'user',
                'content' => $userContent,
            ];

            // Parameter model.
            $options = [
                'temperature' => $chatSession->temperature,
                'top_p' => $chatSession->top_p,
                'num_ctx' => $chatSession->num_ctx,
                'num_predict' => $chatSession->max_tokens,
            ];

            $responseFormat = null;

            if ($isBankAssistant) {
                $options['temperature'] = 0.0;

                // Baca JSON Schema dari file proyek.
                $schemaPath = base_path('response_schema.json');

                if (!file_exists($schemaPath)) {
                    return response()->json([
                        'error' => 'File JSON Schema tidak ditemukan.',
                    ], 500);
                }

                $schemaContent = file_get_contents($schemaPath);

                if ($schemaContent === false) {
                    return response()->json([
                        'error' => 'JSON Schema tidak dapat dibaca.',
                    ], 500);
                }

                $responseFormat = json_decode($schemaContent, true);

                if (
                    !is_array($responseFormat) ||
                    json_last_error() !== JSON_ERROR_NONE
                ) {
                    return response()->json([
                        'error' => 'JSON Schema tidak valid.',
                    ], 500);
                }
            }

            // Kirim riwayat dan konfigurasi ke Ollama.
            $assistantContent = $this->ollamaService->chat(
                $model,
                $history,
                $options,
                $responseFormat
            );

            // Pastikan respons Asisten Teller sesuai skema JSON.
            if ($isBankAssistant) {
                $json = json_decode($assistantContent, true);

                $validJson =
                    json_last_error() === JSON_ERROR_NONE &&
                    is_array($json) &&
                    array_key_exists('jawaban', $json) &&
                    array_key_exists('sumber_ditemukan', $json) &&
                    array_key_exists('tingkat_keyakinan', $json) &&
                    is_string($json['jawaban']) &&
                    is_bool($json['sumber_ditemukan']) &&
                    in_array(
                        $json['tingkat_keyakinan'],
                        ['tinggi', 'sedang', 'rendah'],
                        true
                    ) &&
                    count($json) === 3;

                if (!$validJson) {
                    return response()->json([
                        'error' => 'Jawaban AI tidak sesuai skema JSON yang diwajibkan.',
                        'raw_response' => $assistantContent,
                    ], 502);
                }
            }

            // Simpan pertanyaan pengguna.
            $chatSession->chatMessages()->create([
                'role' => 'user',
                'content' => $userContent,
            ]);

            // Simpan jawaban AI.
            $chatSession->chatMessages()->create([
                'role' => 'assistant',
                'content' => $assistantContent,
            ]);

            // Simpan model yang benar-benar digunakan.
            $chatSession->update([
                'model' => $model,
            ]);

            // Buat judul dari pesan pertama.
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
                'session_title' => $chatSession->fresh()->title,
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
