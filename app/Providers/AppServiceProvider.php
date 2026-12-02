<?php

namespace App\Providers;

use App\Models\StaffActivity;
use App\Models\User;
use App\Support\Settings\SiteSettings;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();

        // Values a super admin changed in /admin → Site settings.
        SiteSettings::apply();

        $this->logStaffChanges();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Activity log: every record staff create, change or delete in the admin panel.
     * Field names only, never values. Actions with their own log line (suspend, refund,
     * settings) record themselves.
     */
    protected function logStaffChanges(): void
    {
        Event::listen(['eloquent.created: *', 'eloquent.updated: *', 'eloquent.deleted: *'], function (string $event, array $payload) {
            $model = $payload[0] ?? null;
            // Only changes made through the admin panel (its pages and their Livewire actions).
            if (! $model instanceof Model || $model instanceof StaffActivity || Filament::getCurrentPanel()?->getId() !== 'admin') {
                return;
            }
            $user = auth()->user();
            if (! $user instanceof User || ! $user->isStaff()) {
                return;
            }

            $action = str_contains($event, 'created') ? 'created' : (str_contains($event, 'deleted') ? 'deleted' : 'updated');
            $fields = $action === 'updated'
                ? array_values(array_diff(array_keys($model->getChanges()), ['updated_at', 'remember_token']))
                : null;
            if ($action === 'updated' && $fields === []) {
                return;
            }

            StaffActivity::record($action, ucfirst($action).' '.Str::headline(class_basename($model)).' #'.$model->getKey(), $model, $fields);
        });
    }
}
