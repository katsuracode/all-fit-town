<x-app-layout>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            {{-- 左サイド：絞り込み検索 --}}
            <aside class="bg-white p-5 rounded-lg shadow-sm border border-gray-200 h-fit">
                <h2 class="font-bold text-gray-900 mb-4">絞り込み検索</h2>
                <form method="GET" action="{{ route('products.index') }}" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">キーワード</label>
                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="商品名で検索"
                            class="w-full border-gray-300 rounded-md text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">ブランド</label>
                        <select name="brand" class="w-full border-gray-300 rounded-md text-sm">
                            <option value="">すべてのブランド</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->slug }}" @selected(($filters['brand'] ?? '') === $brand->slug)>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">カテゴリ</label>
                        <select name="category" class="w-full border-gray-300 rounded-md text-sm">
                            <option value="">すべて</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">フィットネス種目</label>
                        <select name="fitness_type" class="w-full border-gray-300 rounded-md text-sm">
                            <option value="">すべて</option>
                            @foreach ($fitnessTypes as $type)
                                <option value="{{ $type->value }}" @selected(($filters['fitness_type'] ?? '') === $type->value)>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit"
                            class="flex-1 bg-gray-900 text-white py-2 rounded-md text-sm font-semibold hover:bg-gray-700">
                            検索する
                        </button>
                        <a href="{{ route('products.index') }}"
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">
                            解除
                        </a>
                    </div>
                </form>
            </aside>

            {{-- 右メイン：商品グリッド --}}
            <main class="md:col-span-3">
                <div class="flex justify-between items-center mb-4">
                    <p class="text-sm text-gray-600">全 <span
                            class="font-bold text-gray-900">{{ $products->total() }}</span> 件</p>
                </div>

                @if ($products->isEmpty())
                    <div class="bg-white p-12 text-center rounded-lg border border-gray-200 text-gray-500">
                        条件に一致する商品が見つかりませんでした。
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($products as $product)
                            <a href="{{ route('products.show', $product) }}"
                                class="group bg-white rounded-lg border border-gray-200 overflow-hidden hover:shadow-md transition">
                                <div class="aspect-square bg-gray-100 flex items-center justify-center overflow-hidden">
                                    @if ($product->image_path)
                                        <img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}"
                                            class="w-full h-full object-cover group-hover:scale-105 transition">
                                    @else
                                        <span class="text-gray-400 text-sm">NO IMAGE</span>
                                    @endif
                                </div>
                                <div class="p-4">
                                    <p class="text-xs font-bold text-indigo-600 tracking-wide">
                                        {{ $product->brand->name }}</p>
                                    <h3 class="text-sm font-semibold text-gray-900 mt-1 line-clamp-2">
                                        {{ $product->name }}</h3>
                                    <p class="text-base font-bold text-gray-900 mt-2">
                                        ¥{{ number_format($product->price) }} <span
                                            class="text-xs font-normal text-gray-500">税込</span></p>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($product->fitness_types ?? [] as $typeValue)
                                            @if ($enum = \App\Enums\FitnessType::tryFrom($typeValue))
                                                <span
                                                    class="text-[11px] bg-gray-100 text-gray-700 px-2 py-0.5 rounded">{{ $enum->label() }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $products->links() }}
                    </div>
                @endif
            </main>
        </div>
    </div>
</x-app-layout>
