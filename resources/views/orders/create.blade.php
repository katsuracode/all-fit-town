<x-app-layout>
    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-4">
            <a href="{{ route('cart.index') }}" class="text-sm text-gray-500 hover:text-gray-800">← カートへ戻る</a>
        </div>

        <h1 class="text-2xl font-bold text-gray-900 mb-6">お届け先入力・ご注文確認</h1>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- 左：配送先入力フォーム --}}
            <form method="POST" action="{{ route('orders.store') }}"
                class="lg:col-span-2 bg-white rounded-lg border border-gray-200 p-6 space-y-5">
                @csrf

                <h2 class="text-base font-bold text-gray-900 pb-2 border-b border-gray-200">お届け先情報</h2>

                <div>
                    <x-input-label for="shipping_name" value="お受取人氏名" />
                    <x-text-input id="shipping_name" name="shipping_name" type="text" class="mt-1 block w-full"
                        :value="old('shipping_name', auth()->user()->name)" required />
                    <x-input-error :messages="$errors->get('shipping_name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="shipping_postal_code" value="郵便番号" />
                    <x-text-input id="shipping_postal_code" name="shipping_postal_code" type="text"
                        class="mt-1 block w-48" placeholder="150-0001" maxlength="8" :value="old('shipping_postal_code')" required />
                    <p class="mt-1 text-xs text-gray-500">ハイフンあり・なしどちらでも入力できます（例：150-0001）</p>
                    <x-input-error :messages="$errors->get('shipping_postal_code')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="shipping_address" value="住所" />
                    <x-text-input id="shipping_address" name="shipping_address" type="text" class="mt-1 block w-full"
                        placeholder="東京都渋谷区神宮前1-2-3 ○○マンション101" :value="old('shipping_address')" required />
                    <x-input-error :messages="$errors->get('shipping_address')" class="mt-1" />
                </div>

                <div class="pt-4 border-t border-gray-200">
                    <p class="text-xs text-gray-500 mb-3">※ Stripe のテスト決済画面へ移動します（テスト用カード番号 `4242 4242 4242 4242`
                        で決済できます）。</p>
                    <button type="submit"
                        class="w-full bg-indigo-600 text-white py-3 rounded-md text-sm font-bold hover:bg-indigo-700">
                        ¥{{ number_format($totalAmount) }} をStripeで支払う
                    </button>
                </div>
            </form>

            {{-- 右：注文サマリー --}}
            <aside class="bg-white rounded-lg border border-gray-200 p-5 h-fit">
                <h2 class="text-sm font-bold text-gray-900 mb-4">ご注文商品（{{ $cartItems->sum('quantity') }}点）</h2>

                <div class="divide-y divide-gray-100 space-y-3">
                    @foreach ($cartItems as $item)
                        @php
                            $sku = $item->productSku;
                            $product = $sku->product;
                        @endphp
                        <div class="pt-3 first:pt-0 flex justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-indigo-600">{{ $product->brand->name }}</p>
                                <p class="font-medium text-gray-900 leading-snug">{{ $product->name }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $sku->color_name }} / {{ $sku->size }} ×
                                    {{ $item->quantity }}</p>
                            </div>
                            <p class="font-bold text-gray-900 whitespace-nowrap">
                                ¥{{ number_format($product->price * $item->quantity) }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between items-baseline border-t border-gray-200 pt-4 mt-4">
                    <span class="text-sm font-bold text-gray-900">合計（税込）</span>
                    <span class="text-xl font-extrabold text-gray-900">¥{{ number_format($totalAmount) }}</span>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
