<?php

namespace App\Providers;

use App\Models\TaxCase;
use App\Policies\TaxCasePolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate, RateLimiter};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(TaxCase::class, TaxCasePolicy::class);
        RateLimiter::for('auth', fn (Request $r) => [Limit::perMinute(8)->by($r->ip()), Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')))]);
        RateLimiter::for('calculate', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('pdf', fn (Request $r) => Limit::perMinute(8)->by($r->ip()));
        ResetPassword::createUrlUsing(fn ($user, $token) => config('app.frontend_url').'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]));
    }
}
