<x-ui::auth-shell title="Masuk" heading="Masuk" sub="Lanjutkan belanja dan pantau pesananmu" mode="masuk">
    <p class="mt-4 rounded-ui-lg bg-surface-container-low px-4 py-3 text-ui-small text-ui-secondary">
        Akun admin demo: <strong>admin@gmail.com</strong><br>Password demo: <strong>admin123</strong>
    </p>

    <form method="POST" action="{{ url('/login') }}" class="mt-6 space-y-4">
        @csrf
        <x-ui::field label="Email" name="email" icon="mail" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus />
        <x-ui::field label="Password" name="password" icon="lock" type="password" placeholder="Password kamu" autocomplete="current-password" required />

        <label class="flex items-center gap-2 text-ui-small text-ui-secondary">
            <input type="checkbox" id="remember" name="remember" checked class="h-4 w-4 rounded accent-[#23456f]">
            Ingat saya
        </label>

        <x-ui::button type="submit" class="w-full !h-12">Masuk</x-ui::button>
    </form>

    <p class="mt-6 text-center text-ui-small text-ui-secondary">
        Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-ui-primary hover:underline">Daftar</a>
    </p>
</x-ui::auth-shell>
