<?php

namespace App\Http\Controllers\Brand;

use App\Enums\FitnessType;
use App\Enums\ProductCategory;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with('skus')
            ->where('brand_id', $request->user()->brand_id)
            ->latest()
            ->paginate(15);

        return view('brand.products.index', compact('products'));
    }

    public function create(): View
    {
        return view('brand.products.create', [
            'categories' => ProductCategory::cases(),
            'fitnessTypes' => FitnessType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $validated) {
            $imagePath = $request->hasFile('image')
                ? $request->file('image')->store('products', 'public')
                : null;

            $product = Product::create([
                'brand_id' => $request->user()->brand_id,
                'category' => $validated['category'],
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']).'-'.Str::random(6),
                'description' => $validated['description'],
                'price' => $validated['price'],
                'image_path' => $imagePath,
                'fitness_types' => $validated['fitness_types'] ?? [],
                'model_info' => $validated['model_info'] ?? null,
                'is_published' => $request->boolean('is_published'),
            ]);

            foreach ($validated['skus'] as $sku) {
                $product->skus()->create($sku);
            }
        });

        return redirect()->route('brand.products.index')->with('status', '商品を登録しました。');
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);
        $product->load('skus');

        return view('brand.products.edit', [
            'product' => $product,
            'categories' => ProductCategory::cases(),
            'fitnessTypes' => FitnessType::cases(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $product, $validated) {
            $imagePath = $product->image_path;
            if ($request->hasFile('image')) {
                if ($imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('image')->store('products', 'public');
            }

            $product->update([
                'category' => $validated['category'],
                'name' => $validated['name'],
                'description' => $validated['description'],
                'price' => $validated['price'],
                'image_path' => $imagePath,
                'fitness_types' => $validated['fitness_types'] ?? [],
                'model_info' => $validated['model_info'] ?? null,
                'is_published' => $request->boolean('is_published'),
            ]);

            $keptIds = [];
            foreach ($validated['skus'] as $skuData) {
                $sku = $product->skus()->updateOrCreate(
                    ['id' => $skuData['id'] ?? null],
                    [
                        'sku_code' => $skuData['sku_code'],
                        'color_name' => $skuData['color_name'],
                        'color_code' => $skuData['color_code'] ?? '#111111',
                        'size' => $skuData['size'],
                        'stock' => $skuData['stock'],
                    ]
                );
                $keptIds[] = $sku->id;
            }
            $product->skus()->whereNotIn('id', $keptIds)->delete();
        });

        return redirect()->route('brand.products.index')->with('status', '商品を更新しました。');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);
        $product->delete();

        return redirect()->route('brand.products.index')->with('status', '商品を削除しました。');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(ProductCategory::class)],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'fitness_types' => ['nullable', 'array'],
            'fitness_types.*' => [Rule::enum(FitnessType::class)],
            'model_info.height' => ['nullable', 'integer', 'min:100', 'max:250'],
            'model_info.weight' => ['nullable', 'integer', 'min:30', 'max:200'],
            'model_info.body_type' => ['nullable', 'string', 'max:50'],
            'model_info.size' => ['nullable', 'string', 'max:20'],
            'model_info.comment' => ['nullable', 'string', 'max:255'],
            'skus' => ['required', 'array', 'min:1'],
            'skus.*.id' => ['nullable', 'integer'],
            'skus.*.sku_code' => ['required', 'string', 'max:50'],
            'skus.*.color_name' => ['required', 'string', 'max:50'],
            'skus.*.color_code' => ['nullable', 'string', 'max:7'],
            'skus.*.size' => ['required', 'string', 'max:20'],
            'skus.*.stock' => ['required', 'integer', 'min:0'],
        ]);
    }
}
