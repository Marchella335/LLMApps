
<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">Nama Persona</label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name', $persona->name ?? '') }}"
                maxlength="100"
                required
            >
            @error('name')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="description">Deskripsi</label>
            <textarea
                id="description"
                name="description"
                class="form-control @error('description') is-invalid @enderror"
                maxlength="255"
                rows="2"
            >{{ old('description', $persona->description ?? '') }}</textarea>
            @error('description')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label for="system_prompt">System Prompt</label>
            <textarea
                id="system_prompt"
                name="system_prompt"
                class="form-control @error('system_prompt') is-invalid @enderror"
                rows="5"
                maxlength="5000"
                required
            >{{ old('system_prompt', $persona->system_prompt ?? '') }}</textarea>
            @error('system_prompt')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="form-text text-muted">
                Instruksi atau karakter yang akan digunakan AI.
            </small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="default_model">Model Default</label>
            <select
                id="default_model"
                name="default_model"
                class="form-control @error('default_model') is-invalid @enderror"
            >
                <option value="">Gunakan model saat membuat chat</option>

                @php
                    $selectedModel = old('default_model', $persona->default_model ?? '');
                    $availableModels = $models ?? [];
                @endphp

                @if ($selectedModel && !in_array($selectedModel, $availableModels))
                    <option value="{{ $selectedModel }}" selected>
                        {{ $selectedModel }} (tersimpan)
                    </option>
                @endif

                @foreach ($availableModels as $model)
                    <option
                        value="{{ $model }}"
                        @selected($selectedModel === $model)
                    >
                        {{ $model }}
                    </option>
                @endforeach
            </select>
            @error('default_model')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="temperature">Temperature</label>
            <input
                type="number"
                id="temperature"
                name="temperature"
                class="form-control @error('temperature') is-invalid @enderror"
                value="{{ old('temperature', $persona->temperature ?? 0.7) }}"
                step="0.1"
                min="0"
                max="2"
                required
            >
            @error('temperature')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="form-text text-muted">Rentang 0–2.</small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="top_p">Top P</label>
            <input
                type="number"
                id="top_p"
                name="top_p"
                class="form-control @error('top_p') is-invalid @enderror"
                value="{{ old('top_p', $persona->top_p ?? 0.9) }}"
                step="0.05"
                min="0"
                max="1"
                required
            >
            @error('top_p')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="form-text text-muted">Rentang 0–1.</small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="num_ctx">Num Context</label>
            <input
                type="number"
                id="num_ctx"
                name="num_ctx"
                class="form-control @error('num_ctx') is-invalid @enderror"
                value="{{ old('num_ctx', $persona->num_ctx ?? 4096) }}"
                min="512"
                max="32768"
                step="1"
                required
            >
            @error('num_ctx')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="form-text text-muted">Rentang 512–32768.</small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="max_tokens">Max Tokens</label>
            <input
                type="number"
                id="max_tokens"
                name="max_tokens"
                class="form-control @error('max_tokens') is-invalid @enderror"
                value="{{ old('max_tokens', $persona->max_tokens ?? '') }}"
                min="1"
                step="1"
            >
            @error('max_tokens')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="form-text text-muted">
                Opsional. Kosongkan jika tidak ingin menetapkan batas khusus.
            </small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="is_default">Jadikan Persona Default</label>
            <div class="custom-control custom-checkbox">
                <input type="hidden" name="is_default" value="0">

                <input
                    type="checkbox"
                    id="is_default"
                    name="is_default"
                    value="1"
                    class="custom-control-input"
                    @checked((bool) old('is_default', $persona->is_default ?? false))
                >

                <label class="custom-control-label" for="is_default">
                    Gunakan sebagai persona utama
                </label>
            </div>
            @error('is_default')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>
