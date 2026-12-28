<x-ui::auth-shell title="Lupa password" heading="Lupa password" sub="Masukkan email akunmu dan buat password baru" mode="lupa">
    <form method="POST" action="{{ route('password.lupa.simpan') }}" class="mt-6 space-y-4">
        @csrf
        <x-ui::field label="Email terdaftar" name="email" icon="mail" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus />
        <x-ui::field label="Password baru" name="password" icon="lock" type="password" placeholder="Min. 8 karakter" minlength="8" autocomplete="new-password" required />
        <x-ui::field label="Ulangi password baru" name="password_confirmation" icon="lock" type="password" placeholder="Ketik lagi" minlength="8" autocomplete="new-password" required />

        <x-ui::button type="submit" class="w-full !h-12">Simpan password baru</x-ui::button>
    </form>

    <p class="mt-6 text-center text-ui-small text-ui-secondary">
        Sudah ingat? <a href="{{ route('login') }}" class="font-semibold text-ui-primary hover:underline">Masuk</a>
    </p>
</x-ui::auth-shell>
