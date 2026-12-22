<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const OTP_TTL_MINUTES = 5;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'Data belum lengkap. Isi email atau nomor telepon.',
            'password.required' => 'Data belum lengkap. Isi password.',
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $login = $field === 'phone' ? $this->normalizePhone($data['login']) : $data['login'];

        if (! Auth::attempt([$field => $login, 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['login' => 'Email/nomor telepon atau password salah.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->homeRoute());
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    /** Langkah 1: validasi data, kirim OTP. Akun belum dibuat sebelum OTP valid. */
    public function register(Request $request)
    {
        $request->merge(['phone' => $this->normalizePhone((string) $request->input('phone'))]);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9]{7,12}$/', 'unique:users,phone'],
            'address' => 'required|string|max:500',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'phone.unique' => 'Nomor telepon sudah terdaftar. Gunakan nomor lain.',
            'phone.regex' => 'Format nomor telepon tidak valid (contoh: 081234567890).',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $request->session()->put('register_pending', [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'password' => Hash::make($data['password']),
        ]);

        $this->issueOtp($request);

        return redirect()->route('register.otp')->with('status', 'Kode OTP telah dikirim.');
    }

    public function showOtp(Request $request)
    {
        if (! $request->session()->has('register_pending')) {
            return redirect()->route('register');
        }

        $otp = $request->session()->get('register_otp');
        $remaining = max(0, ($otp['expires_at'] ?? 0) - now()->timestamp);

        return view('auth.otp', [
            'remaining' => $remaining,
            // Demo: tampilkan OTP di layar saat APP_DEBUG=true (belum ada gateway SMS/email).
            'demoOtp' => config('app.debug') ? ($otp['plain'] ?? null) : null,
            'email' => $request->session()->get('register_pending.email'),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $pending = $request->session()->get('register_pending');
        $otp = $request->session()->get('register_otp');

        if (! $pending || ! $otp) {
            return redirect()->route('register');
        }

        $request->validate(['otp' => 'required|digits:6'], [
            'otp.required' => 'Masukkan kode OTP.',
            'otp.digits' => 'Kode OTP harus 6 digit.',
        ]);

        if (now()->timestamp > $otp['expires_at']) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP kedaluwarsa. Silakan minta kode baru.']);
        }

        if (! hash_equals($otp['hash'], hash('sha256', $request->input('otp')))) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP tidak sesuai.']);
        }

        // Cek ulang duplikasi (race) sebelum menyimpan.
        if (User::where('email', $pending['email'])->orWhere('phone', $pending['phone'])->exists()) {
            $request->session()->forget(['register_pending', 'register_otp']);
            return redirect()->route('register')->withErrors(['email' => 'Email/nomor telepon sudah terdaftar.']);
        }

        $user = new User();
        $user->forceFill($pending + ['role' => 'customer'])->save();

        $request->session()->forget(['register_pending', 'register_otp']);

        return redirect()->route('register.success');
    }

    public function resendOtp(Request $request)
    {
        if (! $request->session()->has('register_pending')) {
            return redirect()->route('register');
        }

        $this->issueOtp($request);

        return redirect()->route('register.otp')->with('status', 'Kode OTP baru telah dikirim.');
    }

    public function registerSuccess()
    {
        return view('auth.register-success');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil logout.');
    }

    private function issueOtp(Request $request): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put('register_otp', [
            'hash' => hash('sha256', $code),
            'plain' => $code, // hanya untuk demo; dihapus saat verifikasi sukses
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES)->timestamp,
        ]);

        $email = $request->session()->get('register_pending.email');
        try {
            Mail::raw("Kode OTP Dejavu Milkshake Anda: {$code}. Berlaku " . self::OTP_TTL_MINUTES . ' menit.', function ($m) use ($email) {
                $m->to($email)->subject('Kode OTP Registrasi - Dejavu Milkshake');
            });
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim OTP email: ' . $e->getMessage());
        }
    }

    public static function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[\s\-\.]/', '', $phone);
        if (str_starts_with($p, '+62')) {
            $p = '0' . substr($p, 3);
        } elseif (str_starts_with($p, '62')) {
            $p = '0' . substr($p, 2);
        }

        return $p;
    }
}
