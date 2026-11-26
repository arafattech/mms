<?php

namespace App\Providers;

use App\Models\Device;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use App\Observers\DeviceObserver;
use App\Observers\FamilyObserver;
use App\Observers\MedicineObserver;
use App\Observers\MemberObserver;
use App\Observers\ScheduleObserver;
use App\Observers\UserObserver;
use App\Policies\FamilyLoginPolicy;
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
        Gate::policy(User::class, FamilyLoginPolicy::class);

        Device::observe(DeviceObserver::class);
        Family::observe(FamilyObserver::class);
        Medicine::observe(MedicineObserver::class);
        Member::observe(MemberObserver::class);
        Schedule::observe(ScheduleObserver::class);
        User::observe(UserObserver::class);
    }
}
