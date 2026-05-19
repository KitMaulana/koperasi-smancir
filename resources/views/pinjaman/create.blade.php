@extends('layouts.app')
@section('content')
<div class="card shadow-sm border-0 rounded-3 mb-4 p-5 text-center">
    <h5 class="text-muted">Form Ajukan Pinjaman sedang disiapkan</h5>
    <a href="{{ route('pinjaman.index') }}" class="btn btn-secondary mt-3">Kembali</a>
</div>
@endsection
