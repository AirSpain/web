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
use App\service\impl\FlightTrackingStore;
use App\service\impl\LiveStore\ArrayLiveKeyValue;
use App\service\impl\LiveStore\RedisLiveKeyValue;
use App\service\impl\PilotService;
use App\service\impl\RoleService;
use App\service\impl\RouteCallsignFromPilotNumber;
use App\service\impl\RouteCallsignFromRouteNumber;
use App\service\impl\RouteCallsignResolver;
use App\service\impl\RouteService;
use App\service\impl\SimBriefService;
use App\service\impl\SimConnectPairingService;
use App\service\impl\SimConnectTrackingService;
use App\service\interface\IAircraftTradingService;
use App\service\interface\IAirlineService;
use App\service\interface\IAirportService;
use App\service\interface\IBidService;
use App\service\interface\IFlightDispatchService;
use App\service\interface\IFlightTrackingStore;
use App\service\interface\ILiveKeyValue;
use App\service\interface\IPilotService;
use App\service\interface\IRoleService;
use App\service\interface\IRouteCallsignResolver;
use App\service\interface\IRouteService;
use App\service\interface\ISimbriefService;
use App\service\interface\ISimConnectPairingService;
use App\service\interface\ISimConnectTrackingService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->singleton(ISimConnectPairingService::class, SimConnectPairingService::class);
        $this->app->singleton(ISimConnectTrackingService::class, SimConnectTrackingService::class);
        // Flights in progress: Redis (database 2) in production, memory in tests (config/simconnect.php).
        $this->app->singleton(ILiveKeyValue::class, fn () => config('simconnect.live_store') === 'array'
            ? new ArrayLiveKeyValue
            : new RedisLiveKeyValue((string) config('simconnect.redis_connection')));
        $this->app->singleton(IFlightTrackingStore::class, FlightTrackingStore::class);

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Sanctum::usePersonalAccessTokenModel(AccessToken::class);

        $this->configureSimConnectRateLimits();
    }

    /**
     * AirSpain ACARS: guessing pairing codes is limited per IP; each PC and each pilot get a sane ceiling.
     */
    protected function configureSimConnectRateLimits(): void
    {
        $tooMany = fn (Request $request, array $headers) => response()->json([
            'error' => 'too_many_attempts',
            'retry_after_s' => (int) ($headers['Retry-After'] ?? 60),
        ], 429, $headers);

        RateLimiter::for('simconnect-pair', fn (Request $request) => [
            Limit::perMinute(5)->by('simconnect-pair-m:'.$request->ip())->response($tooMany),
            Limit::perHour(30)->by('simconnect-pair-h:'.$request->ip())->response($tooMany),
        ]);
        RateLimiter::for('simconnect-device', fn (Request $request) => Limit::perMinute(300)->by('simconnect-device:'.$request->user()?->getKey())->response($tooMany));
        RateLimiter::for('simconnect-codes', fn (Request $request) => Limit::perMinutes(10, 5)->by('simconnect-codes:'.$request->user()?->getKey())->response($tooMany));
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
