<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LupaPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function kirim(string $email, string $password = 'passwordbaru', ?string $ulang = null)
    {
        return $this->from(route('password.lupa'))->post(route('password.lupa.simpan'), [
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $ulang ?? $password,
        ]);
    }

    public function test_halaman_masuk_punya_tautan_lupa_password(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.lupa'));
        $this->get(route('password.lupa'))->assertOk();
    }

    public function test_email_terdaftar_bisa_ganti_password_lalu_masuk(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->kirim($user->email)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'passwordbaru']);

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_email_tidak_terdaftar_gagal(): void
    {
        $this->kirim('tidakada@example.com')->assertSessionHasErrors('email');
    }

    public function test_ulangan_beda_atau_terlalu_pendek_gagal(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $lama = $user->password;

        $this->kirim($user->email, 'passwordbaru', 'lainnya123')->assertSessionHasErrors('password');
        $this->kirim($user->email, 'pendek')->assertSessionHasErrors('password');

        $this->assertSame($lama, $user->fresh()->password);
    }

    public function test_akun_admin_tidak_bisa_diganti_lewat_form_ini(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make('rahasia123')]);

        $this->kirim($admin->email)->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('rahasia123', $admin->fresh()->password));
    }
}
