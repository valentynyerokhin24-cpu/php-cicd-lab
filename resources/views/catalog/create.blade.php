@extends('layouts.app')

@section('title', 'Додати товар')

@section('content')
    <div class="mb-4">
        <a class="link-secondary text-decoration-none" href="{{ route('catalog.index') }}">← До каталогу</a>
        <h1 class="h2 mt-2">Створення товару</h1>
    </div>

    @include('catalog._form')
@endsection
