<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Pesanan #{{ $order->nomor_pesanan }} - Baby Corner</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px 16px;
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f3f4f6;
            color: #111827;
            font-size: 13px;
            line-height: 1.5;
        }

        .toolbar {
            max-width: 780px;
            margin: 0 auto 16px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
        }

        .btn-primary {
            background: #111827;
            border-color: #111827;
            color: #ffffff;
        }

        .nota-sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 32px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #111827;
        }

        .brand-name {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .brand-sub {
            margin: 2px 0 0 0;
            color: #4b5563;
            font-size: 12px;
        }

        .nota-title-block {
            text-align: right;
        }

        .nota-title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .nota-number {
            margin: 4px 0 0 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 14px;
            font-weight: 700;
        }

        .nota-date {
            margin: 2px 0 0 0;
            color: #4b5563;
            font-size: 12px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
            padding: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .meta-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            margin-bottom: 6px;
        }

        .meta-row {
            margin: 2px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th, td {
            padding: 10px 10px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f9fafb;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #374151;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .totals {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }

        .totals-box {
            width: 100%;
            max-width: 320px;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            color: #374151;
        }

        .totals-grand {
            display: flex;
            justify-content: space-between;
            padding: 10px 0 0 0;
            margin-top: 6px;
            border-top: 2px solid #111827;
            font-size: 15px;
            font-weight: 700;
            color: #111827;
        }

        .footer-note {
            margin-top: 28px;
            padding-top: 16px;
            border-top: 1px dashed #d1d5db;
            font-size: 11px;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        @media screen and (max-width: 560px) {
            body { padding: 12px 8px; font-size: 12px; }
            .toolbar { flex-wrap: wrap; }
            .nota-sheet { padding: 16px 12px; }
            .header, .footer-note { flex-direction: column; gap: 8px; }
            .nota-title-block { text-align: left; }
            .meta-grid { grid-template-columns: 1fr; }
            th, td { padding: 8px 3px; overflow-wrap: anywhere; }
            th { font-size: 9px; }
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                background: #ffffff;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .nota-sheet {
                border: none;
                border-radius: 0;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar no-print">
        <a href="{{ $backUrl }}" class="btn">
            &larr; Kembali ke Detail Pesanan
        </a>

        <button type="button" onclick="window.print()" class="btn btn-primary">
            Cetak Nota
        </button>
    </div>

    <div class="nota-sheet">
        <div class="header">
            <div>
                <h1 class="brand-name">Baby Corner</h1>
                <p class="brand-sub">Pakaian Bayi Katun Organik Bersertifikasi</p>
            </div>
            <div class="nota-title-block">
                <h2 class="nota-title">Nota Pesanan</h2>
                <p class="nota-number">#{{ $order->nomor_pesanan }}</p>
                <p class="nota-date">{{ $order->tanggal_pesanan->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
        </div>

        <div class="meta-grid">
            <div>
                <div class="meta-label">Informasi Pelanggan</div>
                <div class="meta-row"><strong>{{ $order->nama_penerima }}</strong></div>
                @if($order->user && $order->user->name !== $order->nama_penerima)
                    <div class="meta-row">Akun: {{ $order->user->name }}</div>
                @endif
                <div class="meta-row">Telp: {{ $order->telepon_penerima }}</div>
                <div class="meta-row">{{ $order->alamat_pengiriman }}</div>
            </div>

            <div>
                <div class="meta-label">Status &amp; Pembayaran</div>
                <div class="meta-row">Status Pesanan: <strong>{{ $order->status_label }}</strong></div>
                <div class="meta-row">Metode Pembayaran: <strong>{{ $order->payment?->metode_label ?? 'QRIS' }}</strong></div>
                <div class="meta-row">Status Pembayaran: <strong>{{ $order->payment?->status_label ?? 'Belum Bayar' }}</strong></div>
                @if($order->kurir && $order->nomor_resi)
                    <div class="meta-row">Pengiriman: {{ $order->kurir }} ({{ $order->nomor_resi }})</div>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 40%;">Produk</th>
                    <th style="width: 22%;">Ukuran / Varian</th>
                    <th class="text-center" style="width: 10%;">Jumlah</th>
                    <th class="text-right" style="width: 14%;">Harga</th>
                    <th class="text-right" style="width: 14%;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    @php
                        $ukuranText = $item->varian_label ?: ($item->variant?->ukuran ?? '-');
                    @endphp
                    <tr>
                        <td><strong>{{ $item->nama_produk }}</strong></td>
                        <td>{{ $ukuranText }}</td>
                        <td class="text-center">{{ $item->jumlah }}</td>
                        <td class="text-right">{{ rupiah($item->harga_satuan) }}</td>
                        <td class="text-right"><strong>{{ rupiah($item->subtotal) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-box">
                <div class="totals-row">
                    <span>Subtotal Produk</span>
                    <span>{{ rupiah($order->items->sum('subtotal')) }}</span>
                </div>
                <div class="totals-row">
                    <span>Ongkos Kirim</span>
                    <span>{{ rupiah($order->ongkir ?? 0) }}</span>
                </div>
                <div class="totals-grand">
                    <span>Total Pembayaran</span>
                    <span>{{ rupiah($order->total_harga) }}</span>
                </div>
            </div>
        </div>

        @if($order->catatan)
            <div style="margin-top: 16px; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 12px;">
                <strong>Catatan Pelanggan:</strong> {{ $order->catatan }}
            </div>
        @endif

        <div class="footer-note">
            <span>Terima kasih telah berbelanja di Baby Corner.</span>
            <span>Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }} WIB</span>
        </div>
    </div>

</body>
</html>

