<nav x-data="{ open: false }" class="bg-white border-b border-gray-200">
    @auth
        @php
            $cartCount = auth()->user()->cartItems()->sum('quantity');
        @endphp
    @endauth

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center gap-4">
            <a href="{{ route('products.index') }}"
                class="text-lg font-extrabold tracking-tight text-gray-900 whitespace-nowrap shrink-0">
                ALL FIT TOWN
            </a>

            {{-- デスクトップ用ナビゲーション --}}
            <div class="hidden md:flex items-center gap-5 text-sm">
                @auth
                    @if (auth()->user()->isBrandManager())
                        <a href="{{ route('brand.dashboard') }}"
                            class="text-indigo-600 hover:text-indigo-800 font-semibold whitespace-nowrap">
                            ダッシュボード
                        </a>
                        <a href="{{ route('brand.products.index') }}"
                            class="text-gray-600 hover:text-gray-900 font-medium whitespace-nowrap">
                            商品管理
                        </a>
                    @endif

                    <a href="{{ route('cart.index') }}"
                        class="inline-flex items-center gap-1.5 text-gray-600 hover:text-gray-900 font-medium whitespace-nowrap">
                        <span>カート</span>
                        @if ($cartCount > 0)
                            <span class="bg-indigo-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">
                                {{ $cartCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('orders.index') }}"
                        class="text-gray-600 hover:text-gray-900 font-medium whitespace-nowrap">
                        注文履歴
                    </a>

                    <div class="flex items-center gap-3 pl-5 border-l border-gray-200">
                        <div class="flex items-center gap-2 whitespace-nowrap">
                            <a href="{{ route('profile.edit') }}" class="text-gray-700 hover:text-gray-900 font-medium">
                                {{ auth()->user()->name }}
                            </a>
                            @if (auth()->user()->role)
                                <span class="text-xs font-medium bg-gray-100 text-gray-600 px-2 py-0.5 rounded">
                                    {{ auth()->user()->role->label() }}
                                </span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-gray-500 hover:text-gray-900 font-medium whitespace-nowrap">
                                ログアウト
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900 font-medium whitespace-nowrap">
                        ログイン
                    </a>
                    <a href="{{ route('register') }}"
                        class="bg-gray-900 text-white px-4 py-2 rounded-md font-semibold hover:bg-gray-700 transition whitespace-nowrap">
                        新規会員登録
                    </a>
                @endauth
            </div>

            {{-- スマホ用ハンバーガーボタン --}}
            <button type="button" @click="open = !open" aria-label="メニューを開閉"
                class="md:hidden p-2 rounded-md text-gray-600 hover:bg-gray-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path x-show="!open" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 12h16M4 18h16" />
                    <path x-show="open" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- スマホ開閉メニュー --}}
    <div x-show="open" x-transition class="md:hidden border-t border-gray-200 px-4 py-3 space-y-2 text-sm bg-white">
        @auth
            <div class="pb-2 mb-2 border-b border-gray-100 flex items-center gap-2">
                <a href="{{ route('profile.edit') }}" class="font-medium text-gray-800 hover:text-gray-900">
                    {{ auth()->user()->name }}
                </a>
                @if (auth()->user()->role)
                    <span class="text-xs font-medium bg-gray-100 text-gray-600 px-2 py-0.5 rounded">
                        {{ auth()->user()->role->label() }}
                    </span>
                @endif
            </div>

            @if (auth()->user()->isBrandManager())
                <a href="{{ route('brand.dashboard') }}" class="block py-1.5 font-semibold text-indigo-600">ダッシュボード</a>
                <a href="{{ route('brand.products.index') }}" class="block py-1.5 text-gray-700">商品管理</a>
            @endif

            <a href="{{ route('cart.index') }}" class="flex items-center justify-between py-1.5 text-gray-700">
                <span>カート</span>
                @if ($cartCount > 0)
                    <span class="bg-indigo-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">
                        {{ $cartCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('orders.index') }}" class="block py-1.5 text-gray-700">注文履歴</a>

            <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-gray-100">
                @csrf
                <button type="submit" class="w-full text-left py-1.5 text-gray-600">ログアウト</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="block py-1.5 text-gray-700">ログイン</a>
            <a href="{{ route('register') }}" class="block py-1.5 font-semibold text-indigo-600">新規会員登録</a>
        @endauth
    </div>
</nav>
