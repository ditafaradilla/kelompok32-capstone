{{-- GSAP: animasi masuk, kartu berurutan, miring halus, dan jahitan. Tidak ada bagian yang menahan scroll. --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>
<script>
(() => {
    if (!window.gsap || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    gsap.registerPlugin(ScrollTrigger);

    gsap.from('[data-hero]', { y: 24, opacity: 0, duration: 0.7, ease: 'power3.out', stagger: 0.09, clearProps: 'all' });

    gsap.utils.toArray('[data-count]').forEach((el) => {
        const angka = { n: 0 };
        gsap.to(angka, { n: Number(el.dataset.count), duration: 0.9, ease: 'power2.out', onUpdate: () => el.textContent = Math.round(angka.n) });
    });

    gsap.utils.toArray('[data-stitch]').forEach((line) => {
        gsap.fromTo(line, { clipPath: 'inset(0 100% 0 0)' }, {
            clipPath: 'inset(0 0% 0 0)', ease: 'none',
            scrollTrigger: { trigger: line, start: 'top 90%', end: 'top 45%', scrub: true },
        });
    });

    // kartu produk muncul berurutan saat terlihat, sekali saja
    const cards = gsap.utils.toArray('[data-cards] > a');
    if (cards.length) {
        gsap.set(cards, { opacity: 0, y: 28 });
        ScrollTrigger.batch(cards, { start: 'top 92%', once: true, onEnter: (batch) => gsap.to(batch, { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, clearProps: 'transform' }) });
    }

    // kartu miring halus mengikuti kursor (hanya perangkat dengan mouse)
    if (matchMedia('(pointer: fine)').matches) {
        gsap.utils.toArray('[data-tilt]').forEach((el) => {
            gsap.set(el, { transformPerspective: 800 });
            const rx = gsap.quickTo(el, 'rotationX', { duration: 0.4, ease: 'power3.out' });
            const ry = gsap.quickTo(el, 'rotationY', { duration: 0.4, ease: 'power3.out' });
            el.addEventListener('pointermove', (e) => {
                const r = el.getBoundingClientRect();
                ry(((e.clientX - r.left) / r.width - 0.5) * 6);
                rx(-((e.clientY - r.top) / r.height - 0.5) * 6);
            });
            el.addEventListener('pointerleave', () => { rx(0); ry(0); });
        });
    }
})();
</script>
@endpush
