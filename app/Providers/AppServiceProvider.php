<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Models\Venue;
use App\Patterns\AttendanceStrategy\ManualAttendanceStrategy;
use App\Patterns\AttendanceStrategy\QrAttendanceStrategy;
use App\Patterns\EventState\PendingApprovalState;
use App\Policies\AttendancePolicy;
use App\Policies\EventCategoryPolicy;
use App\Policies\EventPolicy;
use App\Policies\OrganisationPolicy;
use App\Policies\RegistrationPolicy;
use App\Policies\UserPolicy;
use App\Policies\VenuePolicy;
use App\Services\Attendance\AttendanceRecorder;
use App\Support\CampusTime;
use App\View\Composers\EventDirectoryActionsComposer;
use App\View\Composers\EventRegistrationPanelComposer;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Module 3 - Attendance Management (added by Module 3): Strategy pattern wiring.
        $this->app->tag([ManualAttendanceStrategy::class, QrAttendanceStrategy::class], 'attendance.strategies');
        $this->app->when(AttendanceRecorder::class)->needs('$strategies')->giveTagged('attendance.strategies');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        Gate::policy(User::class, UserPolicy::class);

        // Module 1 - Event Management
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(EventCategory::class, EventCategoryPolicy::class);
        Gate::policy(Venue::class, VenuePolicy::class);
        Gate::policy(Organisation::class, OrganisationPolicy::class);

        // Module 2 - Event Registration
        Gate::policy(Registration::class, RegistrationPolicy::class);
        View::composer('registrations.partials.event-panel', EventRegistrationPanelComposer::class);
        View::composer('events.index', EventDirectoryActionsComposer::class);

        // Module 3 - Attendance Management (added by Module 3)
        Gate::policy(Attendance::class, AttendancePolicy::class);

        // $date->campus() returns the stored UTC value in Malaysia Time for display.
        $toCampusTime = function () {
            return CampusTime::local($this);
        };
        Carbon::macro('campus', $toCampusTime);
        CarbonImmutable::macro('campus', $toCampusTime);

        View::composer('events.manage.partials.section-index', function ($view) {
            $view->with('pendingApprovalCount', auth()->user()?->isAdministrator()
                ? Event::query()->withStatus(PendingApprovalState::NAME)->count()
                : 0);
        });
    }
}
