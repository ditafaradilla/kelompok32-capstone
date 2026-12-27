<x-ui::auth-shell title="Daftar" heading="Buat akun" sub="Simpan data si kecil dan dapatkan saran ukuran" mode="daftar">
    <form method="POST" action="{{ Route::has('register') ? route('register') : '#' }}" class="mt-4 space-y-3">
        @csrf
        <x-ui::field label="Nama" name="name" icon="person" value="{{ old('name') }}" placeholder="Nama kamu" autocomplete="name" required autofocus />
        <x-ui::field label="Email" name="email" icon="mail" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required />
        <x-ui::field label="Nomor telepon" name="phone" icon="call" type="tel" value="{{ old('phone') }}" placeholder="08xx-xxxx-xxxx" autocomplete="tel" required />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui::field label="Password" name="password" icon="lock" type="password" placeholder="Min. 8 karakter" minlength="8" autocomplete="new-password" required />
            <x-ui::field label="Ulangi password" name="password_confirmation" icon="lock" type="password" placeholder="Ketik lagi" minlength="8" autocomplete="new-password" required />
        </div>

        <label class="flex items-start gap-2 text-ui-small text-ui-secondary">
            <input type="checkbox" id="terms" name="terms" required class="mt-0.5 h-4 w-4 shrink-0 rounded accent-[#23456f]">
            Saya setuju dengan Syarat Layanan dan Kebijakan Privasi Baby Corner
        </label>

        <x-ui::button type="submit" class="w-full !h-12">Daftar</x-ui::button>
    </form>

    <p class="mt-4 text-center text-ui-small text-ui-secondary">
        Sudah punya akun? <a href="{{ url('/') }}" class="font-semibold text-ui-primary hover:underline">Masuk</a>
    </p>

    <script>
        // beri tahu bila ulangan password berbeda, sebelum formulir dikirim
        (() => {
            const asli = document.getElementById('password');
            const ulang = document.getElementById('password_confirmation');
            const cek = () => ulang.setCustomValidity(ulang.value && ulang.value !== asli.value ? 'Password tidak sama' : '');
            asli.addEventListener('input', cek);
            ulang.addEventListener('input', cek);
        })();
    </script>
</x-ui::auth-shell>
