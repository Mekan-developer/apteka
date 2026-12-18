<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureDefaults();
        $this->configureGates();
        $this->configureRateLimiting();
    }

    /**
     * The price searches are heavy queries, so one user may not flood them.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));

        // The search box asks for names while the user types (once per 250 ms pause), so it gets more room.
        RateLimiter::for('drug-suggestions', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        // Every filter change of an analytics tab is a visit; exports are one more.
        RateLimiter::for('analytics', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        // A bulk list of 20 000 lines arrives in parts of prices.analytics.bulk_max_names (200): 100 requests.
        RateLimiter::for('bulk-price-matches', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));
    }

    /**
     * Who may do what (see UserRole). Deactivated accounts are signed out by EnsureUserIsActive.
     */
    protected function configureGates(): void
    {
        // Where a drug is cheaper: open to every role.
        Gate::define('view-prices', fn (User $user): bool => true);

        // Analytics, price history, price lists, synonyms and pharmacies.
        Gate::define('manage-prices', fn (User $user): bool => $user->role->managesPrices());

        // Correcting the price and the name of a found product by hand.
        Gate::define('edit-prices', fn (User $user): bool => $user->role->editsPrices());

        Gate::define('manage-admins', fn (User $user): bool => $user->role->managesAccounts());

        // Never their own account or a super admin, so somebody can always sign in and manage the others.
        Gate::define('manage-admin', fn (User $user, User $admin): bool => $user->role->managesAccounts()
            && ! $user->is($admin)
            && in_array($admin->role, UserRole::assignable(), true));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );
    }
}
