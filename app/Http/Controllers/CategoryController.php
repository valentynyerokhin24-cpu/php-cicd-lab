<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('reference-data.index', [
            'title' => 'Категорії',
            'singular' => 'категорію',
            'routePrefix' => 'categories',
            'relatedLabel' => 'Товарів',
            'items' => Category::query()->withCount('products')->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return $this->formView(new Category(), 'Створення категорії');
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'unique:categories,name'],
        ]));

        return redirect()->route('categories.index')->with('success', 'Категорію створено.');
    }

    public function edit(Category $category): View
    {
        return $this->formView($category, 'Редагування категорії');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
        ]));

        return redirect()->route('categories.index')->with('success', 'Категорію оновлено.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Категорію не можна видалити, доки до неї прив’язані товари.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Категорію видалено.');
    }

    private function formView(Category $category, string $title): View
    {
        return view('reference-data.form', [
            'title' => $title,
            'singular' => 'категорію',
            'routePrefix' => 'categories',
            'entity' => $category,
        ]);
    }
}
