<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Cadangan bila penjadwal (schedule:work / cron) tidak berjalan:
 * cek pesanan kedaluwarsa saat website dibuka, paling sering sekali semenit.
 */
class CancelExpiredOrders
{
    public function handle(Request $request, Closure $next)
    {
        if (Cache::add('cek-pesanan-kedaluwarsa', true, 60)) {
            // Gagal mengecek tidak boleh membuat halaman ikut error
            try {
                Order::batalkanKedaluwarsa();
            } catch (\Exception $e) {
                report($e);
            }
        }

        return $next($request);
    }
}
