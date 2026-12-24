<x-app-layout>
    <div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-4">
            <a href="{{ route('products.index') }}" class="text-sm text-gray-500 hover:text-gray-800">← 商品一覧へ戻る</a>
        </div>
        @if (session('error'))
            <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md text-sm">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-lg border border-gray-200 p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
            {{-- 商品画像 --}}
            <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden flex items-center justify-center">
                @if ($product->image_path)
                    <img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}"
                        class="w-full h-full object-cover">
                @else
                    <span class="text-gray-400">NO IMAGE</span>
                @endif
            </div>

            {{-- 商品情報・SKU在庫 --}}
            <div>
                <p class="text-sm font-bold text-indigo-600">{{ $product->brand->name }}</p>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $product->name }}</h1>
                <p class="text-2xl font-extrabold text-gray-900 mt-4">¥{{ number_format($product->price) }} <span
                        class="text-xs font-normal text-gray-500">税込</span></p>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span
                        class="text-xs bg-gray-800 text-white px-2.5 py-1 rounded">{{ $product->category->label() }}</span>
                    @foreach ($product->fitness_types ?? [] as $typeValue)
                        @if ($enum = \App\Enums\FitnessType::tryFrom($typeValue))
                            <span
                                class="text-xs bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded">{{ $enum->label() }}</span>
                        @endif
                    @endforeach
                </div>

                {{-- 着用モデル情報 --}}
                @if (!empty($product->model_info['height']))
                    <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4 text-sm">
                        <p class="font-bold text-gray-800 mb-1">モデル着用サイズ参考</p>
                        <p class="text-gray-700">
                            身長 {{ $product->model_info['height'] }}cm
                            @if (!empty($product->model_info['weight']))
                                / 体重 {{ $product->model_info['weight'] }}kg
                            @endif
                            @if (!empty($product->model_info['body_type']))
                                （{{ $product->model_info['body_type'] }}）
                            @endif
                            → <span
                                class="font-bold text-indigo-600">{{ $product->model_info['size'] ?? '-' }}サイズ着用</span>
                        </p>
                        @if (!empty($product->model_info['comment']))
                            <p class="text-xs text-gray-600 mt-1">{{ $product->model_info['comment'] }}</p>
                        @endif
                    </div>
                @endif

                {{-- カラー・サイズ別在庫一覧（カート機能は次のステップでここへ接続） --}}
                <div class="mt-6">
                    <h2 class="text-sm font-bold text-gray-900 mb-2">カラー・サイズを選択してカートに追加</h2>
                    <div class="divide-y divide-gray-200 border border-gray-200 rounded-lg">
                        @foreach ($product->skus as $sku)
                            <div class="p-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-4 h-4 rounded-full border border-gray-300"
                                        style="background-color: {{ $sku->color_code }}"></span>
                                    <span class="font-medium text-gray-900">{{ $sku->color_name }}</span>
                                    <span class="text-gray-400">/</span>
                                    <span class="font-bold text-gray-800">{{ $sku->size }}</span>
                                    @if ($sku->stock > 0)
                                        <span
                                            class="text-xs text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">残{{ $sku->stock }}</span>
                                    @endif
                                </div>

                                <div>
                                    @if ($sku->stock > 0)
                                        @auth
                                            <form method="POST" action="{{ route('cart.store') }}"
                                                class="flex items-center gap-2">
                                                @csrf
                                                <input type="hidden" name="product_sku_id" value="{{ $sku->id }}">
                                                <select name="quantity" aria-label="数量"
                                                    class="border-gray-300 rounded-md text-sm py-1 pl-2.5 pr-8 focus:border-indigo-500 focus:ring-indigo-500"
                                                    required>
                                                    @for ($i = 1; $i <= $sku->stock; $i++)
                                                        <option value="{{ $i }}">{{ $i }}</option>
                                                    @endfor
                                                </select>
                                                <button type="submit"
                                                    class="bg-gray-900 text-white px-3 py-1.5 rounded-md text-xs font-semibold hover:bg-gray-700">
                                                    カートに追加
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('login') }}"
                                                class="text-xs font-semibold text-indigo-600 hover:underline">
                                                ログインして購入
                                            </a>
                                        @endauth
                                    @else
                                        <span
                                            class="text-xs font-semibold text-gray-400 bg-gray-100 px-2.5 py-1 rounded">SOLD
                                            OUT</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h2 class="text-sm font-bold text-gray-900 mb-2">アイテム説明</h2>
                    <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed">{{ $product->description }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
