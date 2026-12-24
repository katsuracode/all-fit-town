<?php

namespace App\Http\Controllers;

use App\Enums\FitnessType;
use App\Enums\ProductCategory;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['keyword', 'brand', 'category', 'fitness_type']);

        $products = Product::query()->with('brand', 'skus')->published()->filter($filters)->latest()->paginate(12)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'brands' => Brand::orderBy('name')->get(),
            'categories' => ProductCategory::cases(),
            'fitnessTypes' => FitnessType::cases(),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_published, 404);

        $product->load(['brand', 'skus']);

        return view('products.show', compact('product'));

    }
}
