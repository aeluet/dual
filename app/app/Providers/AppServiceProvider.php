<?php

namespace App\Providers;

use App\Domain\Catalog\Models\Cycle;
use App\Domain\Catalog\Models\LearningOutcome;
use App\Domain\Catalog\Models\Module;
use App\Domain\Documents\Models\Document;
use App\Domain\Evaluation\Models\Evaluation;
use App\Domain\Exports\Models\DataExport;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\Imports\Models\ImportRun;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Instructor;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\Student;
use App\Domain\Planning\Models\IndividualPlan;
use App\Domain\Planning\Models\PlanTemplate;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Retention\Models\PurgeRun;
use App\Domain\Retention\Models\ReportArchive;
use App\Domain\Shared\Security\DniHasher;
use App\Http\Middleware\EnsureTwoFactorForAdmins;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use App\Policies\CompanyPolicy;
use App\Policies\CyclePolicy;
use App\Policies\DataExportPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\FollowUpPolicy;
use App\Policies\ImportRunPolicy;
use App\Policies\IndividualPlanPolicy;
use App\Policies\InstructorPolicy;
use App\Policies\LearningOutcomePolicy;
use App\Policies\ModulePolicy;
use App\Policies\PlacementPolicy;
use App\Policies\PlanTemplatePolicy;
use App\Policies\PurgeRunPolicy;
use App\Policies\ReflectionPolicy;
use App\Policies\ReportArchivePolicy;
use App\Policies\StudentPolicy;
use App\Policies\UserPolicy;
use App\Support\Boot\EnsureRequiredKeys;
use App\Support\Logging\SecurityLog;
use App\Support\Navigation\NavigationRegistry;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DniHasher::class, fn () => new DniHasher);
        $this->app->singleton(NavigationRegistry::class);
    }

    public function boot(): void
    {
        // SEC-01: fail fast on missing secrets (HTTP only, so artisan key:generate still works).
        if (! $this->app->runningInConsole()) {
            EnsureRequiredKeys::check();
        }

        // SEC-02: HTTPS everywhere in production.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // RNF-06: no lazy loading outside production.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Domain models live in app/Domain/*/Models; factories in database/factories.
        Factory::guessFactoryNamesUsing(
            fn (string $modelName): string => 'Database\\Factories\\'.class_basename($modelName).'Factory'
        );

        // A2 (ADR-0017): Livewire update requests re-run these route middlewares too.
        Livewire::addPersistentMiddleware([EnsureUserIsActive::class, EnsureTwoFactorForAdmins::class]);

        $this->registerPolicies();
        $this->registerPasswordPolicy();
        $this->registerSecurityLogListeners();
    }

    private function registerPolicies(): void
    {
        Gate::policy(Placement::class, PlacementPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(Module::class, ModulePolicy::class);
        Gate::policy(LearningOutcome::class, LearningOutcomePolicy::class);
        Gate::policy(FollowUp::class, FollowUpPolicy::class);
        Gate::policy(ImportRun::class, ImportRunPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Cycle::class, CyclePolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Instructor::class, InstructorPolicy::class);
        Gate::policy(IndividualPlan::class, IndividualPlanPolicy::class);
        Gate::policy(PlanTemplate::class, PlanTemplatePolicy::class);
        Gate::policy(Evaluation::class, EvaluationPolicy::class);
        Gate::policy(StudentReflection::class, ReflectionPolicy::class);
        Gate::policy(ReportArchive::class, ReportArchivePolicy::class); // E15
        Gate::policy(PurgeRun::class, PurgeRunPolicy::class); // E15
        Gate::policy(DataExport::class, DataExportPolicy::class);

        Gate::define('viewAdminDashboard', fn (User $user): bool => $user->isAdmin());
    }

    /**
     * SEC-06 / C-13: min 12, no composition rules; uncompromised() only if the DPO approves.
     */
    private function registerPasswordPolicy(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min((int) config('dual.security.password_min_length', 12))->max(255);

            return config('dual.security.password_uncompromised') ? $rule->uncompromised() : $rule;
        });
    }

    /** SEC-21 */
    private function registerSecurityLogListeners(): void
    {
        Event::listen(Failed::class, fn (Failed $e) => SecurityLog::event('login_failed', [
            'email' => (string) ($e->credentials['email'] ?? ''),
            'user_id' => $e->user?->getAuthIdentifier(),
        ]));
        Event::listen(Lockout::class, fn (Lockout $e) => SecurityLog::event('login_lockout', [
            'email' => (string) $e->request->input('email'),
        ]));
        Event::listen(Login::class, function (Login $e): void {
            if ($e->user instanceof User) {
                $e->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
            SecurityLog::event('login', ['user_id' => $e->user->getAuthIdentifier()]);
        });
        Event::listen(Logout::class, fn (Logout $e) => SecurityLog::event('logout', ['user_id' => $e->user->getAuthIdentifier()]));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => SecurityLog::event('password_reset', ['user_id' => $e->user->getAuthIdentifier()]));
    }
}
