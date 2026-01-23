<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AuthService;
use App\Services\ProjectAuthorizationService;
use App\Services\ProjectMemberService;
use App\Services\ProjectService;
use App\Services\TaskService;
use App\Services\UserService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registrar servicios como Singleton (una sola instancia por request)
        $this->app->singleton(AuthService::class);
        $this->app->singleton(ProjectAuthorizationService::class);
        $this->app->singleton(ProjectService::class);
        $this->app->singleton(TaskService::class);
        $this->app->singleton(ProjectMemberService::class);
        $this->app->singleton(UserService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
