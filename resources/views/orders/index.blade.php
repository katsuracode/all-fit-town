<x-app-layout>
    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">注文履歴</h1>

        @if ($orders->isEmpty())
            <div class="bg-white rounded-lg border border-gray-200 p-12 text-center">
                <p class="text-gray-500 mb-4">まだ注文履歴がありません。</p>
                <a href="{{ route('products.index') }}"
                    class="inline-block bg-gray-900 text-white px-5 py-2.5 rounded-md text-sm font-semibold hover:bg-gray-700">
                    商品一覧を見る
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <div class="bg-white rounded-lg border border-gray-200 p-5">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-100 text-sm">
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                                <div>
                                    <span class="text-xs text-gray-500 block">注文番号</span>
                                    <span
                                        class="font-mono font-semibold text-gray-900">{{ $order->order_number }}</span>
                                </div>
                                <div>
                                    <span class="text-xs text-gray-500 block">注文日時</span>
                                    <span class="text-gray-700">{{ $order->created_at->format('Y/m/d H:i') }}</span>
                                </div>
                                <div>
                                    <span
                                        class="text-xs text-gray-500 block">合計（{{ $order->total_quantity ?? 0 }}点）</span>
                                    <span
                                        class="font-bold text-gray-900">¥{{ number_format($order->total_amount) }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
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
                                <a href="{{ route('orders.show', $order) }}"
                                    class="text-xs font-semibold text-indigo-600 hover:underline">
                                    詳細を見る →
                                </a>
                            </div>
                        </div>

                        <ul class="mt-3 space-y-1.5 text-sm text-gray-700">
                            @foreach ($order->items as $item)
                                <li class="flex justify-between gap-2">
                                    <span class="truncate">
                                        <span
                                            class="text-xs font-semibold text-gray-500 mr-1">{{ $item->brand?->name }}</span>
                                        {{ $item->product_name }}
                                        <span class="text-xs text-gray-500">（{{ $item->color_name }} /
                                            {{ $item->size }} × {{ $item->quantity }}）</span>
                                    </span>
                                    <span
                                        class="font-medium whitespace-nowrap">¥{{ number_format($item->unit_price * $item->quantity) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
