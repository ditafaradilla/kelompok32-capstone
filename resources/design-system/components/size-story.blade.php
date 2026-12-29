{{-- Pemilih ukuran: diklik, bukan digulir. Halaman tidak pernah tertahan. Tanpa JavaScript, semua ukuran tampil sebagai daftar. --}}
@props(['sizes'])
@php
    $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 1, ',', '.'), '0'), ',');
    $maxPanjang = max(1, (int) $sizes->max('panjang_cm'));
@endphp
@if($sizes->isNotEmpty())
<section id="size-story" class="mx-auto w-full max-w-[1280px] px-4 py-12 font-ui text-ui-foreground lg:px-8">
    <div class="glass space-y-8 rounded-ui-lg p-6 sm:p-10">
        <div class="space-y-2">
            <h2 class="text-3xl font-semibold sm:text-5xl">Tumbuh cepat, ukurannya ikut</h2>
            <p class="text-ui-body text-ui-secondary">Pilih ukuran untuk melihat rentang usia, berat, dan tingginya</p>
        </div>

        <div class="story-steps hidden flex-wrap gap-4" role="group" aria-label="Pilih ukuran">
            @foreach($sizes as $size)
                <button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="story-step neu h-12 min-w-16 cursor-pointer rounded-full px-4 text-ui-small font-bold tabular-nums text-ui-foreground aria-pressed:text-ui-primary">{{ $size->ukuran }}</button>
            @endforeach
        </div>

        <div class="grid grid-cols-1 items-center gap-8 md:grid-cols-2">
            <div class="neu-in flex h-72 items-center justify-center rounded-ui-lg lg:h-96" aria-hidden="true">
                <svg id="story-onesie" viewBox="0 0 200 240" class="h-[85%] w-auto" fill="none">
                    <path fill="#23456f" d="M70 12c6 16 54 16 60 0l34 12 28 44-28 18-12-16v92c0 14-8 24-20 30l-10 36H78l-10-36c-12-6-20-16-20-30V70L36 86 8 68l28-44 34-12Z"/>
                    <path stroke="#fff" stroke-width="2" stroke-dasharray="6 5" d="M71 22c10 16 48 16 58 0l30 10 22 36-16 10-17-22v106c0 11-7 19-18 24l-9 34H79l-9-34c-11-5-18-13-18-24V56L35 78 19 68l22-36 30-10Z"/>
                </svg>
            </div>

            <ul class="story-panels grid grid-cols-1 gap-4">
                @foreach($sizes as $size)
                    <li class="story-panel space-y-4" data-scale="{{ round(max(0.55, ($size->panjang_cm ?: $maxPanjang) / $maxPanjang), 3) }}">
                        <p class="font-display whitespace-nowrap text-5xl font-semibold tabular-nums lg:text-7xl">{{ $size->ukuran }}</p>
                        <dl class="grid grid-cols-2 gap-4 tabular-nums">
                            @foreach(array_filter([
                                'Usia' => $size->usia_min_bulan . '–' . $size->usia_maks_bulan . ' bulan',
                                'Berat' => $angka($size->berat_min) . '–' . $angka($size->berat_maks) . ' kg',
                                'Tinggi' => $angka($size->tinggi_min) . '–' . $angka($size->tinggi_maks) . ' cm',
                                'Baju (p × l)' => $size->panjang_cm && $size->lebar_cm ? $size->panjang_cm . ' × ' . $size->lebar_cm . ' cm' : null,
                            ]) as $label => $nilai)
                                <div class="neu rounded-ui p-4">
                                    <dt class="text-ui-meta text-ui-muted">{{ $label }}</dt>
                                    <dd class="text-lg font-bold">{{ $nilai }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <x-ui::button :href="route('produk.index', ['size' => $size->ukuran])">Belanja ukuran {{ $size->ukuran }}</x-ui::button>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

<style>
    .size-ready .story-steps { display: flex; }
    .size-ready .story-panels .story-panel { grid-area: 1 / 1; visibility: hidden; }
    .size-ready .story-panels .story-panel.is-active { visibility: visible; }
</style>
<script>
    (() => {
        const root = document.getElementById('size-story');
        const panels = [...root.querySelectorAll('.story-panel')];
        const steps = [...root.querySelectorAll('.story-step')];
        const onesie = root.querySelector('#story-onesie');
        const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
        const show = (i) => {
            panels.forEach((p, n) => p.classList.toggle('is-active', n === i));
            steps.forEach((s, n) => s.setAttribute('aria-pressed', n === i));
            onesie.style.transform = `scale(${panels[i].dataset.scale})`;
            if (window.gsap && !calm) gsap.fromTo(panels[i].children, { y: 16, opacity: 0 }, { y: 0, opacity: 1, duration: 0.45, ease: 'power3.out', stagger: 0.06 });
        };
        onesie.style.transition = calm ? 'none' : 'transform .5s cubic-bezier(.22,1,.36,1)';
        onesie.style.transformOrigin = 'center';
        root.classList.add('size-ready');
        steps.forEach((step, n) => step.addEventListener('click', () => show(n)));
        show(0);
    })();
</script>
@endif
