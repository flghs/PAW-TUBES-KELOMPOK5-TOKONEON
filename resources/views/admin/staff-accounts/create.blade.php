@extends('layouts.panel')

@section('title', 'Tambah Staff')

@section('content')
<a href="{{ route('admin.staff-accounts.index') }}" class="text-sm text-zinc-400 hover:text-cyan-300">&larr; Akun staff</a>

<h1 class="mt-6 text-2xl font-semibold text-cyan-300">Tambah staff</h1>

@include('admin.staff-accounts._form', [
    'account' => null,
    'action' => route('admin.staff-accounts.store'),
    'submit' => 'Buat akun',
])
@endsection
