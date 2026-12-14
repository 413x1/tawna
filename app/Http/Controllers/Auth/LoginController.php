<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Masuk dengan akun lokal + OTP surel (KF-01.01). Pembatasan 5 percobaan per 15 menit per akun dan IP.
 * SSO kementerian belum tersedia; titik integrasinya di sini (lihat README).
 */
class LoginController extends Controller
{
    private const MAKS_PERCOBAAN = 5;

    private const JEDA_DETIK = 900;

    public function __construct(private AuditLogger $audit) {}

    public function show(): Response
    {
        return Inertia::render('Auth/Login', ['otpAktif' => config('tawna.otp_aktif')]);
    }

    /**
     * Masuk melalui SSO Kementerian PU (KF-01.01). Belum diintegrasikan: sementara
     * kembali ke halaman login dengan pemberitahuan.
     */
    public function sso(): RedirectResponse
    {
        return redirect('/login')->with('info', 'Masuk dengan SSO belum tersedia. Silakan masuk memakai akun lokal.');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $kunci = $this->kunciBatas($request, $data['email']);
        $this->periksaBatas($kunci);

        $u = User::where('email', $data['email'])->first();
        if (! $u || ! $u->aktif || ! $u->password_hash || ! Hash::check($data['password'], $u->password_hash)) {
            RateLimiter::hit($kunci, self::JEDA_DETIK);
            throw ValidationException::withMessages(['email' => 'Surel atau kata sandi salah, atau akun tidak aktif.']);
        }

        if (! config('tawna.otp_aktif')) {
            RateLimiter::clear($kunci);

            return $this->masuk($request, $u);
        }

        $kode = (string) random_int(100000, 999999);
        Cache::put($this->kunciOtp($u->id), ['hash' => Hash::make($kode), 'coba' => 0], now()->addMinutes(config('tawna.otp_menit')));
        $request->session()->put('otp_pengguna_id', $u->id);
        Mail::to($u->email)->send(new OtpMail($kode, config('tawna.otp_menit')));

        return redirect('/login/otp');
    }

    public function showOtp(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('otp_pengguna_id')) {
            return redirect('/login');
        }
        $u = User::find($request->session()->get('otp_pengguna_id'));

        return Inertia::render('Auth/Otp', ['email' => $u ? preg_replace('/(?<=.).(?=[^@]*@)/', '*', $u->email) : null]);
    }

    public function verifikasiOtp(Request $request): RedirectResponse
    {
        $request->validate(['kode' => 'required|digits:6']);
        $id = $request->session()->get('otp_pengguna_id');
        $u = $id ? User::find($id) : null;
        $simpan = $u ? Cache::get($this->kunciOtp($u->id)) : null;
        if (! $u || ! $simpan) {
            $request->session()->forget('otp_pengguna_id');

            return redirect('/login')->with('galat', 'Kode kedaluwarsa. Silakan masuk kembali.');
        }

        if (! Hash::check($request->input('kode'), $simpan['hash'])) {
            $simpan['coba']++;
            if ($simpan['coba'] >= self::MAKS_PERCOBAAN) {
                Cache::forget($this->kunciOtp($u->id));
                $request->session()->forget('otp_pengguna_id');

                return redirect('/login')->with('galat', 'Terlalu banyak kode salah. Silakan masuk kembali.');
            }
            Cache::put($this->kunciOtp($u->id), $simpan, now()->addMinutes(config('tawna.otp_menit')));
            throw ValidationException::withMessages(['kode' => 'Kode salah.']);
        }

        Cache::forget($this->kunciOtp($u->id));
        $request->session()->forget('otp_pengguna_id');
        RateLimiter::clear($this->kunciBatas($request, $u->email));

        return $this->masuk($request, $u);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function masuk(Request $request, User $u): RedirectResponse
    {
        Auth::login($u);
        $request->session()->regenerate();
        $u->forceFill(['last_login_at' => now()])->saveQuietly();
        $this->audit->catat('LOGIN', 'pengguna', $u->id);

        return redirect()->intended('/dasbor');
    }

    private function kunciBatas(Request $request, string $email): string
    {
        return 'login:'.strtolower($email).'|'.$request->ip();
    }

    private function kunciOtp(int $id): string
    {
        return 'otp:'.$id;
    }

    private function periksaBatas(string $kunci): void
    {
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
            throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."]);
        }
    }
}
