<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::query()
            ->leftJoin('products', 'products.category_id', '=', 'categories.id')
            ->groupBy(
                'categories.id', 'categories.name', 'categories.slug',
                'categories.description', 'categories.created_at'
            )
            ->orderBy('categories.name')
            ->select('categories.*')
            ->selectRaw('COUNT(products.id) AS product_count')
            ->selectRaw('SUM(CASE WHEN products.active = 1 THEN 1 ELSE 0 END) AS active_count')
            ->get();

        return view('admin.categories', [
            'categories' => $categories,
            'uncategorised' => Product::whereNull('category_id')->count(),
            'activeCount' => Product::where('active', 1)->count(),
            'adminTitle' => 'Categories',
            'adminActive' => 'categories',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateCategory($request);
        $name = $data['name'];

        Category::create([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ]);

        return redirect()->route('admin.categories')
            ->with('success', '“' . $name . '” was added to the collection.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validateCategory($request, (int) $category->id);

        $category->update([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], (int) $category->id),
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ]);

        return redirect()->route('admin.categories')->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        $productCount = Product::where('category_id', $category->id)->count();
        if ($productCount > 0) {
            return redirect()->route('admin.categories')->with(
                'error',
                'Move or reassign the ' . $productCount . ' product' . ($productCount === 1 ? '' : 's') . ' in this category before deleting it.'
            );
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories')->with('success', '“' . $name . '” was removed.');
    }

    private function validateCategory(Request $request, ?int $ignoreId = null): array
    {
        $data = [
            'name' => trim((string) $request->input('name', '')),
            'description' => trim((string) $request->input('description', '')),
        ];

        Validator::make($data, [
            'name' => ['required', 'min:2', 'max:80', Rule::unique('categories', 'name')->ignore($ignoreId)],
            'description' => ['nullable', 'max:255'],
        ], [
            'name.required' => 'Give the category a name.',
            'name.min' => 'Category names need at least two characters.',
            'name.unique' => 'A category with that name already exists.',
            'description.max' => 'Keep the description under 255 characters.',
        ])->validate();

        return $data;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = rb_slugify($name, 'category');
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = substr($base, 0, 80) . '-' . $i++;
        }
        return $slug;
    }
}
