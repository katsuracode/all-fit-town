<nav x-data="{ open: false }" class="bg-white border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
            <a href="{{ route('products.index') }}" class="text-lg font-extrabold tracking-tight text-gray-900">
                ALL FIT TOWN
            </a>

            {{-- デスクトップ用（既存の右側メニュー） --}}
            <div class="hidden md:flex items-center gap-5 text-sm">
                {{-- 既存のリンク群 --}}
            </div>

            {{-- スマホ用ハンバーガー --}}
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
            @if (auth()->user()->isBrandManager())
                <a href="{{ route('brand.dashboard') }}" class="block py-1.5 font-semibold text-indigo-600">ダッシュボード</a>
                <a href="{{ route('brand.products.index') }}" class="block py-1.5 text-gray-700">商品管理</a>
            @endif
            <a href="{{ route('cart.index') }}" class="block py-1.5 text-gray-700">カート</a>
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
