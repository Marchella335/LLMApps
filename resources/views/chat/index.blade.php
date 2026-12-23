```php
@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content')
<div class="row">

    <!-- Sidebar daftar sesi -->
    <div class="col-md-4 col-lg-3">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-chat-dots"></i> AI Chat
                </h3>
            </div>

            <div class="card-body">

                <!-- Chat Baru -->
                <form action="{{ route('chat.sessions.store') }}" method="POST">
                    @csrf

                    <div class="form-group">
                        <label for="new_persona">Pilih Persona AI</label>

                        <select name="ai_persona_id"
                                id="new_persona"
                                class="form-control">

                            <option value="">Gunakan pengaturan default</option>

                            @foreach ($personas as $persona)
                                <option value="{{ $persona->id }}">
                                    {{ $persona->name }}
                                    {{ $persona->is_default ? '(Default)' : '' }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    <button type="submit" class="btn btn-success btn-block mb-3">
                        <i class="bi bi-plus-circle"></i> Chat Baru
                    </button>
                </form>

                <hr>

                <!-- Daftar sesi -->
                @if ($chatSessions->count() > 0)

                    <div class="alert alert-secondary">
                        {{ $chatSessions->count() }} sesi chat
                    </div>

                    @foreach ($chatSessions as $session)
                        <div class="card mb-2">
                            <div class="card-body p-2">

                                <div class="d-flex justify-content-between align-items-center">

                                    <a href="{{ route('chat.index', ['session' => $session->id]) }}"
                                       class="text-dark">
                                        {{ $session->title }}
                                    </a>

                                    <form action="{{ route('chat.sessions.destroy', $session) }}"
                                          method="POST">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('Hapus sesi ini?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>

                                </div>

                                @if ($session->persona)
                                    <small class="text-muted">
                                        <i class="bi bi-robot"></i>
                                        {{ $session->persona->name }}
                                    </small>
                                @endif

                            </div>
                        </div>
                    @endforeach

                @else

                    <div class="alert alert-info">
                        Belum ada sesi chat. Silakan buat chat baru.
                    </div>

                @endif

            </div>
        </div>
    </div>

    <!-- Area percakapan -->
    <div class="col-md-8 col-lg-9">
        <div class="card">

            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-chat-square-text"></i>
                    Chat Session:
                    {{ $activeSession ? $activeSession->title : 'Belum ada sesi' }}
                </h3>
            </div>

            <div class="card-body">

                <!-- Daftar model selalu ditampilkan -->
                <div class="form-group">
                    <label for="model">Model AI Tersedia:</label>

                    <select id="model" class="form-control">
                        @forelse ($models as $model)
                            <option value="{{ $model }}"
                                {{ $activeSession && $activeSession->model === $model ? 'selected' : '' }}>
                                {{ $model }}
                            </option>
                        @empty
                            <option value="">
                                Tidak ada model Ollama tersedia
                            </option>
                        @endforelse
                    </select>
                </div>

                @if ($activeSession)

                    <!-- Informasi Persona -->
                    <div class="alert alert-info">
                        <strong>
                            <i class="bi bi-robot"></i> Persona:
                        </strong>

                        {{ $activeSession->persona->name ?? 'Default / Tanpa Persona' }}
                    </div>

                    <!-- Pengaturan AI -->
                    <div class="card card-outline card-secondary mb-3">

                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="bi bi-gear"></i>
                                Pengaturan AI
                            </h3>
                        </div>

                        <form action="{{ route('chat.sessions.update', $activeSession) }}"
                              method="POST">

                            @csrf
                            @method('PATCH')

                            <div class="card-body">

                                <div class="form-group">
                                    <label for="system_prompt">System Prompt</label>

                                    <textarea name="system_prompt"
                                              id="system_prompt"
                                              class="form-control"
                                              rows="3"
                                              maxlength="5000"
                                              placeholder="Atur instruksi atau karakter AI...">{{ old('system_prompt', $activeSession->system_prompt) }}</textarea>
                                </div>

                                <div class="form-row">

                                    <div class="form-group col-md-6">
                                        <label for="temperature">Temperature (0–2)</label>

                                        <input type="number"
                                               name="temperature"
                                               id="temperature"
                                               class="form-control"
                                               min="0"
                                               max="2"
                                               step="0.1"
                                               value="{{ old('temperature', $activeSession->temperature ?? 0.7) }}"
                                               required>
                                    </div>

                                    <div class="form-group col-md-6">
                                        <label for="top_p">Top P (0–1)</label>

                                        <input type="number"
                                               name="top_p"
                                               id="top_p"
                                               class="form-control"
                                               min="0"
                                               max="1"
                                               step="0.1"
                                               value="{{ old('top_p', $activeSession->top_p ?? 0.9) }}"
                                               required>
                                    </div>

                                </div>

                                <div class="form-row">

                                    <div class="form-group col-md-6">
                                        <label for="num_ctx">Num Context</label>

                                        <input type="number"
                                               name="num_ctx"
                                               id="num_ctx"
                                               class="form-control"
                                               min="512"
                                               max="32768"
                                               step="1"
                                               value="{{ old('num_ctx', $activeSession->num_ctx ?? 4096) }}"
                                               required>
                                    </div>

                                    <div class="form-group col-md-6">
                                        <label for="max_tokens">Max Tokens</label>

                                        <input type="number"
                                               name="max_tokens"
                                               id="max_tokens"
                                               class="form-control"
                                               min="1"
                                               value="{{ old('max_tokens', $activeSession->max_tokens) }}"
                                               placeholder="Kosongkan untuk default">
                                    </div>

                                </div>

                            </div>

                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i>
                                    Simpan Pengaturan
                                </button>
                            </div>

                        </form>
                    </div>

                    <!-- Riwayat percakapan -->
                    <div id="chat-messages"
                         class="border rounded p-3 mb-3"
                         style="height: 400px; overflow-y: auto;">

                        @foreach ($activeSession->chatMessages as $message)

                            <div class="mb-3">

                                <strong>
                                    {{ $message->role === 'user' ? 'Kamu' : 'AI Assistant' }}
                                </strong>

                                <div class="p-2 rounded
                                    {{ $message->role === 'user' ? 'bg-light' : 'bg-primary text-white' }}">
                                    {{ $message->content }}
                                </div>

                            </div>

                        @endforeach

                    </div>

                    <!-- Form kirim pesan -->
                    <form id="chat-form"
                          data-chat-url="{{ route('chat.messages.store', $activeSession) }}"
                          data-csrf-token="{{ csrf_token() }}">

                        <div class="input-group">

                            <textarea id="message"
                                      class="form-control"
                                      placeholder="Ketik pesan..."
                                      rows="2"
                                      required></textarea>

                            <div class="input-group-append">
                                <button type="submit"
                                        class="btn btn-primary"
                                        id="send-btn"
                                        {{ empty($models) ? 'disabled' : '' }}>
                                    <i class="bi bi-send"></i> Kirim
                                </button>
                            </div>

                        </div>

                    </form>

                @else

                    <div class="alert alert-info">
                        Buat sesi chat baru untuk mulai menggunakan AI.
                    </div>

                @endif

            </div>
        </div>
    </div>

</div>
@endsection


@section('js')

@if ($activeSession)

<script>
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message');
    const sendButton = document.getElementById('send-btn');
    const chatMessages = document.getElementById('chat-messages');
    const modelSelect = document.getElementById('model');

    const chatUrl = chatForm.dataset.chatUrl;
    const csrfToken = chatForm.dataset.csrfToken;

    // Scroll otomatis ke pesan terakhir
    chatMessages.scrollTop = chatMessages.scrollHeight;

    // Proses pengiriman pesan
    chatForm.addEventListener('submit', async function(event) {

        event.preventDefault();

        const message = messageInput.value.trim();

        if (!message) return;

        if (!modelSelect.value) {
            alert('Silakan pilih model AI terlebih dahulu.');
            return;
        }

        sendButton.disabled = true;
        sendButton.innerHTML =
            '<i class="bi bi-hourglass-split"></i> Memproses...';

        try {

            const response = await fetch(chatUrl, {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },

                body: JSON.stringify({
                    message: message,
                    model: modelSelect.value
                })
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(
                    data.error ||
                    JSON.stringify(data.errors || 'Gagal mengirim pesan')
                );
            }

            // Pesan pengguna
            const userDiv = document.createElement('div');
            userDiv.className = 'mb-3';

            const userTitle = document.createElement('strong');
            userTitle.textContent = 'Kamu';

            const userContent = document.createElement('div');
            userContent.className = 'p-2 rounded bg-light';
            userContent.textContent = data.user_message;

            userDiv.append(userTitle, userContent);

            // Jawaban AI
            const aiDiv = document.createElement('div');
            aiDiv.className = 'mb-3';

            const aiTitle = document.createElement('strong');
            aiTitle.textContent = 'AI Assistant';

            const aiContent = document.createElement('div');
            aiContent.className = 'p-2 rounded bg-primary text-white';
            aiContent.textContent = data.assistant_message;

            aiDiv.append(aiTitle, aiContent);

            // Tampilkan pesan
            chatMessages.append(userDiv, aiDiv);

            chatMessages.scrollTop = chatMessages.scrollHeight;

            messageInput.value = '';

            // Perbarui judul sesi jika berubah
            if (data.session_title) {
                window.location.reload();
            }

        } catch (error) {

            alert(error.message);
            console.error(error);

        } finally {

            sendButton.disabled = false;
            sendButton.innerHTML =
                '<i class="bi bi-send"></i> Kirim';

        }

    });

</script>

@endif

@endsection
```