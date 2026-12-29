{{-- Grafik Chart.js terbentuk saat terlihat di layar, dan diulang setelah keluar layar. Sertakan sesudah grafik dibuat. --}}
<script>
    window.addEventListener('load', () => {
        if (!window.Chart || window.grafikScrollAktif || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        window.grafikScrollAktif = true;

        Object.values(Chart.instances).forEach((grafik) => {
            let tampil = false;
            grafik.options.animation = { duration: 1200, easing: 'easeOutQuart' };

            const sembunyikan = () => { tampil = false; grafik.stop(); grafik.reset(); grafik.draw(); };
            const munculkan = () => { tampil = true; grafik.reset(); grafik.update(); };
            sembunyikan();

            new IntersectionObserver(([e]) => {
                if (e.intersectionRatio >= 0.35 && !tampil) munculkan();
                else if (!e.isIntersecting && tampil) sembunyikan();
            }, { threshold: [0, 0.35] }).observe(grafik.canvas);

            // Mentok di atas: grafik yang baru terlihat sedikit ikut diulang
            addEventListener('scroll', () => {
                if (scrollY < 5 && tampil && grafik.canvas.getBoundingClientRect().top > innerHeight * 0.65) sembunyikan();
            }, { passive: true });
        });
    });
</script>
