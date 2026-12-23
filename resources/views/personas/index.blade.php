
@extends('adminlte::page')

@section('title', 'Daftar Persona')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Persona / Agent AI</h1>

        <a href="{{ route('personas.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle mr-1"></i>
            Tambah Persona
        </a>
    </div>
@stop

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="bi bi-robot mr-1"></i>
                Daftar Persona AI
            </h3>
        </div>

        <div class="card-body">
            @if ($personas->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-robot text-muted" style="font-size: 50px;"></i>

                    <h5 class="mt-3">Belum Ada Persona</h5>

                    <p class="text-muted">
                        Buat persona AI untuk menentukan karakter dan konfigurasi model.
                    </p>

                    <a href="{{ route('personas.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle mr-1"></i>
                        Buat Persona Pertama
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Persona</th>
                                <th>Deskripsi</th>
                                <th>Model</th>
                                <th>Temperature</th>
                                <th>Top P</th>
                                <th>Num Context</th>
                                <th>Max Tokens</th>
                                <th>Status</th>
                                <th width="150">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($personas as $persona)
                                <tr>
                                    <td>
                                        <strong>{{ $persona->name }}</strong>
                                    </td>

                                    <td>
                                        {{ $persona->description ?: '-' }}
                                    </td>

                                    <td>
                                        {{ $persona->default_model ?: 'Mengikuti model chat' }}
                                    </td>

                                    <td>{{ $persona->temperature }}</td>

                                    <td>{{ $persona->top_p }}</td>

                                    <td>{{ number_format($persona->num_ctx) }}</td>

                                    <td>
                                        {{ $persona->max_tokens ?? 'Default' }}
                                    </td>

                                    <td>
                                        @if ($persona->is_default)
                                            <span class="badge badge-success">
                                                Default
                                            </span>
                                        @else
                                            <span class="badge badge-secondary">
                                                Persona
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        <a
                                            href="{{ route('personas.edit', $persona->id) }}"
                                            class="btn btn-sm btn-warning"
                                            title="Edit Persona"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form
                                            action="{{ route('personas.destroy', $persona->id) }}"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus persona ini?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-danger"
                                                title="Hapus Persona"
                                            >
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@stop
