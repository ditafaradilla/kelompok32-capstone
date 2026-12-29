<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type', // 'toko' atau 'gudang'
        'address',
    ];

    public function stocks()
    {
        return $this->hasMany(ProductStock::class);
    }

    public function variants()
    {
        return $this->belongsToMany(ProductVariant::class, 'product_stocks', 'location_id', 'product_variant_id')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'target_location_id');
    }

    public static function ensureManagedStockLocations()
    {
        $cadangan = static::where('code', 'CAD-01')->first();
        $legacyCadangan = static::where('code', 'EVT-01')->first();

        if (! $cadangan && $legacyCadangan) {
            $legacyCadangan->update([
                'code' => 'CAD-01',
                'name' => 'Stok Cadangan',
                'type' => 'toko',
                'address' => 'Stok cadangan usaha.',
            ]);
            $cadangan = $legacyCadangan;
        } else {
            $cadangan = static::updateOrCreate(
            ['code' => 'CAD-01'],
            [
                'name' => 'Stok Cadangan',
                'type' => 'toko',
                'address' => 'Stok cadangan usaha.',
            ]
            );

            if ($legacyCadangan) {
                foreach ($legacyCadangan->stocks as $stock) {
                    $target = ProductStock::where('product_variant_id', $stock->product_variant_id)
                        ->where('location_id', $cadangan->id)
                        ->first();
                    if ($target) {
                        $target->increment('quantity', $stock->quantity);
                    } else {
                        ProductStock::create([
                            'product_variant_id' => $stock->product_variant_id,
                            'location_id' => $cadangan->id,
                            'quantity' => $stock->quantity,
                        ]);
                    }
                }
                $legacyCadangan->delete();
            }
        }

        $website = static::where('code', 'WEB-01')->first();
        $legacyWebsite = static::where('code', 'TKO-01')->first();

        if (! $website && $legacyWebsite) {
            $legacyWebsite->update([
                'code' => 'WEB-01',
                'name' => 'Stok Website',
                'type' => 'toko',
                'address' => 'Stok toko utama untuk penjualan website.',
            ]);
            $website = $legacyWebsite;
        } else {
            if ($website) {
                $website->update([
                    'name' => 'Stok Website',
                    'type' => 'toko',
                    'address' => 'Stok toko utama untuk penjualan website.',
                ]);
            } else {
                $website = static::create([
                    'code' => 'WEB-01',
                    'name' => 'Stok Website',
                    'type' => 'toko',
                    'address' => 'Stok toko utama untuk penjualan website.',
                ]);
            }

            if ($legacyWebsite) {
                foreach ($legacyWebsite->stocks as $stock) {
                    $target = ProductStock::where('product_variant_id', $stock->product_variant_id)
                        ->where('location_id', $website->id)
                        ->first();
                    if ($target) {
                        $target->increment('quantity', $stock->quantity);
                    } else {
                        ProductStock::create([
                            'product_variant_id' => $stock->product_variant_id,
                            'location_id' => $website->id,
                            'quantity' => $stock->quantity,
                        ]);
                    }
                }
                $legacyWebsite->delete();
            }
        }

        return static::whereIn('code', ['CAD-01', 'WEB-01'])->orderByRaw("CASE WHEN code = 'CAD-01' THEN 0 ELSE 1 END")->get();
    }
}
