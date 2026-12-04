@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="mb-4">
        <a class="link-secondary text-decoration-none" href="{{ route($routePrefix.'.index') }}">← До списку</a>
        <h1 class="h2 mt-2">{{ $title }}</h1>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">Перевірте дані у формі.</div>
            @endif
            <form action="{{ $entity->exists ? route($routePrefix.'.update', $entity) : route($routePrefix.'.store') }}"
                method="POST">
                @csrf
                @if ($entity->exists)
                    @method('PUT')
                @endif
                <x-form.input name="name" label="Назва" :value="$entity->name" required minlength="2" maxlength="255" />
                <button class="btn btn-primary" type="submit">
                    {{ $entity->exists ? 'Зберегти зміни' : 'Створити' }}
                </button>
                <a class="btn btn-outline-secondary" href="{{ route($routePrefix.'.index') }}">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
