<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\RoleBasedLoginResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            LoginResponse::class,
            RoleBasedLoginResponse::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::authenticateUsing(function (Request $request): ?User {
            $identifier = $request->input(Fortify::username());
            $password = $request->input('password');

            if (! is_string($identifier) || strlen($identifier) > 254
                || ! is_string($password) || strlen($password) > 512 || str_contains($password, "\0")
                || (config('hashing.driver') === 'bcrypt' && strlen($password) > 72)) {
                return null;
            }

            $identifier = Str::lower(trim($identifier));
            $field = str_contains($identifier, '@') ? 'email' : 'username';
            $user = User::query()->where($field, $identifier)->first();

            if (! $user || ! in_array($user->role, User::WORKSPACE_ROLES, true)
                || (app()->isProduction() && ($user->isDemoAccount() || $password === 'password'))
                || ! Hash::check($password, $user->password)) {
                return null;
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('livewire.auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('livewire.auth.two-factor-challenge'));
        Fortify::verifyEmailView(fn () => view('livewire.auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
        Fortify::resetPasswordView(fn () => view('livewire.auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('livewire.auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return [
                Limit::perMinute(5)->by('two-factor-account:'.($request->session()->get('login.id') ?? $request->ip())),
                Limit::perMinute(30)->by('two-factor-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('login', function (Request $request) {
            $identifier = $request->input(Fortify::username());
            $normalized = is_string($identifier) ? Str::lower(trim(substr($identifier, 0, 254))) : '';
            $ip = $request->ip();

            return [
                Limit::perMinute(5)->by('account-ip:'.hash('sha256', $normalized.'|'.$ip)),
                Limit::perMinute(30)->by('ip:'.$ip),
            ];
        });

    }
}
