@extends('layouts.app')

@section('title', 'Головна')

@section('content')
    <section class="p-5 mb-4 bg-white rounded-3 shadow-sm">
        <div class="container-fluid py-2">
            <p class="text-uppercase text-primary fw-semibold mb-2">Керування каталогом</p>
            <h1 class="display-5 fw-bold">Комплектуючі для вашого ПК</h1>
            <p class="col-lg-8 fs-5 text-secondary">
                Переглядайте товари, категорії та постачальників в одному місці.
            </p>
            <a class="btn btn-primary btn-lg" href="{{ route('catalog.index') }}">Відкрити каталог</a>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-md-4">
            <a class="card h-100 text-decoration-none shadow-sm" href="{{ route('catalog.index') }}">
                <div class="card-body">
                    <h2 class="h5 card-title">Товари</h2>
                    <p class="card-text text-secondary">Перегляд і керування комплектуючими.</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a class="card h-100 text-decoration-none shadow-sm" href="{{ route('categories.index') }}">
                <div class="card-body">
                    <h2 class="h5 card-title">Категорії</h2>
                    <p class="card-text text-secondary">Групування товарів за призначенням.</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a class="card h-100 text-decoration-none shadow-sm" href="{{ route('suppliers.index') }}">
                <div class="card-body">
                    <h2 class="h5 card-title">Постачальники</h2>
                    <p class="card-text text-secondary">Довідник постачальників каталогу.</p>
                </div>
            </a>
        </div>
    </div>
@endsection
