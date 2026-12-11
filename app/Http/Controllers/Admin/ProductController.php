<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ImageService;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(private ProductService $products, private ImageService $images)
    {
    }

    public function index(Request $request)
    {
        $filter = (string) $request->query('status', 'all');
        if (!in_array($filter, ['all', 'active', 'archived'], true)) {
            $filter = 'all';
        }

        $query = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->select('products.*', 'categories.name as category')
            ->orderByDesc('products.active')
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id');

        if ($filter === 'active') {
            $query->where('products.active', 1);
        } elseif ($filter === 'archived') {
            $query->where('products.active', 0);
        }

        $rows = $query->get();
        $activeCount = Product::where('active', 1)->count();
        $totalCount = Product::count();

        return view('admin.products.index', [
            'rows' => $rows,
            'filter' => $filter,
            'activeCount' => $activeCount,
            'totalCount' => $totalCount,
            'archivedCount' => $totalCount - $activeCount,
            'adminTitle' => 'Products',
            'adminActive' => 'products',
        ]);
    }

    public function create()
    {
        $activeCount = Product::where('active', 1)->count();

        return view('admin.products.create', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'form' => [
                'name' => '',
                'category_id' => '',
                'description' => '',
                'price' => '',
                'stock' => '1',
                'active' => $activeCount < (int) config('rockbottom.max_active_products') ? 1 : 0,
                'image' => '',
            ],
            'activeCount' => $activeCount,
            'adminTitle' => 'Add product',
            'adminActive' => 'products',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateProduct($request, null);

        $uploaded = null;
        try {
            $uploaded = $this->images->handleProduct($request->file('image'), rb_slugify($data['name']));
            $data['image'] = $uploaded;
            $product = $this->products->save($data);

            return redirect()->route('admin.products')
                ->with('success', $product->name . ' has been added to the collection.');
        } catch (\RuntimeException $e) {
            if ($uploaded !== null) {
                $this->images->deleteProduct($uploaded);
            }
            $field = str_starts_with($e->getMessage(), 'The store can feature') ? 'active' : 'form';
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        } catch (\Throwable $e) {
            if ($uploaded !== null) {
                $this->images->deleteProduct($uploaded);
            }
            report($e);
            throw ValidationException::withMessages(['form' => 'The product could not be saved. Please try again.']);
        }
    }

    public function edit(Product $product)
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'form' => [
                'name' => $product->name,
                'category_id' => (string) ($product->category_id ?? ''),
                'description' => $product->description,
                'price' => (string) $product->price,
                'stock' => (string) $product->stock,
                'active' => (int) $product->active,
                'image' => (string) $product->image,
            ],
            'activeCount' => Product::where('active', 1)->count(),
            'adminTitle' => 'Edit product',
            'adminActive' => 'products',
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validateProduct($request, $product);

        $newImage = null;
        $oldImage = $product->image;
        try {
            if ($request->hasFile('image')) {
                $newImage = $this->images->handleProduct($request->file('image'), rb_slugify($data['name']));
            }
            $data['image'] = $newImage ?? $oldImage;
            $this->products->save($data, $product);

            if ($newImage !== null && $newImage !== $oldImage) {
                $this->images->deleteProduct($oldImage);
            }

            return redirect()->route('admin.products')
                ->with('success', $product->name . ' has been updated.');
        } catch (\RuntimeException $e) {
            if ($newImage !== null) {
                $this->images->deleteProduct($newImage);
            }
            $field = str_starts_with($e->getMessage(), 'The store can feature') ? 'active' : 'form';
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        } catch (\Throwable $e) {
            if ($newImage !== null) {
                $this->images->deleteProduct($newImage);
            }
            report($e);
            throw ValidationException::withMessages(['form' => 'The product could not be saved. Please try again.']);
        }
    }

    public function archive(Product $product)
    {
        $product->forceFill(['active' => 0])->save();

        return redirect()->route('admin.products')
            ->with('success', 'Product archived. It is hidden from the storefront and can be restored by editing it.');
    }

    private function validateProduct(Request $request, ?Product $product): array
    {
        $data = [
            'name' => trim((string) $request->input('name', '')),
            'category_id' => (string) $request->input('category_id', ''),
            'description' => trim((string) $request->input('description', '')),
            'price' => trim((string) $request->input('price', '')),
            'stock' => trim((string) $request->input('stock', '')),
            'active' => $request->boolean('active') ? 1 : 0,
        ];

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'min:2', 'max:140'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'min:10', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:9999'],
            'image' => [$product ? 'nullable' : 'required', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
        ], [
            'name.required' => 'Give the product a name (2–140 characters).',
            'name.min' => 'Give the product a name (2–140 characters).',
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'Choose a category.',
            'description.required' => 'Write at least 10 characters about this treasure.',
            'description.min' => 'Write at least 10 characters about this treasure.',
            'price.required' => 'Enter a price between 0 and 999,999.99.',
            'price.numeric' => 'Enter a price between 0 and 999,999.99.',
            'price.min' => 'Enter a price between 0 and 999,999.99.',
            'price.max' => 'Enter a price between 0 and 999,999.99.',
            'stock.required' => 'Enter stock between 0 and 9,999.',
            'stock.integer' => 'Enter stock between 0 and 9,999.',
            'stock.min' => 'Enter stock between 0 and 9,999.',
            'stock.max' => 'Enter stock between 0 and 9,999.',
            'image.required' => 'Upload a product image.',
            'image.file' => 'The image upload failed. Try a smaller JPG, PNG or WebP file.',
            'image.mimes' => 'Only JPG, PNG or WebP images are allowed.',
            'image.max' => 'The image is larger than 5 MB.',
        ]);

        $validator->validate();

        return $data;
    }
}
