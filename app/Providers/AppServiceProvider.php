<?php

namespace App\Providers;

use App\Contracts\DraftGenerator;
use App\Services\FakeDraftGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(DraftGenerator::class, FakeDraftGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('customer-requests', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip())
                ->response(function (Request $request, array $headers): Response {
                    return response()->view('requests.create', [
                        'rateLimited' => true,
                        'submitted' => $request->only(['name', 'email', 'work_type', 'message', 'privacy']),
                    ], 429, $headers);
                });
        });
    }
}
