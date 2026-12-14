<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Messaging\AfricasTalkingSmsGateway;
use App\Services\Messaging\LogGateway;
use App\Services\Messaging\MetaWhatsAppGateway;
use App\Services\Messaging\SmsGateway;
use App\Services\Messaging\WhatsAppGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn () => config('services.sms.driver') === 'africastalking' ? new AfricasTalkingSmsGateway : new LogGateway);
        $this->app->bind(WhatsAppGateway::class, fn () => config('services.whatsapp.driver') === 'meta' ? new MetaWhatsAppGateway : new LogGateway);
    }

    public function boot(): void
    {
        // Every permission slug is also a Gate ability, so Blade can use @can('cases.create')
        Gate::before(fn (User $user, string $ability) => str_contains($ability, '.') && $user->hasPermission($ability) ? true : null);

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(10)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(240)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('interop', fn (Request $r) => Limit::perMinute(600)->by(substr((string) $r->bearerToken(), 0, 13) ?: $r->ip()));
        RateLimiter::for('channels', fn (Request $r) => Limit::perMinute(300)->by($r->ip()));
    }
}
