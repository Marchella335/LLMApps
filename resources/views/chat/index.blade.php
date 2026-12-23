
@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content')
<div class="row">

    <!-- Sidebar daftar sesi -->
    <div class="col-md-4 col-lg-3">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">AI Chat</h3>
            </div>

            <div class="card-body">

                <!-- Tombol Chat Baru -->
                <form action="{{ route('chat.sessions.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-success btn-block mb-3">
                        <i class="bi bi-plus"></i> Chat Baru
                    </button>
                </form>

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
                    Chat Session:
                    {{ $activeSession ? $activeSession->title : 'Belum ada sesi' }}
                </h3>
            </div>

            <div class="card-body">

                <!-- Pilihan Model AI -->
                <div class="form-group">
                    <label for="model">Model AI:</label>

                    <select id="model" class="form-control">
                        @forelse ($models as $model)
                            <option value="{{ $model }}"
                                {{ $activeSession && $activeSession->model === $model ? 'selected' : '' }}>
                                {{ $model }}
                            </option>
                        @empty
                            <option value="">Tidak ada model Ollama tersedia</option>
                        @endforelse
                    </select>
                </div>

                @if ($activeSession)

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

    // Mengambil URL dan CSRF token dari atribut form
    const chatUrl = chatForm.dataset.chatUrl;
    const csrfToken = chatForm.dataset.csrfToken;

    // Otomatis scroll ke pesan terakhir
    chatMessages.scrollTop = chatMessages.scrollHeight;

    // Proses mengirim pesan
    chatForm.addEventListener('submit', async function(event) {

        event.preventDefault();

        const message = messageInput.value.trim();

        if (!message) return;

        if (!modelSelect.value) {
            alert('Silakan pilih model AI terlebih dahulu.');
            return;
        }

        // Nonaktifkan tombol selama AI memproses
        sendButton.disabled = true;
        sendButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses...';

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

            // Menampilkan pesan pengguna
            const userDiv = document.createElement('div');
            userDiv.className = 'mb-3';

            const userTitle = document.createElement('strong');
            userTitle.textContent = 'Kamu';

            const userContent = document.createElement('div');
            userContent.className = 'p-2 rounded bg-light';
            userContent.textContent = data.user_message;

            userDiv.append(userTitle, userContent);

            // Menampilkan jawaban AI
            const aiDiv = document.createElement('div');
            aiDiv.className = 'mb-3';

            const aiTitle = document.createElement('strong');
            aiTitle.textContent = 'AI Assistant';

            const aiContent = document.createElement('div');
            aiContent.className = 'p-2 rounded bg-primary text-white';
            aiContent.textContent = data.assistant_message;

            aiDiv.append(aiTitle, aiContent);

            // Masukkan pesan ke area percakapan
            chatMessages.append(userDiv, aiDiv);

            chatMessages.scrollTop = chatMessages.scrollHeight;

            // Kosongkan input pesan
            messageInput.value = '';

            // Perbarui halaman jika judul sesi berubah
            if (data.session_title) {
                window.location.reload();
            }

        } catch (error) {

            alert(error.message);
            console.error(error);

        } finally {

            sendButton.disabled = false;
            sendButton.innerHTML = '<i class="bi bi-send"></i> Kirim';

        }

    });

</script>

@endif

@endsection
