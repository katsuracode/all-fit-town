<x-guest-layout>
    <h1 class="text-lg font-bold text-gray-900 mb-3 text-center">パスワードをお忘れの方</h1>

    <p class="text-sm text-gray-600 mb-5 leading-relaxed">
        ご登録のメールアドレスを入力してください。パスワード再設定用のリンクをお送りします。
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="メールアドレス" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')"
                required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <button type="submit"
            class="w-full bg-gray-900 text-white py-2.5 rounded-md text-sm font-semibold hover:bg-gray-700 transition">
            再設定用リンクを送信する
        </button>
    </form>

    <p class="mt-5 text-center text-xs text-gray-500">
        <a href="{{ route('login') }}" class="hover:text-gray-900 hover:underline">← ログイン画面へ戻る</a>
    </p>
</x-guest-layout>
