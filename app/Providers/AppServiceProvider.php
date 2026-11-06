<?php

namespace App\Providers;

use App\Models\AccessToken;
use App\repository\impl\AircraftRepository;
use App\repository\impl\AircraftTypeRepository;
use App\repository\impl\AirlineRepository;
use App\repository\impl\CurrencyExchangeRateRepository;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAircraftTypeRepository;
use App\repository\interface\IAirlineRepository;
use App\repository\interface\ICurrencyExchangeRateRepository;
use App\service\impl\AircraftTradingService;
use App\service\impl\AirlineService;
use App\service\impl\MoneyConversionService;
use App\service\interface\IAircraftTradingService;
use App\service\interface\IAirlineService;
use App\service\interface\IMoneyConversionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ICurrencyExchangeRateRepository::class, CurrencyExchangeRateRepository::class);
        $this->app->singleton(IAirlineRepository::class, AirlineRepository::class);
        $this->app->singleton(IAircraftRepository::class, AircraftRepository::class);
        $this->app->singleton(IAircraftTypeRepository::class, AircraftTypeRepository::class);

        $this->app->singleton(IMoneyConversionService::class, MoneyConversionService::class);
        $this->app->singleton(IAircraftTradingService::class, AircraftTradingService::class);
        $this->app->singleton(IAirlineService::class, AirlineService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Sanctum::usePersonalAccessTokenModel(AccessToken::class);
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
            ? Password::min(8)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
