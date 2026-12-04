@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
        <div>
            <a class="link-secondary text-decoration-none" href="{{ route('catalog.index') }}">← До каталогу</a>
            <h1 class="h2 mt-2 mb-1">{{ $product->name }}</h1>
            <p class="text-secondary mb-0">Артикул: {{ $product->sku }}</p>
        </div>
        @can('update', $product)
            <a class="btn btn-primary" href="{{ route('catalog.edit', $product) }}">Редагувати</a>
        @endcan
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Категорія</dt>
                <dd class="col-sm-9">{{ $product->category->name }}</dd>

                <dt class="col-sm-3">Постачальники</dt>
                <dd class="col-sm-9">
                    @forelse ($product->suppliers as $supplier)
                        <span class="badge text-bg-secondary">{{ $supplier->name }}</span>
                    @empty
                        Не вказано
                    @endforelse
                </dd>

                <dt class="col-sm-3">Ціна</dt>
                <dd class="col-sm-9">{{ number_format((float) $product->price, 2, ',', ' ') }} ₴</dd>

                <dt class="col-sm-3">Кількість на складі</dt>
                <dd class="col-sm-9">{{ $product->stock_quantity }}</dd>
            </dl>
        </div>
    </div>
@endsection
