<x-app-layout>
    <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">商品編集：{{ $product->name }}</h1>
        <form method="POST" action="{{ route('brand.products.update', $product) }}" enctype="multipart/form-data"
            class="bg-white p-6 rounded-lg border border-gray-200">
            @csrf
            @method('PUT')
            @include('brand.products._form')
            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('brand.products.index') }}"
                    class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700">キャンセル</a>
                <button type="submit"
                    class="px-6 py-2 bg-indigo-600 text-white rounded-md text-sm font-semibold hover:bg-indigo-700">更新する</button>
            </div>
        </form>
    </div>
</x-app-layout>
