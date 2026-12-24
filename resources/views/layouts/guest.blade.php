<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'ALL FIT TOWN') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-gray-900 antialiased">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 px-4 bg-gray-100">
        <div class="mb-6 text-center">
            <a href="{{ route('products.index') }}" class="inline-block">
                <span class="text-2xl font-extrabold tracking-tight text-gray-900">ALL FIT TOWN</span>
                <span class="block text-xs font-medium tracking-widest text-indigo-600 mt-1">FITNESS MULTI-BRAND
                    STORE</span>
            </a>
        </div>

        <div
            class="w-full sm:max-w-md px-6 py-6 bg-white border border-gray-200 shadow-sm overflow-hidden sm:rounded-lg">
            {{ $slot }}
        </div>

        <a href="{{ route('products.index') }}" class="mt-5 text-xs text-gray-500 hover:text-gray-800 hover:underline">
            ← 商品一覧へ戻る
        </a>
    </div>
</body>

</html>
