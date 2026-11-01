<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Mail\VerificationEmail;
use App\Models\Airport;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();

        VerifyEmail::toMailUsing(function (object $notifiable, string $verificationUrl) {
            $locale = $notifiable->locale ?? config('app.locale');
            return(new VerificationEmail($notifiable->name, $verificationUrl, $locale)->to($notifiable->email));
        });

        Fortify::verifyEmailView(function() {
            return Inertia::render('MustVerifyEmail');
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->credential)
                ->orWhere('pilot_number', $request->credential)
                ->first();

            if ($user && Hash::check($request->password, $user->password)) {
                return $user;
            }
        });



        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {

        Fortify::loginView(fn (Request $request) => Inertia::render('LoginPage'));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn (Request $request) => Inertia::render('RegistrationPage', [
            'airports' => Airport::all()->map(fn(Airport $airport) => $airport->icao),
        ]));

    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

    }
}
