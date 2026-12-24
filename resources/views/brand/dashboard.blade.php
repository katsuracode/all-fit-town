<x-app-layout>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
        {{-- ヘッダー --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold tracking-wider text-indigo-600 uppercase">{{ $brand->name }}</p>
                <h1 class="text-2xl font-bold text-gray-900">売上・注文ダッシュボード</h1>
                <p class="text-sm text-gray-500 mt-0.5">自社ブランド商品の売上状況と注文明細を確認できます</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('brand.products.index') }}"
                    class="px-4 py-2 border border-gray-300 bg-white rounded-md text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    商品一覧・編集
                </a>
                <a href="{{ route('brand.products.create') }}"
                    class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-semibold hover:bg-indigo-700">
                    ＋ 新規商品を登録
                </a>
            </div>
        </div>

        {{-- KPIカード（4枚） --}}
        <div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg border border-gray-200 p-5">
                    <p class="text-xs font-semibold text-gray-500">累計売上（税込）</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">¥{{ number_format($totalSales) }}</p>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 p-5">
                    <p class="text-xs font-semibold text-gray-500">今月の売上（{{ $currentMonthLabel }}）</p>
                    <p class="text-2xl font-extrabold text-indigo-600 mt-1">¥{{ number_format($monthlySales) }}</p>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 p-5">
                    <p class="text-xs font-semibold text-gray-500">累計販売点数</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ number_format($totalQuantity) }} <span
                            class="text-sm font-medium text-gray-500">点</span></p>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 p-5">
                    <p class="text-xs font-semibold text-gray-500">累計注文件数</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">{{ number_format($totalOrders) }} <span
                            class="text-sm font-medium text-gray-500">件</span></p>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">※ 売上・点数・件数は「注文確定」「発送済み」ステータスの自社明細のみ集計しています。</p>
        </div>

        {{-- 商品別売上 TOP5 --}}
        <section class="bg-white rounded-lg border border-gray-200 p-5">
            <h2 class="text-base font-bold text-gray-900 mb-4">商品別売上 TOP5</h2>

            @if ($topProducts->isEmpty())
                <p class="text-sm text-gray-500 py-4 text-center">まだ売上データがありません。</p>
            @else
                @php
                    $maxSales = max(1, (int) $topProducts->max('total_sales'));
                @endphp
                <div class="space-y-3">
                    @foreach ($topProducts as $index => $row)
                        @php
                            $rowSales = (int) $row->total_sales;
                            $rowQty = (int) $row->total_quantity;
                            $barPercent = (int) round(($rowSales / $maxSales) * 100);
                        @endphp
                        <div>
                            <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm mb-1">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span
                                        class="w-5 h-5 rounded-full bg-gray-900 text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="font-medium text-gray-900 truncate">{{ $row->product_name }}</span>
                                </div>
                                <div class="flex items-center gap-4 whitespace-nowrap text-xs sm:text-sm">
                                    <span class="text-gray-500">{{ number_format($rowQty) }}点</span>
                                    <span
                                        class="font-bold text-gray-900 w-24 text-right">¥{{ number_format($rowSales) }}</span>
                                </div>
                            </div>
                            <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $barPercent }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- 注文明細一覧（絞り込み付き） --}}
        <section class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <div class="p-5 border-b border-gray-200 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900">注文明細一覧</h2>
                    <p class="text-xs text-gray-500 mt-1">
                        表示条件の売上計（確定・発送済みのみ）：
                        <span class="font-bold text-gray-900">¥{{ number_format($filteredSales) }}</span>
                    </p>
                </div>

                <form method="GET" action="{{ route('brand.dashboard') }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="month" class="block text-xs font-semibold text-gray-600 mb-1">注文月</label>
                        <input id="month" type="month" name="month" value="{{ $selectedMonth }}"
                            class="border-gray-300 rounded-md text-sm py-1.5 px-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-gray-600 mb-1">ステータス</label>
                        <select id="status" name="status"
                            class="border-gray-300 rounded-md text-sm py-1.5 pl-2.5 pr-8 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">すべて</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit"
                        class="px-4 py-1.5 bg-gray-900 text-white rounded-md text-sm font-semibold hover:bg-gray-700">
                        絞り込む
                    </button>
                    @if ($selectedMonth !== '' || $selectedStatus !== '')
                        <a href="{{ route('brand.dashboard') }}"
                            class="px-3 py-1.5 border border-gray-300 rounded-md text-sm text-gray-600 hover:bg-gray-50">
                            解除
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600">注文番号 / 日時</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600">商品・SKU</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-600">お届け先名</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600">単価</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600">数量</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-600">小計</th>
                            <th class="px-4 py-3 text-center font-semibold text-gray-600">ステータス</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($orderItems as $item)
                            @php
                                $statusClass = match ($item->order->status) {
                                    \App\Enums\OrderStatus::Paid => 'bg-emerald-50 text-emerald-700',
                                    \App\Enums\OrderStatus::Shipped => 'bg-blue-50 text-blue-700',
                                    \App\Enums\OrderStatus::Pending => 'bg-amber-50 text-amber-700',
                                    \App\Enums\OrderStatus::Cancelled => 'bg-gray-100 text-gray-500',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-mono text-xs font-semibold text-gray-900">
                                        {{ $item->order->order_number }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $item->order->created_at->format('Y/m/d H:i') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900">{{ $item->product_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $item->color_name }} / {{ $item->size }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                    {{ $item->order->shipping_name }} 様
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-gray-700">
                                    ¥{{ number_format($item->unit_price) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-gray-700">
                                    {{ $item->quantity }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-bold text-gray-900">
                                    ¥{{ number_format($item->unit_price * $item->quantity) }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded {{ $statusClass }}">
                                        {{ $item->order->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-gray-500">
                                    条件に一致する注文明細はありません。
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orderItems->hasPages())
                <div class="p-4 border-t border-gray-200">
                    {{ $orderItems->links() }}
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
