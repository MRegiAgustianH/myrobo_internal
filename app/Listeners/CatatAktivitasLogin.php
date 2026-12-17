<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

class CatatAktivitasLogin
{
    public function login(Login $event): void
    {
        ActivityLog::catat('auth', 'login', 'Berhasil login', user: $event->user);
    }

    public function logout(Logout $event): void
    {
        if ($event->user) {
            ActivityLog::catat('auth', 'logout', 'Logout', user: $event->user);
        }
    }

    public function gagal(Failed $event): void
    {
        $username = (string) ($event->credentials['username'] ?? '');

        // Kalau username-nya ada, catat atas nama akun itu supaya terlihat ada yang mencoba masuk.
        ActivityLog::catat(
            'auth',
            'login_gagal',
            "Login gagal untuk username \"{$username}\"",
            user: $event->user instanceof User ? $event->user : null,
        );
    }

    public function dikunci(Lockout $event): void
    {
        $username = (string) $event->request->input('username', '');
        $user = User::where('username', $username)->first();

        ActivityLog::catat('auth', 'dikunci', "Login dikunci sementara setelah 5 kali gagal (username \"{$username}\")", user: $user);
    }

    public function passwordReset(PasswordReset $event): void
    {
        ActivityLog::catat('auth', 'reset_password', 'Password direset lewat email', user: $event->user);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class         => 'login',
            Logout::class        => 'logout',
            Failed::class        => 'gagal',
            Lockout::class       => 'dikunci',
            PasswordReset::class => 'passwordReset',
        ];
    }
}
