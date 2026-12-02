<?php
namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Models\Appointment;
use App\Models\InsuranceClaim;
use App\Models\Invoice;
use App\Models\LabRequest;
use App\Models\Patient;
use App\Models\User;
use App\Policies\AppointmentPolicy;
use App\Policies\ClaimPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LabRequestPolicy;
use App\Policies\PatientPolicy;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\WhatsAppCloudGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn ($app) => config('clinic.reminders.channel') === 'whatsapp'
            ? $app->make(WhatsAppCloudGateway::class)
            : $app->make(LogSmsGateway::class));
    }

    public function boot(): void
    {
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(InsuranceClaim::class, ClaimPolicy::class);
        Gate::policy(LabRequest::class, LabRequestPolicy::class);

        // Super admin is never locked out of any ability or policy (active accounts only).
        Gate::before(fn (User $user) => $user->isSuperAdmin() && $user->is_active ? true : null);

        // Permissions matrix (config/permissions.php) -> one Gate per ability.
        foreach (config('permissions.abilities', []) as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->is_active && in_array($user->role->value, $roles, true));
        }

        // Detect N+1 in dev/test; in production never crash - just log.
        Model::preventLazyLoading(! app()->isProduction());
        Model::handleLazyLoadingViolationUsing(fn ($model, $rel) => Log::warning('N+1', [get_class($model), $rel]));

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());
    }
}

/*
SYSTEM DESIGN:
Composition root: binds the SMS port, registers policies + the RBAC ability gates, super-admin bypass, N+1 detection and password policy.

DATA STRUCTURE:
IoC container map: interface -> implementation. Ability gates = hash map ability => allowed roles.
*/
