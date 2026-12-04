@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h2 mb-1">{{ $title }}</h1>
            <p class="text-secondary mb-0">Довідник для каталогу товарів.</p>
        </div>
        @auth
            <a class="btn btn-primary" href="{{ route($routePrefix.'.create') }}">
                Додати {{ $singular }}
            </a>
        @endauth
    </div>

    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th scope="col">Назва</th>
                    <th scope="col">{{ $relatedLabel }}</th>
                    <th scope="col">Дії</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->products_count }}</td>
                        <td class="text-nowrap">
                            @auth
                                <a class="btn btn-sm btn-outline-secondary"
                                    href="{{ route($routePrefix.'.edit', $item) }}">Редагувати</a>
                                <form class="d-inline" action="{{ route($routePrefix.'.destroy', $item) }}" method="POST"
                                    onsubmit="return confirm('Видалити {{ $singular }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Видалити</button>
                                </form>
                            @endauth
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center py-5 text-secondary">Записів поки немає.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
@endsection
