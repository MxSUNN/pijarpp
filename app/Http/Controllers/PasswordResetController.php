<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController
{
    // Halaman form "Lupa kata sandi" (isi email)
    public function forgotForm()
    {
        return view('auth.forgot-password');
    }

    // Proses: kirim tautan reset ke email
    public function sendLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Hanya akun aktif yang dapat meminta reset
        Password::sendResetLink([
            'email' => $request->email,
            'is_active' => true,
        ]);

        // Pesan sengaja sama, apa pun hasilnya, supaya orang luar
        // tidak dapat menebak email mana yang terdaftar.
        return back()->with(
            'status',
            'Jika email terdaftar dan akunnya aktif, tautan reset kata sandi sudah dikirim. Cek kotak masuk Anda.'
        );
    }

    // Halaman form "Buat kata sandi baru" (dibuka dari tautan di email)
    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    // Proses: simpan kata sandi baru
    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                // 'password' otomatis di-hash oleh cast di model User
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        return back()
            ->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'])
            ->onlyInput('email');
    }
}
