<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // View Composer untuk layout pelanggan: badge jumlah item di keranjang & pesanan aktif
        View::composer('User.layout', function ($view) {
            $cartItemCount = 0;
            $activeOrderCount = 0;
            if (Auth::check()) {
                $cartItemCount = (int) CartItem::where('user_id', Auth::id())->sum('jumlah');
                $activeOrderCount = Order::where('user_id', Auth::id())->aktifPelanggan()->count();
            }
            $view->with('cartItemCount', $cartItemCount);
            $view->with('activeOrderCount', $activeOrderCount);
        });

        // View Composer untuk seluruh halaman admin (sidebar, notifikasi, beranda):
        // membagikan jumlah pesanan yang perlu ditangani admin tanpa query berulang per request.
        View::composer([
            'Admin.Partials.sidebar',
            'Admin.partials.sidebar',
            'Admin.Partials.order-notifications',
            'Admin.partials.order-notifications',
            'Admin.beranda-admin',
        ], function ($view) {
            $request = request();

            if (!$request->attributes->has('admin_pending_order_summary')) {
                $pendingOrdersCount = 0;
                $pendingOrderIds = [];

                if (Auth::check() && Auth::user()->role === 'admin') {
                    $pendingOrdersCount = Order::perluDitangani()->count();
                    $pendingOrderIds = Order::perluDitangani()
                        ->urutanPrioritasAdmin()
                        ->limit(10)
                        ->pluck('id')
                        ->all();
                }

                $request->attributes->set('admin_pending_order_summary', [
                    'count' => $pendingOrdersCount,
                    'ids'   => $pendingOrderIds,
                ]);
            }

            $summary = $request->attributes->get('admin_pending_order_summary');

            $view->with('pendingOrdersCount', $summary['count']);
            $view->with('pendingOrderIds', $summary['ids']);
        });
    }
}
