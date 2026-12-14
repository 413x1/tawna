<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\DataUji;
use Tests\TestCase;

/** KF-01.01 (kata sandi + OTP surel), batas percobaan (DPPL 8). */
class LoginTest extends TestCase
{
    use DataUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->siapkanData();
    }

    public function test_masuk_dengan_otp(): void
    {
        Mail::fake();
        $this->post('/login', ['email' => 'uk@uji.test', 'password' => 'RahasiaUji12345'])->assertRedirect('/login/otp');
        $this->assertGuest();

        $kode = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $m) use (&$kode) {
            $kode = $m->kode;

            return $m->hasTo('uk@uji.test');
        });

        $this->post('/login/otp', ['kode' => '000000' === $kode ? '111111' : '000000'])->assertSessionHasErrors('kode');
        $this->post('/login/otp', ['kode' => $kode])->assertRedirect('/dasbor');
        $this->assertAuthenticatedAs($this->uk);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'LOGIN', 'pengguna_id' => $this->uk->id]);
    }

    public function test_kata_sandi_salah_dan_dibatasi_lima_kali(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'uk@uji.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'uk@uji.test', 'password' => 'RahasiaUji12345'])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.']);
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $this->uk->update(['aktif' => false]);
        $this->post('/login', ['email' => 'uk@uji.test', 'password' => 'RahasiaUji12345'])->assertSessionHasErrors('email');
    }

    public function test_tombol_sso_belum_tersedia(): void
    {
        $this->get('/login/sso')->assertRedirect('/login')->assertSessionHas('info');
        $this->assertGuest();
    }
}
