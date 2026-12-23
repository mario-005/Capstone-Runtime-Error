<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CashFlowRequest;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMovement;
use App\RoleCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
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

        $lateOrders = (clone $ordersQuery)->late()->count();
        $onTimeOrders = (clone $ordersQuery)->where('order_status', 'HANDED_OVER')->whereColumn('handed_over_at', '<=', 'target_at')->count();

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
                'late_orders' => $lateOrders,
                'on_time_orders' => $onTimeOrders,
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

    /**
     * Money received minus operational expenses for a range of business days. Not an accounting profit statement.
     */
    public function cashFlow(CashFlowRequest $request): JsonResponse
    {
        if (! $request->user()->hasRole(RoleCode::OwnerAdmin)) {
            throw new AccessDeniedHttpException('Hanya pengelola yang dapat melihat arus kas.');
        }

        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $timezone = config('app.business_timezone');

        $incomeByMethod = Payment::query()
            ->where('paid_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc())
            ->where('paid_at', '<', Carbon::parse($to, $timezone)->addDay()->startOfDay()->utc())
            ->toBase()
            ->selectRaw('payment_method, SUM(amount) AS total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->map(fn (mixed $total): float => (float) $total);

        $expenseByCategory = Expense::query()
            ->whereBetween('expense_date', [$from, $to])
            ->toBase()
            ->selectRaw('category, SUM(amount) AS total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn (mixed $total): float => (float) $total);

        $income = round($incomeByMethod->sum(), 2);
        $expense = round($expenseByCategory->sum(), 2);

        return response()->json([
            'period' => ['from' => $from, 'to' => $to],
            'income' => ['total' => $income, 'by_method' => (object) $incomeByMethod->all()],
            'expense' => ['total' => $expense, 'by_category' => (object) $expenseByCategory->all()],
            'net' => round($income - $expense, 2),
        ]);
    }
}
