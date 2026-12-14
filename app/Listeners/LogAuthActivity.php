<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Logs sign-ins, sign-outs and account security changes, which happen in
 * Fortify rather than the app's own controllers. Never logs credentials, not
 * even the email a failed sign-in tried.
 */
class LogAuthActivity
{
    public function handleLogin(Login $event): void
    {
        Log::info('auth.login', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function handleLogout(Logout $event): void
    {
        Log::info('auth.logout', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function handleFailed(Failed $event): void
    {
        Log::warning('auth.login_failed', ['user_id' => $event->user?->getAuthIdentifier()]);
    }

    public function handleLockout(Lockout $event): void
    {
        Log::warning('auth.locked_out');
    }

    public function handleRegistered(Registered $event): void
    {
        Log::info('auth.registered', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        Log::info('auth.password_reset', ['user_id' => $event->user->getAuthIdentifier()]);
    }

    public function handleTwoFactorEnabled(TwoFactorAuthenticationEnabled $event): void
    {
        Log::info('auth.two_factor_enabled', ['user_id' => $event->user->id]);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        Log::info('auth.two_factor_disabled', ['user_id' => $event->user->id]);
    }

    public function handleTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        Log::warning('auth.two_factor_failed', ['user_id' => $event->user->id]);
    }
}
