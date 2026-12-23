
@extends('adminlte::page')

@section('title', 'Edit Persona')

@section('content_header')
    <h1>Edit Persona</h1>
@stop

@section('content')
    <div class="card card-warning card-outline">
        <div class="card-header">
            <h3 class="card-title">
                <i class="bi bi-pencil-square mr-1"></i>
                Ubah Konfigurasi Persona
            </h3>
        </div>

        <form action="{{ route('personas.update', $persona->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        Terdapat kesalahan pada pengisian formulir. Silakan periksa kembali.
                    </div>
                @endif

                @include('personas._form')
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-warning">
                    <i class="bi bi-save mr-1"></i>
                    Simpan Perubahan
                </button>

                <a href="{{ route('personas.index') }}" class="btn btn-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
@stop
