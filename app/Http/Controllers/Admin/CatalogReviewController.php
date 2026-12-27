<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class CatalogReviewController extends Controller
{
    /** Katalog produk beserta ringkasan ulasannya. */
    public function index(Request $request)
    {
        $products = Product::query()
            ->withCount([
                'reviews',
                'reviews as belum_dibalas_count' => fn ($q) => $q->whereNull('balasan'),
            ])
            ->withAvg('reviews', 'rating')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->input('search') . '%'))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->orderByDesc('belum_dibalas_count')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('Admin.katalog.index', compact('products'));
    }

    /** Detail produk dan daftar ulasan untuk dibalas. */
    public function show(Product $product)
    {
        $product->load('variants.stocks');
        $reviews = $product->reviews()->with(['user', 'orderItem'])->latest()->get();

        return view('Admin.katalog.show', compact('product', 'reviews'));
    }

    /** Simpan atau ubah balasan toko. */
    public function reply(Request $request, Review $review)
    {
        $data = $request->validate(
            ['balasan' => 'required|string|max:1000'],
            ['balasan.required' => 'Balasan tidak boleh kosong.', 'balasan.max' => 'Balasan maksimal 1000 karakter.']
        );

        $review->update(['balasan' => $data['balasan'], 'dibalas_pada' => now()]);

        return back()->with('success', 'Balasan ulasan berhasil disimpan.');
    }
}
