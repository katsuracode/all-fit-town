<?php

namespace App\Http\Controllers\Brand;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $brand = $request->user()->brand;
        abort_unless($brand !== null, 403, 'ブランドが紐づいていません。');

        $countedStatuses = [OrderStatus::Paid, OrderStatus::Shipped];

        // 1. 売上集計対象（自社ブランド ＆ 注文確定・発送済み）の共通クエリ
        $salesBaseQuery = fn (bool $thisMonthOnly = false): Builder => OrderItem::query()
            ->where('order_items.brand_id', $brand->id)
            ->whereHas('order', function (Builder $q) use ($countedStatuses, $thisMonthOnly): void {
                $q->whereIn('status', $countedStatuses);

                if ($thisMonthOnly) {
                    $q->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
                }
            });

        // 2. KPI集計
        $totalSales = (int) $salesBaseQuery()->sum(DB::raw('order_items.unit_price * order_items.quantity'));
        $monthlySales = (int) $salesBaseQuery(thisMonthOnly: true)->sum(DB::raw('order_items.unit_price * order_items.quantity'));
        $totalQuantity = (int) $salesBaseQuery()->sum('order_items.quantity');
        $totalOrders = $salesBaseQuery()->distinct()->count('order_items.order_id');

        // 3. 商品別売上TOP5（PostgreSQLの厳格なGROUP BYに対応）
        $topProducts = $salesBaseQuery()
            ->leftJoin('product_skus', 'order_items.product_sku_id', '=', 'product_skus.id')
            ->leftJoin('products', 'product_skus.product_id', '=', 'products.id')
            ->selectRaw('COALESCE(MAX(products.name), MAX(order_items.product_name)) AS product_name')
            ->selectRaw('SUM(order_items.quantity) AS total_quantity')
            ->selectRaw('SUM(order_items.unit_price * order_items.quantity) AS total_sales')
            ->groupByRaw("product_skus.product_id, CASE WHEN product_skus.product_id IS NULL THEN order_items.product_name ELSE '' END")
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // 4. 注文明細一覧（ステータス・年月で絞り込み可能）
        $selectedStatus = $request->string('status')->toString();
        $selectedMonth = $request->string('month')->toString();

        $orderItemsQuery = OrderItem::query()
            ->where('brand_id', $brand->id)
            ->with(['order', 'productSku.product'])
            ->when(
                $selectedStatus !== '' && OrderStatus::tryFrom($selectedStatus) !== null,
                fn (Builder $q) => $q->whereHas(
                    'order',
                    fn (Builder $oq) => $oq->where('status', $selectedStatus)
                )
            )
            ->when(
                preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth) === 1,
                function (Builder $q) use ($selectedMonth): void {
                    // "!Y-m" で日を1日に固定し、31日実行時の翌月繰り越しを防止
                    $start = Carbon::createFromFormat('!Y-m', $selectedMonth)->startOfMonth();
                    $end = $start->copy()->endOfMonth();

                    $q->whereHas(
                        'order',
                        fn (Builder $oq) => $oq->whereBetween('created_at', [$start, $end])
                    );
                }
            );

        // 絞り込み条件内の売上計（cloneして一覧取得用クエリへの影響を防ぐ）
        $filteredSales = (int) (clone $orderItemsQuery)
            ->whereHas('order', fn (Builder $q) => $q->whereIn('status', $countedStatuses))
            ->sum(DB::raw('unit_price * quantity'));

        $orderItems = $orderItemsQuery
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('brand.dashboard', [
            'brand' => $brand,
            'totalSales' => $totalSales,
            'monthlySales' => $monthlySales,
            'totalQuantity' => $totalQuantity,
            'totalOrders' => $totalOrders,
            'topProducts' => $topProducts,
            'orderItems' => $orderItems,
            'filteredSales' => $filteredSales,
            'statuses' => OrderStatus::cases(),
            'selectedStatus' => $selectedStatus,
            'selectedMonth' => $selectedMonth,
            'currentMonthLabel' => now()->format('Y年n月'),
        ]);
    }
}
