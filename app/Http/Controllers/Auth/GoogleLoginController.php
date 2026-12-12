<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleLoginController extends Controller
{
    /**
     * Redirect the guest to Google's OAuth consent screen.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        try {
            return Socialite::driver('google')->redirect();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('auth.google_failed'));
        }
    }

    /**
     * Handle the callback from Google and sign in an existing local account.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('auth.google_failed'));
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));

        $emailVerified = filter_var(
            $googleUser->user['email_verified'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if ($email === '' || ! $emailVerified) {
            return $this->failed(__('auth.google_unverified'));
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user) {
            return $this->failed(__('auth.google_not_registered'));
        }

        if ($user->email_verified_at === null) {
            return $this->failed(__('auth.google_account_unverified'));
        }

        if (! $user->isActive()) {
            return $this->failed(__('auth.google_inactive'));
        }

        Auth::login($user);

        $request->session()->regenerate();

        // Only last_login_at may change; keep updated_at untouched.
        $user->timestamps = false;
        $user->forceFill(['last_login_at' => now()])->save();
        $user->timestamps = true;

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Redirect back to the login page with a safe, generic error message.
     */
    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('auth.login')->with('error', $message);
    }
}
