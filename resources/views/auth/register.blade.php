@extends('layouts.app')

@section('title', 'Реєстрація')

@section('content')
    <div class="card mx-auto shadow-sm" style="max-width: 450px;">
        <div class="card-header bg-white">
            <h1 class="h3 mb-0">Реєстрація</h1>
        </div>
        <div class="card-body">
            <form action="{{ route('register') }}" method="POST">
                @csrf
                <x-form.input name="name" label="Ім’я" required autofocus />
                <x-form.input name="email" label="Електронна пошта" type="email" required />
                <x-form.input name="password" label="Пароль" type="password" required minlength="8" />
                <x-form.input name="password_confirmation" label="Підтвердження пароля"
                    type="password" required minlength="8" />
                <button type="submit" class="btn btn-primary w-100">Зареєструватися</button>
            </form>
        </div>
    </div>
@endsection
