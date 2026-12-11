<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductService
{
    public function save(array $data, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $product) {
            $activeCount = Product::where('active', 1)
                ->when($product, fn ($query) => $query->whereKeyNot($product->id))
                ->count();

            if ((int) $data['active'] === 1 && $activeCount >= (int) config('rockbottom.max_active_products')) {
                throw new RuntimeException(
                    'The store can feature a maximum of ' . config('rockbottom.max_active_products') . ' active products. Archive one first.'
                );
            }

            $category = Category::find((int) $data['category_id']);
            if (!$category) {
                throw new RuntimeException('Choose a valid category.');
            }

            $payload = [
                'category_id' => $category->id,
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name'], $product?->id),
                'description' => $data['description'],
                'price' => (float) $data['price'],
                'stock' => (int) $data['stock'],
                'image' => $data['image'],
                'active' => (int) $data['active'],
            ];

            if ($product) {
                $product->update($payload);
                return $product;
            }

            return Product::create($payload);
        });
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = rb_slugify($name, 'treasure');
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = substr($base, 0, 150) . '-' . $i++;
        }
        return $slug;
    }
}
