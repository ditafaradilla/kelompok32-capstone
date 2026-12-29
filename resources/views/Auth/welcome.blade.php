<x-ui::auth-shell title="Masuk" heading="Masuk" sub="Lanjutkan belanja dan pantau pesananmu" mode="masuk">
    <form method="POST" action="{{ url('/login') }}" class="mt-6 space-y-4">
        @csrf
        <x-ui::field label="Email" name="email" icon="mail" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus />
        <x-ui::field label="Password" name="password" icon="lock" type="password" placeholder="Password kamu" autocomplete="current-password" required />

        <div class="flex items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-ui-small text-ui-secondary">
                <input type="checkbox" id="remember" name="remember" checked class="h-4 w-4 rounded accent-[#23456f]">
                Ingat saya
            </label>
            <a href="{{ route('password.lupa') }}" class="text-ui-small font-semibold text-ui-primary hover:underline">Lupa password?</a>
        </div>

        <x-ui::button type="submit" class="w-full !h-12">Masuk</x-ui::button>
    </form>

    <p class="mt-6 text-center text-ui-small text-ui-secondary">
        Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-ui-primary hover:underline">Daftar</a>
    </p>
</x-ui::auth-shell>
