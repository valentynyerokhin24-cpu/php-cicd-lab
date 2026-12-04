@extends('layouts.app')

@section('title', 'Каталог товарів')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h2 mb-1">Каталог товарів</h1>
            <p class="text-secondary mb-0">Комплектуючі, категорії та постачальники.</p>
        </div>
        @auth
            <a class="btn btn-primary" href="{{ route('catalog.create') }}">Додати товар</a>
        @endauth
    </div>

    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th scope="col">SKU</th>
                    <th scope="col">Назва</th>
                    <th scope="col">Категорія</th>
                    <th scope="col">Постачальники</th>
                    <th scope="col" class="text-end">Ціна</th>
                    <th scope="col" class="text-end">Залишок</th>
                    <th scope="col">Дії</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="text-nowrap">{{ $product->sku }}</td>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->category->name }}</td>
                        <td>
                            @forelse ($product->suppliers as $supplier)
                                <span class="badge text-bg-secondary">{{ $supplier->name }}</span>
                            @empty
                                <span class="text-secondary">Не вказано</span>
                            @endforelse
                        </td>
                        <td class="text-end text-nowrap">{{ number_format((float) $product->price, 2, ',', ' ') }} ₴</td>
                        <td class="text-end">{{ $product->stock_quantity }}</td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary"
                                href="{{ route('catalog.show', $product) }}">Перегляд</a>
                            @can('update', $product)
                                <a class="btn btn-sm btn-outline-secondary"
                                    href="{{ route('catalog.edit', $product) }}">Редагувати</a>
                            @endcan
                            @can('delete', $product)
                                <form class="d-inline" action="{{ route('catalog.destroy', $product) }}" method="POST"
                                    onsubmit="return confirm('Видалити цей товар?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Видалити</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">
                            Товарів ще немає. Додайте перший запис до каталогу.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
@endsection
