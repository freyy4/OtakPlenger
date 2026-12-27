<?php

namespace App\Providers;

use App\Models\Booster;
use App\Models\Branch;
use App\Models\ContentSchedule;
use App\Policies\ContentSchedulePolicy;
use App\Policies\ManagedRecordPolicy;
use App\Policies\WorkspaceRecordPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (config('kontenpro.modules') as $module) {
            Gate::policy('App\\Models\\'.$module['model'], WorkspaceRecordPolicy::class);
        }
        foreach ([Branch::class, Booster::class] as $model) {
            Gate::policy($model, ManagedRecordPolicy::class);
        }
        Gate::policy(ContentSchedule::class, ContentSchedulePolicy::class);
        ResetPassword::createUrlUsing(fn ($user, $token) => route('password.reset', ['token' => $token, 'email' => $user->email]));
    }
}
