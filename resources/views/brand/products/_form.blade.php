@if ($errors->any())
    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6">
    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">商品名 <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}"
            class="w-full border-gray-300 rounded-md" required>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">カテゴリ <span class="text-red-500">*</span></label>
            <select name="category" class="w-full border-gray-300 rounded-md" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected(old('category', $product->category->value ?? '') === $category->value)>
                        {{ $category->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">税込価格（円） <span
                    class="text-red-500">*</span></label>
            <input type="number" name="price" value="{{ old('price', $product->price ?? '') }}" min="0"
                class="w-full border-gray-300 rounded-md" required>
        </div>
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">商品説明 <span class="text-red-500">*</span></label>
        <textarea name="description" rows="4" class="w-full border-gray-300 rounded-md" required>{{ old('description', $product->description ?? '') }}</textarea>
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-1">商品画像</label>
        <input type="file" name="image" accept="image/*" class="text-sm text-gray-600">
        @if (!empty($product?->image_path))
            <img src="{{ Storage::url($product->image_path) }}" class="mt-2 w-24 h-24 object-cover rounded border">
        @endif
    </div>

    <div>
        <label class="block text-sm font-bold text-gray-700 mb-2">対象フィットネス種目</label>
        <div class="flex flex-wrap gap-4">
            @php $selectedTypes = old('fitness_types', $product->fitness_types ?? []); @endphp
            @foreach ($fitnessTypes as $type)
                <label class="inline-flex items-center gap-1.5 text-sm">
                    <input type="checkbox" name="fitness_types[]" value="{{ $type->value }}"
                        @checked(in_array($type->value, $selectedTypes)) class="rounded border-gray-300">
                    {{ $type->label() }}
                </label>
            @endforeach
        </div>
    </div>

    {{-- モデル着用情報 --}}
    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
        <h3 class="text-sm font-bold text-gray-800 mb-3">モデル着用参考情報（任意）</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs text-gray-600">身長 (cm)</label>
                <input type="number" name="model_info[height]"
                    value="{{ old('model_info.height', $product->model_info['height'] ?? '') }}" placeholder="178"
                    class="w-full border-gray-300 rounded text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-600">体重 (kg)</label>
                <input type="number" name="model_info[weight]"
                    value="{{ old('model_info.weight', $product->model_info['weight'] ?? '') }}" placeholder="78"
                    class="w-full border-gray-300 rounded text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-600">体型</label>
                <input type="text" name="model_info[body_type]"
                    value="{{ old('model_info.body_type', $product->model_info['body_type'] ?? '') }}"
                    placeholder="筋肉質 / 標準" class="w-full border-gray-300 rounded text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-600">着用サイズ</label>
                <input type="text" name="model_info[size]"
                    value="{{ old('model_info.size', $product->model_info['size'] ?? '') }}" placeholder="L"
                    class="w-full border-gray-300 rounded text-sm">
            </div>
        </div>
        <div class="mt-2">
            <label class="block text-xs text-gray-600">着用感コメント</label>
            <input type="text" name="model_info[comment]"
                value="{{ old('model_info.comment', $product->model_info['comment'] ?? '') }}"
                placeholder="肩周りはジャストフィットです" class="w-full border-gray-300 rounded text-sm">
        </div>
    </div>

    {{-- SKU登録（Alpine.js） --}}
    <div x-data="{
        skus: {{ Js::from(old('skus', isset($product) ? $product->skus->toArray() : [['sku_code' => '', 'color_name' => 'ブラック', 'color_code' => '#111111', 'size' => 'M', 'stock' => 10]])) }}
    }" class="border border-gray-200 rounded-lg p-4">
        <h3 class="text-sm font-bold text-gray-800 mb-3">カラー・サイズ別在庫（SKU） <span class="text-red-500">*</span></h3>
        <template x-for="(sku, index) in skus" :key="index">
            <div class="flex flex-wrap gap-2 mb-2 items-center">
                <input type="hidden" :name="`skus[${index}][id]`" x-model="sku.id">
                <input type="text" :name="`skus[${index}][sku_code]`" x-model="sku.sku_code"
                    placeholder="SKUコード (例: IP-01-BLK-M)" class="border-gray-300 rounded text-sm w-44" required>
                <input type="text" :name="`skus[${index}][color_name]`" x-model="sku.color_name" placeholder="カラー名"
                    class="border-gray-300 rounded text-sm w-32" required>
                <input type="color" :name="`skus[${index}][color_code]`" x-model="sku.color_code"
                    class="h-9 w-10 border-gray-300 rounded">
                <input type="text" :name="`skus[${index}][size]`" x-model="sku.size" placeholder="サイズ"
                    class="border-gray-300 rounded text-sm w-24" required>
                <input type="number" :name="`skus[${index}][stock]`" x-model="sku.stock" placeholder="在庫"
                    class="border-gray-300 rounded text-sm w-24" min="0" required>
                <button type="button" @click="if(skus.length > 1) skus.splice(index, 1)"
                    class="text-red-600 text-xs hover:underline">削除</button>
            </div>
        </template>
        <button type="button"
            @click="skus.push({ sku_code: '', color_name: '', color_code: '#111111', size: 'L', stock: 0 })"
            class="mt-2 px-3 py-1.5 bg-gray-800 text-white text-xs rounded hover:bg-gray-700">
            ＋ SKUを追加
        </button>
    </div>

    <div>
        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $product->is_published ?? true))
                class="rounded border-gray-300">
            サイトに公開する
        </label>
    </div>
</div>
