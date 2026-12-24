<x-mail::message>
    # ご注文ありがとうございます

    {{ $order->shipping_name }} 様

    この度は **ALL FIT TOWN** をご利用いただき、誠にありがとうございます。
    以下の内容でご注文を承りました。

    <x-mail::panel>
        **注文番号：** {{ $order->order_number }}
        **注文日時：** {{ $order->created_at->format('Y年m月d日 H:i') }}
        **ステータス：** {{ $order->status->label() }}
    </x-mail::panel>

    ## ご注文明細

    <x-mail::table>
        | 商品 | カラー / サイズ | 単価 | 数量 | 小計 |
        | :--- | :--- | ---: | ---: | ---: |
        @foreach ($order->items as $item)
            | {{ $item->brand?->name ? $item->brand->name . ' ' : '' }}{{ $item->product_name }} | {{ $item->color_name }}
            / {{ $item->size }} | ¥{{ number_format($item->unit_price) }} | {{ $item->quantity }} |
            ¥{{ number_format($item->unit_price * $item->quantity) }} |
        @endforeach
    </x-mail::table>

    **お支払い合計（税込）：¥{{ number_format($order->total_amount) }}**

    ## お届け先

    {{ $order->shipping_name }} 様
    〒{{ $order->shipping_postal_code }}
    {{ $order->shipping_address }}

    <x-mail::button :url="route('orders.show', $order)">
        注文詳細を確認する
    </x-mail::button>

    ※ 本メールはデモ環境（ALL FIT TOWN）からの自動送信メールです。

    よろしくお願いいたします。
    {{ config('app.name') }}
</x-mail::message>
