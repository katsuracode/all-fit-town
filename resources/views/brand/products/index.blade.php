<x-app-layout>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ auth()->user()->brand->name }} 商品管理</h1>
                <p class="text-sm text-gray-500">自社ブランドの商品を登録・編集できます</p>
            </div>
            <a href="{{ route('brand.products.create') }}"
                class="bg-indigo-600 text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-indigo-700">
                ＋ 新規商品を登録
            </a>
        </div>

        @if (session('status'))
            <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-sm">
                {{ session('status') }}
            </div>
        @endif

        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">商品</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">カテゴリ</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-600">価格</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-600">総在庫</th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-600">公開状態</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-600">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($products as $product)
                        <tr>
                            <td class="px-4 py-3 flex items-center gap-3">
                                <div
                                    class="w-12 h-12 bg-gray-100 rounded overflow-hidden flex-shrink-0 flex items-center justify-center">
                                    @if ($product->image_path)
                                        <img src="{{ Storage::url($product->image_path) }}"
                                            class="w-full h-full object-cover">
                                    @else
                                        <span class="text-[10px] text-gray-400">NO IMG</span>
                                    @endif
                                </div>
                                <span class="font-medium text-gray-900">{{ $product->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $product->category->label() }}</td>
                            <td class="px-4 py-3 text-right font-semibold">¥{{ number_format($product->price) }}</td>
                            <td class="px-4 py-3 text-right">{{ $product->skus->sum('stock') }} 点</td>
                            <td class="px-4 py-3 text-center">
                                @if ($product->is_published)
                                    <span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded">公開中</span>
                                @else
                                    <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded">非公開</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('brand.products.edit', $product) }}"
                                    class="text-indigo-600 hover:underline font-medium">編集</a>
                                <form method="POST" action="{{ route('brand.products.destroy', $product) }}"
                                    class="inline" onsubmit="return confirm('本当に削除しますか？');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">削除</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">まだ商品が登録されていません。</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $products->links() }}</div>
    </div>
</x-app-layout>
