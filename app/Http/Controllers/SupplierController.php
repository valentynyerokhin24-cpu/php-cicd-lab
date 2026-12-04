<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('reference-data.index', [
            'title' => 'Постачальники',
            'singular' => 'постачальника',
            'routePrefix' => 'suppliers',
            'relatedLabel' => 'Товарів',
            'items' => Supplier::query()->withCount('products')->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Supplier(), 'Створення постачальника');
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'unique:suppliers,name'],
        ]));

        return redirect()->route('suppliers.index')->with('success', 'Постачальника створено.');
    }

    public function edit(Supplier $supplier): View
    {
        return $this->formView($supplier, 'Редагування постачальника');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('suppliers', 'name')->ignore($supplier->id),
            ],
        ]));

        return redirect()->route('suppliers.index')->with('success', 'Постачальника оновлено.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Постачальника видалено.');
    }

    private function formView(Supplier $supplier, string $title): View
    {
        return view('reference-data.form', [
            'title' => $title,
            'singular' => 'постачальника',
            'routePrefix' => 'suppliers',
            'entity' => $supplier,
        ]);
    }
}
