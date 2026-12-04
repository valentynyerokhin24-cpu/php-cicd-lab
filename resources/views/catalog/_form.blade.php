<div class="card shadow-sm">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Перевірте дані у полях, позначених помилками.</div>
        @endif

        <form action="{{ $product->exists ? route('catalog.update', $product) : route('catalog.store') }}"
            method="POST">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            <x-form.input name="sku" label="Артикул (SKU)" :value="$product->sku" required minlength="3" maxlength="50" />
            <x-form.input name="name" label="Назва товару" :value="$product->name" required minlength="2" maxlength="255" />

            <div class="mb-3">
                <label for="category_id" class="form-label">Категорія</label>
                <select id="category_id" name="category_id"
                    class="form-select @error('category_id') is-invalid @enderror" required>
                    <option value="">Оберіть категорію</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(old('category_id', $product->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="price" label="Ціна, ₴" type="number" :value="$product->price"
                        required min="0" step="0.01" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="stock_quantity" label="Кількість на складі" type="number"
                        :value="$product->stock_quantity" required min="0" step="1" />
                </div>
            </div>

            @php
                $selectedSupplierIds = old(
                    'supplier_ids',
                    $product->exists ? $product->suppliers->modelKeys() : [],
                );
                $selectedSupplierIds = is_array($selectedSupplierIds) ? $selectedSupplierIds : [];
            @endphp
            <fieldset class="mb-3">
                <legend class="form-label fs-6">Постачальники</legend>
                @forelse ($suppliers as $supplier)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input @error('supplier_ids') is-invalid @enderror"
                            id="supplier_{{ $supplier->id }}" name="supplier_ids[]" type="checkbox"
                            value="{{ $supplier->id }}" @checked(in_array($supplier->id, $selectedSupplierIds))>
                        <label class="form-check-label" for="supplier_{{ $supplier->id }}">
                            {{ $supplier->name }}
                        </label>
                    </div>
                @empty
                    <p class="text-secondary mb-0">Спочатку додайте постачальника у відповідному розділі.</p>
                @endforelse
                @error('supplier_ids')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
                @foreach ($errors->get('supplier_ids.*') as $messages)
                    @foreach ($messages as $message)
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @endforeach
                @endforeach
            </fieldset>

            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">
                    {{ $product->exists ? 'Зберегти зміни' : 'Створити товар' }}
                </button>
                <a class="btn btn-outline-secondary" href="{{ route('catalog.index') }}">Скасувати</a>
            </div>
        </form>
    </div>
</div>
