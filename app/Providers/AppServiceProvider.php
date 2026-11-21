<?php

namespace App\Providers;

use App\Models\AccessToken;
use App\repository\impl\AircraftRepository;
use App\repository\impl\AircraftTypeRepository;
use App\repository\impl\AirlineRepository;
use App\repository\impl\AirportRepository;
use App\repository\impl\BidRepository;
use App\repository\impl\RouteRepository;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAircraftTypeRepository;
use App\repository\interface\IAirlineRepository;
use App\repository\interface\IAirportRepository;
use App\repository\interface\IBidRepository;
use App\repository\interface\IRouteRepository;
use App\service\impl\AircraftTradingService;
use App\service\impl\AirlineService;
use App\service\impl\AirportService;
use App\service\impl\BidService;
use App\service\impl\FlightDisptachService;
use App\service\impl\PilotService;
use App\service\impl\RoleService;
use App\service\impl\RouteCallsignFromPilotNumber;
use App\service\impl\RouteCallsignFromRouteNumber;
use App\service\impl\RouteCallsignResolver;
use App\service\impl\RouteService;
use App\service\impl\SimBriefService;
use App\service\interface\IAircraftTradingService;
use App\service\interface\IAirlineService;
use App\service\interface\IAirportService;
use App\service\interface\IBidService;
use App\service\interface\IFlightDispatchService;
use App\service\interface\IPilotService;
use App\service\interface\IRoleService;
use App\service\interface\IRouteCallsignResolver;
use App\service\interface\IRouteService;
use App\service\interface\ISimbriefService;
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
        $this->app->singleton(IAirlineRepository::class, AirlineRepository::class);
        $this->app->singleton(IAircraftRepository::class, AircraftRepository::class);
        $this->app->singleton(IAircraftTypeRepository::class, AircraftTypeRepository::class);
        $this->app->singleton(IRouteRepository::class, RouteRepository::class);
        $this->app->singleton(IBidRepository::class, BidRepository::class);
        $this->app->singleton(IAirportRepository::class, AirportRepository::class);

        $this->app->singleton(IAircraftTradingService::class, AircraftTradingService::class);
        $this->app->singleton(IAirlineService::class, AirlineService::class);
        $this->app->singleton(IRouteService::class, RouteService::class);
        $this->app->singleton(IRoleService::class, RoleService::class);
        $this->app->singleton(IBidService::class, BidService::class);
        $this->app->singleton(IPilotService::class, PilotService::class);
        $this->app->singleton(IAirportService::class, AirportService::class);

        $this->app->bind(IRouteCallsignResolver::class, fn ($app) => new RouteCallsignResolver([
            $app->make(RouteCallsignFromRouteNumber::class),
            $app->make(RouteCallsignFromPilotNumber::class),
        ]));
        $this->app->singleton(ISimbriefService::class, SimBriefService::class);
        $this->app->singleton(IFlightDispatchService::class, FlightDisptachService::class);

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
