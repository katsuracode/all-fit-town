<nav class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <div class="flex items-center space-x-8">
                <a href="{{ route('products.index') }}" class="font-extrabold text-xl tracking-wider text-gray-900">
                    ALL FIT TOWN
                </a>
                <a href="{{ route('products.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                    アイテム一覧
                </a>
                @auth
                    @if (auth()->user()->isBrandManager())
                        <a href="{{ route('brand.dashboard') }}"
                            class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                            ダッシュボード
                        </a>
                        <a href="{{ route('brand.products.index') }}"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900">
                            商品管理（{{ auth()->user()->brand?->name }}）
                        </a>
                    @endif
                @endauth
            </div>

            <div class="flex items-center space-x-4 text-sm">
                @auth
                    @php
                        $cartCount = auth()->user()->cartItems()->sum('quantity');
                    @endphp
                    <a href="{{ route('cart.index') }}"
                        class="inline-flex items-center gap-1.5 text-gray-600 hover:text-gray-900 font-medium">
                        <span>カート</span>
                        @if ($cartCount > 0)
                            <span
                                class="bg-indigo-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">{{ $cartCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('orders.index') }}" class="text-gray-600 hover:text-gray-900 font-medium">
                        注文履歴
                    </a>
                    <span class="text-gray-600">
                        {{ auth()->user()->name }}
                        <span class="text-xs bg-gray-100 px-2 py-0.5 rounded">{{ auth()->user()->role->label() }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-gray-500 hover:text-gray-800">ログアウト</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900">ログイン</a>
                    <a href="{{ route('register') }}"
                        class="bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-gray-700">新規登録</a>
                @endauth
            </div>
        </div>
    </div>
</nav>
