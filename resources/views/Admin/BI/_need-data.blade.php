<div class="rounded-xl bg-surface-container-low p-5 text-center">
    <div class="text-title-sm text-on-surface mb-2">
        {{ $title ?? 'Data belum tersedia' }}
    </div>

    <p class="text-body-sm text-on-surface-variant">
        {{ $error ?: 'Data belum tersedia untuk ditampilkan. Lengkapi data transaksi terlebih dahulu.' }}
    </p>
</div>