<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class DashboardStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()->hasRole(['Administrator', 'Sales User', 'Inventory User', 'Purchase User']);
    }

    protected function getStats(): array
    {
        $data = Cache::remember('dashboard.stats', now()->addMinutes(15), function () {
            $todaySales = SalesInvoice::where('status', 'confirmed')
                ->whereDate('date', today())
                ->sum('total');

            $todayPurchases = PurchaseInvoice::where('status', 'confirmed')
                ->whereDate('date', today())
                ->sum('total');

            $unpaidSalesCount = SalesInvoice::where('status', 'confirmed')
                ->where('due_amount', '>', 0)
                ->count();

            $lowStockCount = Product::where('is_active', true)
                ->where(function ($query) {
                    $query->whereRaw('COALESCE((SELECT SUM(quantity) FROM stock_movements WHERE product_id = products.id), 0) < products.min_stock_level');
                })->count();

            return [
                'todaySales' => $todaySales,
                'todayPurchases' => $todayPurchases,
                'unpaidSalesCount' => $unpaidSalesCount,
                'lowStockCount' => $lowStockCount,
            ];
        });

        return [
            Stat::make(__('Today\'s Sales'), number_format($data['todaySales'], 2))
                ->description(__('Confirmed sales today'))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make(__('Today\'s Purchases'), number_format($data['todayPurchases'], 2))
                ->description(__('Confirmed purchases today'))
                ->color('warning'),

            Stat::make(__('Unpaid Sales Invoices'), $data['unpaidSalesCount'])
                ->description(__('Confirmed but not fully paid'))
                ->color('danger'),

            Stat::make(__('Low Stock Products'), $data['lowStockCount'])
                ->description(__('Products below minimum stock level'))
                ->color('danger'),
        ];
    }
}
