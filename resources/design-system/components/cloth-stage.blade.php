{{-- Panggung kain katun 3D. Satu kali per halaman. Foto diam bila WebGL tidak ada atau animasi dimatikan. --}}
@props(['still' => 'hero.jpg', 'alt' => 'Bayi duduk memakai baju hangat'])
        <div id="cloth-stage" {{ $attributes->class('relative w-full') }}>
            <img id="cloth-still" src="{{ asset('images/contoh/' . $still) }}" alt="{{ $alt }}"
                 class="absolute inset-0 h-full w-full rounded-ui-lg object-cover object-[center_60%] opacity-0">
            <noscript><img src="{{ asset('images/contoh/' . $still) }}" alt="{{ $alt }}" class="absolute inset-0 h-full w-full rounded-ui-lg object-cover"></noscript>
            <canvas id="cloth-canvas" aria-hidden="true" class="absolute inset-0 h-full w-full opacity-0 transition-opacity duration-300"></canvas>
        </div>

@push('scripts')
<link rel="modulepreload" href="https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.min.js">
<script type="module">
    const stage = document.getElementById('cloth-stage');
    const canvas = document.getElementById('cloth-canvas');
    const still = document.getElementById('cloth-still');

    const pakaiFoto = () => still.classList.remove('opacity-0');

    if (stage && matchMedia('(prefers-reduced-motion: reduce)').matches) {
        pakaiFoto();
    } else if (stage) {
        try {
            const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.min.js');
            const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
            renderer.setPixelRatio(Math.min(devicePixelRatio, 2));

            const scene = new THREE.Scene();
            const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 50);
            camera.position.set(0, 0, 9);

            const uniforms = { uTime: { value: 0 }, uPointer: { value: new THREE.Vector2() } };
            const material = new THREE.ShaderMaterial({
                uniforms,
                side: THREE.DoubleSide,
                vertexShader: `
                    uniform float uTime;
                    uniform vec2 uPointer;
                    varying vec2 vUv;
                    varying vec3 vPos;
                    void main() {
                        vUv = uv;
                        vec3 p = position;
                        // sisi kiri atas "dipegang", sisi lain lebih bebas bergoyang
                        float loose = 0.35 + 0.65 * (uv.x * 0.6 + (1.0 - uv.y) * 0.4);
                        p.z += loose * (0.42 * sin(p.x * 1.25 + uTime * 0.9)
                             + 0.22 * sin(p.y * 2.1 + p.x * 0.7 - uTime * 0.7)
                             + 0.07 * sin(p.x * 4.0 + p.y * 3.0 + uTime * 1.3));
                        p.z += 0.45 * exp(-3.0 * distance(uv, uPointer * 0.5 + 0.5)) ;
                        p.y += 0.08 * sin(p.x * 1.6 + uTime * 0.6) * loose;
                        vec4 mv = modelViewMatrix * vec4(p, 1.0);
                        vPos = mv.xyz;
                        gl_Position = projectionMatrix * mv;
                    }
                `,
                fragmentShader: `
                    varying vec2 vUv;
                    varying vec3 vPos;
                    void main() {
                        vec3 n = normalize(cross(dFdx(vPos), dFdy(vPos)));
                        if (!gl_FrontFacing) n = -n;
                        float light = clamp(dot(n, normalize(vec3(-0.45, 0.55, 0.7))), 0.0, 1.0);

                        vec2 t = vUv * vec2(360.0, 260.0);
                        float weave = 0.5 * sin(t.x * 3.14159) * sin(t.y * 3.14159);
                        float grain = fract(sin(dot(floor(t), vec2(12.9898, 78.233))) * 43758.5453);
                        // katun dicelup nila: satu warna, sedikit tidak rata seperti celupan asli
                        float celup = 0.5 + 0.5 * sin(vUv.x * 7.0 + sin(vUv.y * 5.0) * 1.6) * sin(vUv.y * 4.0 + 1.3);
                        vec3 cotton = mix(vec3(0.115, 0.235, 0.385), vec3(0.165, 0.310, 0.480), celup);
                        cotton += weave * 0.03 + (grain - 0.5) * 0.035;

                        // jahitan putus-putus di dekat tepi
                        vec2 e = min(vUv, 1.0 - vUv) * vec2(6.4, 4.6);
                        float edge = min(e.x, e.y);
                        float line = 1.0 - smoothstep(0.012, 0.024, abs(edge - 0.22));
                        float along = e.x < e.y ? vUv.y * 4.6 : vUv.x * 6.4;
                        line *= step(fract(along * 6.0), 0.6) * step(0.2, edge);
                        cotton = mix(cotton, vec3(0.93, 0.92, 0.89), line);

                        gl_FragColor = vec4(cotton * (0.68 + 0.5 * light), 1.0);
                    }
                `,
            });
            const cloth = new THREE.Mesh(new THREE.PlaneGeometry(6.4, 4.6, 140, 100), material);
            cloth.rotation.set(-0.18, -0.3, -0.06);
            scene.add(cloth);

            const resize = () => {
                const { clientWidth: w, clientHeight: h } = stage;
                renderer.setSize(w, h, false);
                camera.aspect = w / h;
                // jaga kain tetap muat di layar sempit
                const half = Math.tan(THREE.MathUtils.degToRad(17.5));
                camera.position.z = Math.max(5.4 / (2 * half), 7.0 / (2 * half * camera.aspect));
                camera.updateProjectionMatrix();
            };
            new ResizeObserver(resize).observe(stage);
            resize();

            const target = new THREE.Vector2();
            addEventListener('pointermove', (e) => {
                const r = stage.getBoundingClientRect();
                target.set(((e.clientX - r.left) / r.width) * 2 - 1, -(((e.clientY - r.top) / r.height) * 2 - 1));
            }, { passive: true });

            let visible = true;
            const clock = new THREE.Clock();
            const frame = () => {
                uniforms.uTime.value += Math.min(clock.getDelta(), 0.05);
                uniforms.uPointer.value.lerp(target, 0.05);
                renderer.render(scene, camera);
            };
            // berhenti saat hero tidak terlihat
            new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                renderer.setAnimationLoop(visible ? frame : null);
            }).observe(stage);

            frame();
            canvas.classList.remove('opacity-0');
        } catch (error) {
            console.warn('Kain 3D tidak dimuat, memakai foto diam.', error);
            pakaiFoto();
        }
    }
</script>
@endpush
