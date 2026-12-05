<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\AI\Contracts\StructuredOutputProvider;
use App\AI\Providers\GeminiStructuredOutputProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            StructuredOutputProvider::class,
            GeminiStructuredOutputProvider::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
