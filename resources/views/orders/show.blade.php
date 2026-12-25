<x-app-layout>
    <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        @if (session('status'))
            <div
                class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        <div class="mb-4 flex items-center justify-between">
            <a href="{{ route('orders.index') }}" class="text-sm text-gray-500 hover:text-gray-800">← 注文履歴一覧へ戻る</a>
            <a href="{{ route('products.index') }}" class="text-sm text-indigo-600 hover:underline">買い物を続ける</a>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 p-6 md:p-8 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-gray-200">
                <div>
                    <p class="text-xs text-gray-500">注文番号</p>
                    <h1 class="text-xl font-mono font-bold text-gray-900 mt-0.5">{{ $order->order_number }}</h1>
                    <p class="text-xs text-gray-500 mt-1">注文日時：{{ $order->created_at->format('Y年m月d日 H:i') }}</p>
                    @if ($order->stripe_payment_intent_id)
                        <p class="text-xs font-mono text-gray-400 mt-0.5">決済ID：{{ $order->stripe_payment_intent_id }}
                        </p>
                    @endif
                </div>
                @php
                    $statusClass = match ($order->status) {
                        \App\Enums\OrderStatus::Paid => 'bg-emerald-50 text-emerald-700',
                        \App\Enums\OrderStatus::Shipped => 'bg-blue-50 text-blue-700',
                        \App\Enums\OrderStatus::Pending => 'bg-amber-50 text-amber-700',
                        \App\Enums\OrderStatus::Cancelled => 'bg-gray-100 text-gray-500',
                    };
                @endphp
                <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $statusClass }}">
                    {{ $order->status->label() }}
                </span>

                @if ($order->status === \App\Enums\OrderStatus::Pending)
                    <form method="POST" action="{{ route('orders.cancel.manual', $order) }}"
                        onsubmit="return confirm('この注文をキャンセルし、確保した在庫を戻しますか？');">
                        @csrf
                        <button type="submit" class="mt-3 text-xs font-semibold text-red-600 hover:underline">
                            この注文をキャンセルする
                        </button>
                    </form>
                @endif
            </div>

            {{-- お届け先 --}}
            <div class="bg-gray-50 rounded-lg p-4 text-sm">
                <h2 class="font-bold text-gray-800 mb-1.5">お届け先</h2>
                <p class="text-gray-700">{{ $order->shipping_name }} 様</p>
                <p class="text-gray-700">〒{{ $order->shipping_postal_code }}</p>
                <p class="text-gray-700">{{ $order->shipping_address }}</p>
            </div>

            {{-- ご注文明細（スナップショット） --}}
            <div>
                <h2 class="text-sm font-bold text-gray-900 mb-3">ご注文明細</h2>
                <div class="border border-gray-200 rounded-lg divide-y divide-gray-200">
                    @foreach ($order->items as $item)
                        @php
                            $liveProduct = $item->productSku?->product;
                        @endphp
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div>
                                <p class="text-xs font-bold text-indigo-600">{{ $item->brand?->name }}</p>
                                @if ($liveProduct && $liveProduct->is_published)
                                    <a href="{{ route('products.show', $liveProduct) }}"
                                        class="font-semibold text-gray-900 hover:underline">
                                        {{ $item->product_name }}
                                    </a>
                                @else
                                    <p class="font-semibold text-gray-900">{{ $item->product_name }}</p>
                                @endif
                                <p class="text-xs text-gray-500 mt-0.5">
                                    {{ $item->color_name }} / {{ $item->size }} ｜ 単価
                                    ¥{{ number_format($item->unit_price) }} × {{ $item->quantity }}点
                                </p>
                            </div>
                            <p class="font-bold text-gray-900">
                                ¥{{ number_format($item->unit_price * $item->quantity) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-between items-baseline pt-4 border-t border-gray-200">
                <span class="text-base font-bold text-gray-900">お支払い合計（税込）</span>
                <span class="text-2xl font-extrabold text-gray-900">¥{{ number_format($order->total_amount) }}</span>
            </div>
        </div>
    </div>
</x-app-layout>
