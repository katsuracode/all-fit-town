<x-guest-layout>
    <div x-data="{ email: @js(old('email', '')), password: '' }">
        <h1 class="text-lg font-bold text-gray-900 mb-5 text-center">ログイン</h1>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <x-input-label for="email" value="メールアドレス" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" x-model="email"
                    required autofocus autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" value="パスワード" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password"
                    x-model="password" required autocomplete="current-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="flex items-center justify-between text-sm">
                <label for="remember_me" class="inline-flex items-center">
                    <input id="remember_me" type="checkbox"
                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                    <span class="ms-2 text-gray-600">ログイン状態を保持する</span>
                </label>

                @if (Route::has('password.request'))
                    <a class="text-xs text-gray-500 hover:text-gray-900 underline"
                        href="{{ route('password.request') }}">
                        パスワードをお忘れの方
                    </a>
                @endif
            </div>

            <button type="submit"
                class="w-full bg-gray-900 text-white py-2.5 rounded-md text-sm font-semibold hover:bg-gray-700 transition">
                ログイン
            </button>
        </form>

        @if (Route::has('register'))
            <p class="mt-5 text-center text-xs text-gray-500">
                アカウントをお持ちでない方は
                <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:underline">新規会員登録</a>
            </p>
        @endif

        @if (app()->environment('local') || config('app.show_demo_accounts'))
            <div class="mt-6 pt-5 border-t border-gray-200">
                <p class="text-xs font-semibold text-gray-500 mb-2">デモ用アカウント（クリックで自動入力 / PW: password）</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="email = 'customer@example.com'; password = 'password'"
                        class="text-left px-2.5 py-2 border border-gray-200 rounded-md hover:bg-gray-50 text-xs">
                        <span class="font-bold text-gray-800 block">一般購入者</span>
                        <span class="text-gray-500 truncate block">customer@example.com</span>
                    </button>
                    <button type="button" @click="email = 'vanquish@example.com'; password = 'password'"
                        class="text-left px-2.5 py-2 border border-gray-200 rounded-md hover:bg-gray-50 text-xs">
                        <span class="font-bold text-indigo-600 block">VANQUISH 担当</span>
                        <span class="text-gray-500 truncate block">vanquish@example.com</span>
                    </button>
                    <button type="button" @click="email = 'nike@example.com'; password = 'password'"
                        class="text-left px-2.5 py-2 border border-gray-200 rounded-md hover:bg-gray-50 text-xs">
                        <span class="font-bold text-indigo-600 block">Nike 担当</span>
                        <span class="text-gray-500 truncate block">nike@example.com</span>
                    </button>
                    <button type="button" @click="email = 'venum@example.com'; password = 'password'"
                        class="text-left px-2.5 py-2 border border-gray-200 rounded-md hover:bg-gray-50 text-xs">
                        <span class="font-bold text-indigo-600 block">Venum 担当</span>
                        <span class="text-gray-500 truncate block">venum@example.com</span>
                    </button>
                </div>
            </div>
        @endif
    </div>
</x-guest-layout>
