
@extends('adminlte::page')

@section('title', 'Tambah Persona')

@section('content_header')
    <h1>Tambah Persona</h1>
@stop

@section('content')
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">
                <i class="bi bi-robot mr-1"></i>
                Buat Persona AI Baru
            </h3>
        </div>

        <form action="{{ route('personas.store') }}" method="POST">
            @csrf

            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        Terdapat kesalahan pada pengisian formulir. Silakan periksa kembali.
                    </div>
                @endif

                @include('personas._form')
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save mr-1"></i>
                    Simpan Persona
                </button>

                <a href="{{ route('personas.index') }}" class="btn btn-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
@stop
