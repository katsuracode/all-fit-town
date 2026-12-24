<x-app-layout>
    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">ショッピングカート</h1>

        @if (session('status'))
            <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md text-sm">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($cartItems->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-12 text-center">
                <p class="text-gray-500 mb-4">カートに商品は入っていません。</p>
                <a href="{{ route('products.index') }}"
                    class="inline-block bg-gray-900 text-white px-5 py-2.5 rounded-md text-sm font-semibold hover:bg-gray-700">
                    商品一覧を見る
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- カート商品リスト --}}
                <div class="lg:col-span-2 bg-white rounded-lg border border-gray-200 divide-y divide-gray-200">
                    @foreach ($cartItems as $item)
                        @php
                            $sku = $item->productSku;
                            $product = $sku?->product;
                            $isAvailable = $product && $product->is_published;
                        @endphp

                        <div class="p-4 flex flex-col sm:flex-row gap-4">
                            <div
                                class="w-24 h-24 bg-gray-100 rounded overflow-hidden flex-shrink-0 flex items-center justify-center">
                                @if ($product?->image_path)
                                    <img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}"
                                        class="w-full h-full object-cover">
                                @else
                                    <span class="text-xs text-gray-400">NO IMG</span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                @if ($isAvailable)
                                    <p class="text-xs font-bold text-indigo-600">{{ $product->brand->name }}</p>
                                    <a href="{{ route('products.show', $product) }}"
                                        class="text-sm font-bold text-gray-900 hover:underline block mt-0.5">
                                        {{ $product->name }}
                                    </a>
                                @else
                                    <p class="text-sm font-bold text-gray-500">
                                        {{ $product?->name ?? '削除済みの商品' }}
                                    </p>
                                    <span
                                        class="inline-block mt-1 text-xs font-semibold text-red-700 bg-red-50 px-2 py-0.5 rounded">
                                        現在販売終了（カートから削除してください）
                                    </span>
                                @endif

                                @if ($sku)
                                    <div class="flex items-center gap-2 text-xs text-gray-600 mt-1.5">
                                        <span class="w-3 h-3 rounded-full border border-gray-300"
                                            style="background-color: {{ $sku->color_code }}"></span>
                                        <span>{{ $sku->color_name }} / {{ $sku->size }}</span>
                                    </div>
                                @endif

                                @if ($isAvailable && $item->quantity > $sku->stock)
                                    <p class="text-xs font-semibold text-red-600 mt-1">
                                        在庫不足です（現在の残り在庫：{{ $sku->stock }}点）
                                    </p>
                                @endif

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        @if ($isAvailable && $sku->stock > 0)
                                            <form method="POST" action="{{ route('cart.update', $item) }}"
                                                class="flex items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <select name="quantity" aria-label="数量" onchange="this.form.submit()"
                                                    class="border-gray-300 rounded text-xs py-1 pl-2.5 pr-8 focus:border-indigo-500 focus:ring-indigo-500"
                                                    required>
                                                    {{-- 在庫が後から減ってカート数量が在庫超過になった場合の表示ガード --}}
                                                    @if ((int) $item->quantity > $sku->stock)
                                                        <option value="" disabled selected>
                                                            {{ $item->quantity }}（在庫超過）</option>
                                                    @endif
                                                    @for ($i = 1; $i <= $sku->stock; $i++)
                                                        <option value="{{ $i }}"
                                                            @selected((int) $item->quantity === $i)>
                                                            {{ $i }}
                                                        </option>
                                                    @endfor
                                                </select>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-xs text-red-600 hover:underline">削除</button>
                                        </form>
                                    </div>

                                    @if ($isAvailable)
                                        <p class="text-sm font-bold text-gray-900">
                                            ¥{{ number_format($product->price * $item->quantity) }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- 合計・注文エリア --}}
                <aside class="bg-white rounded-lg border border-gray-200 p-5 h-fit">
                    <h2 class="text-sm font-bold text-gray-900 mb-4">ご注文内容</h2>
                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                        <span>商品点数</span>
                        <span>{{ $cartItems->sum('quantity') }} 点</span>
                    </div>
                    <div class="flex justify-between items-baseline border-t border-gray-200 pt-3 mt-3">
                        <span class="text-sm font-bold text-gray-900">合計（税込）</span>
                        <span class="text-xl font-extrabold text-gray-900">¥{{ number_format($totalAmount) }}</span>
                    </div>

                    @php
                        $canCheckout = $cartItems->every(function ($item): bool {
                            $sku = $item->productSku;
                            $product = $sku?->product;

                            return $product && $product->is_published && $item->quantity <= $sku->stock;
                        });
                    @endphp

                    @if ($canCheckout)
                        <a href="{{ route('orders.create') }}"
                            class="mt-5 block w-full text-center bg-gray-900 text-white py-2.5 rounded-md text-sm font-semibold hover:bg-gray-700">
                            レジへ進む
                        </a>
                    @else
                        <button type="button" disabled
                            class="mt-5 w-full bg-gray-300 text-gray-600 py-2.5 rounded-md text-sm font-semibold cursor-not-allowed">
                            内容を確認してください
                        </button>
                        <p class="mt-2 text-xs text-red-600">販売終了または在庫不足の商品があります。数量を変更・削除してください。</p>
                    @endif

                    <a href="{{ route('products.index') }}"
                        class="mt-3 block text-center text-xs text-gray-500 hover:text-gray-800 hover:underline">
                        ← 買い物を続ける
                    </a>
                </aside>
            </div>
        @endif
    </div>
</x-app-layout>
