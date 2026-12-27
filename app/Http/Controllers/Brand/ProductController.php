<?php

namespace App\Http\Controllers\Brand;

use App\Enums\FitnessType;
use App\Enums\ProductCategory;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $brand = $this->resolveBrand($request);

        $products = $brand->products()
            ->with('skus')
            ->withCount('skus')
            ->withSum('skus', 'stock')
            ->latest()
            ->paginate(15);

        return view('brand.products.index', compact('brand', 'products'));
    }

    public function create(Request $request): View
    {
        $brand = $this->resolveBrand($request);
        $categories = ProductCategory::cases();
        $fitnessTypes = FitnessType::cases();

        return view('brand.products.create', compact('brand', 'categories', 'fitnessTypes'));
    }

    public function edit(Request $request, Product $product): View
    {
        Gate::authorize('update', $product);

        $brand = $this->resolveBrand($request);
        $product->load(['skus' => fn ($query) => $query->orderBy('id')]);
        $categories = ProductCategory::cases();
        $fitnessTypes = FitnessType::cases();

        return view('brand.products.edit', compact('brand', 'product', 'categories', 'fitnessTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $brand = $this->resolveBrand($request);
        $validated = $this->validateProduct($request);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('products', 'public')
            : null;

        try {
            $product = DB::transaction(function () use ($brand, $validated, $request, $imagePath): Product {
                $baseSlug = Str::slug($validated['name']);
                $slug = ($baseSlug !== '' ? $baseSlug : 'product').'-'.Str::lower(Str::random(6));

                $product = $brand->products()->create([
                    'category' => $validated['category'],
                    'name' => $validated['name'],
                    'slug' => $slug,
                    'description' => $validated['description'],
                    'price' => (int) $validated['price'],
                    'image_path' => $imagePath,
                    'fitness_types' => array_values($validated['fitness_types'] ?? []),
                    'is_published' => $request->boolean('is_published'),
                    'model_info' => $this->normalizeModelInfo($validated['model_info'] ?? null),
                ]);

                foreach ($validated['skus'] as $skuData) {
                    $product->skus()->create([
                        'sku_code' => trim($skuData['sku_code']),
                        'color_name' => trim($skuData['color_name']),
                        'color_code' => $skuData['color_code'],
                        'size' => trim($skuData['size']),
                        'stock' => (int) $skuData['stock'],
                    ]);
                }

                return $product;
            });
        } catch (Throwable $e) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }

        return redirect()
            ->route('brand.products.index')
            ->with('status', "「{$product->name}」を登録しました。");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        // バリデーション・ファイル保存より先に認可チェックを実行
        Gate::authorize('update', $product);

        $validated = $this->validateProduct($request, $product);

        $oldImagePath = $product->image_path;
        $newImagePath = $request->hasFile('image')
            ? $request->file('image')->store('products', 'public')
            : null;

        try {
            DB::transaction(function () use ($product, $validated, $request, $newImagePath): void {
                $updateData = [
                    'category' => $validated['category'],
                    'name' => $validated['name'],
                    'description' => $validated['description'],
                    'price' => (int) $validated['price'],
                    'fitness_types' => array_values($validated['fitness_types'] ?? []),
                    'is_published' => $request->boolean('is_published'),
                    'model_info' => $this->normalizeModelInfo($validated['model_info'] ?? null),
                ];

                if ($newImagePath !== null) {
                    $updateData['image_path'] = $newImagePath;
                }

                $product->update($updateData);

                // 先に送信されなかった既存SKUを削除し、(color_name, size) の再登録衝突を防ぐ
                $keptIds = collect($validated['skus'])
                    ->pluck('id')
                    ->filter(fn ($id): bool => $id !== null && $id !== '')
                    ->map(fn ($id): int => (int) $id)
                    ->values()
                    ->all();

                if ($keptIds === []) {
                    $product->skus()->delete();
                } else {
                    $product->skus()->whereNotIn('id', $keptIds)->delete();
                }

                foreach ($validated['skus'] as $skuData) {
                    $payload = [
                        'sku_code' => trim($skuData['sku_code']),
                        'color_name' => trim($skuData['color_name']),
                        'color_code' => $skuData['color_code'],
                        'size' => trim($skuData['size']),
                        'stock' => (int) $skuData['stock'],
                    ];

                    $skuId = isset($skuData['id']) && $skuData['id'] !== ''
                        ? (int) $skuData['id']
                        : null;

                    if ($skuId !== null) {
                        $product->skus()->whereKey($skuId)->update($payload);
                    } else {
                        $product->skus()->create($payload);
                    }
                }
            });
        } catch (Throwable $e) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }

        // トランザクション確定後に旧画像を削除（seed- ダミー画像は保護）
        if (
            $newImagePath !== null
            && $oldImagePath !== null
            && $oldImagePath !== $newImagePath
            && ! str_starts_with(basename($oldImagePath), 'seed-')
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('brand.products.index')
            ->with('status', "「{$product->name}」を更新しました。");
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $productName = $product->name;
        $product->delete();

        return redirect()
            ->route('brand.products.index')
            ->with('status', "「{$productName}」を削除しました。");
    }

    private function resolveBrand(Request $request): Brand
    {
        $brand = $request->user()->brand;
        abort_unless($brand !== null, 403, 'ブランドが紐づいていません。');

        return $brand;
    }

    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $ownedSkuIds = $product !== null
            ? $product->skus()->pluck('id')->all()
            : [];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(ProductCategory::class)],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string'],
            'fitness_types' => ['nullable', 'array'],
            'fitness_types.*' => [Rule::enum(FitnessType::class)], // ← 文字列のみから変更
            'model_info' => ['nullable', 'array'],
            'model_info.height' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'model_info.weight' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'model_info.body_type' => ['nullable', 'string', 'max:100'],
            'model_info.size' => ['nullable', 'string', 'max:20'],
            'model_info.comment' => ['nullable', 'string', 'max:500'],
            'is_published' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:2048'],
            'skus' => ['required', 'array', 'min:1'],
            'skus.*.color_name' => ['required', 'string', 'max:50'],
            'skus.*.color_code' => ['required', 'string', 'max:7', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'],
            'skus.*.size' => ['required', 'string', 'max:20'],
            'skus.*.stock' => ['required', 'integer', 'min:0'],
        ];

        foreach ((array) $request->input('skus', []) as $index => $skuInput) {
            if (! is_array($skuInput)) {
                continue;
            }

            $rawId = $skuInput['id'] ?? null;
            $skuId = (is_int($rawId) || is_string($rawId)) && ctype_digit((string) $rawId)
                ? (int) $rawId
                : null;

            // 更新対象の商品に属する SKU ID だけ unique の除外対象にし、他社SKUの情報漏えいも防ぐ
            $ignoreId = ($skuId !== null && in_array($skuId, $ownedSkuIds, true))
                ? $skuId
                : null;

            $rules["skus.{$index}.id"] = $product !== null
                ? ['nullable', 'integer', Rule::exists('product_skus', 'id')->where('product_id', $product->id)]
                : ['prohibited'];

            $rules["skus.{$index}.sku_code"] = [
                'required',
                'string',
                'max:64',
                'distinct',
                Rule::unique('product_skus', 'sku_code')->ignore($ignoreId),
            ];
        }

        $validator = Validator::make($request->all(), $rules, [
            'skus.*.color_code.regex' => 'カラーコードは #RGB または #RRGGBB 形式で入力してください。',
            'skus.*.sku_code.unique' => 'このSKUコードはすでに使用されています。',
            'skus.*.sku_code.distinct' => '同じSKUコードが重複しています。',
            'skus.*.id.exists' => '指定されたSKUはこの商品に属していません。',
            'skus.*.id.prohibited' => '新規登録時はSKU IDを指定できません。',
        ]);

        // 複数新規行の id=null/'' を誤検知しないよう、ID重複と (color_name, size) 重複は after フックで検証
        $validator->after(function ($validator) use ($request): void {
            $seenIds = [];
            $seenCombos = [];

            foreach ((array) $request->input('skus', []) as $index => $skuInput) {
                if (! is_array($skuInput)) {
                    continue;
                }

                $rawId = $skuInput['id'] ?? null;
                if ((is_int($rawId) || is_string($rawId)) && ctype_digit((string) $rawId)) {
                    $id = (int) $rawId;
                    if (isset($seenIds[$id])) {
                        $validator->errors()->add("skus.{$index}.id", '同じSKUが重複して送信されています。');
                    }
                    $seenIds[$id] = true;
                }

                $color = trim((string) ($skuInput['color_name'] ?? ''));
                $size = trim((string) ($skuInput['size'] ?? ''));
                if ($color === '' || $size === '') {
                    continue;
                }

                $comboKey = mb_strtolower($color).'|'.mb_strtolower($size);
                if (isset($seenCombos[$comboKey])) {
                    $validator->errors()->add(
                        "skus.{$index}.size",
                        "カラー「{$color}」とサイズ「{$size}」の組み合わせが重複しています。"
                    );
                }
                $seenCombos[$comboKey] = true;
            }
        });

        return $validator->validate();
    }

    private function normalizeModelInfo(mixed $modelInfo): ?array
    {
        if (! is_array($modelInfo)) {
            return null;
        }

        $filtered = array_filter(
            $modelInfo,
            fn ($value): bool => $value !== null && trim((string) $value) !== ''
        );

        return $filtered === [] ? null : $filtered;
    }
}
