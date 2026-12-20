<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StockMovement;
use App\RoleCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ReportController extends Controller
{
    public function operations(): JsonResponse
    {
        $user = request()->user();
        if (! $user->hasAnyRole(RoleCode::cases())) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses ke laporan operasional.');
        }

        $from = request()->filled('from') ? request()->string('from')->toString() : now()->startOfMonth()->toISOString();
        $to = request()->filled('to') ? request()->string('to')->toString() : now()->endOfMonth()->toISOString();
        $orderType = request()->filled('order_type') ? strtoupper(request()->string('order_type')->trim()->toString()) : null;

        $ordersQuery = Order::query()->whereBetween('target_at', [$from, $to]);
        if ($orderType) {
            $ordersQuery->where('order_type', $orderType);
        }

        $totalOrders = (clone $ordersQuery)->count();
        $completedOrders = (clone $ordersQuery)->whereIn('order_status', ['READY', 'HANDED_OVER'])->count();
        $cancelledOrders = (clone $ordersQuery)->where('order_status', 'CANCELLED')->count();
        $inPreparationOrders = (clone $ordersQuery)->whereIn('order_status', ['IN_PREPARATION', 'PARTIALLY_FULFILLED'])->count();

        // Revenue calculation from non-cancelled orders
        $orderIds = (clone $ordersQuery)->where('order_status', '!=', 'CANCELLED')->pluck('id');
        $totalRevenue = DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->whereNotNull('unit_price')
            ->sum(DB::raw('quantity * unit_price'));

        // By order type breakdown
        $directOrders = (clone $ordersQuery)->where('order_type', 'DIRECT')->count();
        $cateringOrders = (clone $ordersQuery)->where('order_type', 'CATERING')->count();

        // Material movements breakdown within date range
        $movementsQuery = StockMovement::query()
            ->with(['ingredient.baseUnit'])
            ->whereBetween('created_at', [$from, $to]);

        $materialUsageSummary = (clone $movementsQuery)
            ->where('movement_type', 'USAGE')
            ->select('ingredient_id', DB::raw('SUM(quantity) as total_quantity'))
            ->groupBy('ingredient_id')
            ->with('ingredient.baseUnit')
            ->get()
            ->map(fn ($m): array => [
                'ingredient_id' => $m->ingredient_id,
                'ingredient_name' => $m->ingredient?->name,
                'base_unit' => $m->ingredient?->baseUnit?->code,
                'total_quantity' => (float) $m->total_quantity,
            ]);

        $materialWasteSummary = (clone $movementsQuery)
            ->where('movement_type', 'WASTE')
            ->select('ingredient_id', DB::raw('SUM(quantity) as total_quantity'))
            ->groupBy('ingredient_id')
            ->with('ingredient.baseUnit')
            ->get()
            ->map(fn ($m): array => [
                'ingredient_id' => $m->ingredient_id,
                'ingredient_name' => $m->ingredient?->name,
                'base_unit' => $m->ingredient?->baseUnit?->code,
                'total_quantity' => (float) $m->total_quantity,
            ]);

        return response()->json([
            'period' => [
                'from' => $from,
                'to' => $to,
            ],
            'kpi' => [
                'total_orders' => $totalOrders,
                'completed_orders' => $completedOrders,
                'cancelled_orders' => $cancelledOrders,
                'in_preparation_orders' => $inPreparationOrders,
                'total_revenue' => (float) $totalRevenue,
            ],
            'distribution' => [
                'direct_orders' => $directOrders,
                'catering_orders' => $cateringOrders,
            ],
            'materials' => [
                'usage' => $materialUsageSummary,
                'waste' => $materialWasteSummary,
            ],
        ]);
    }
}
