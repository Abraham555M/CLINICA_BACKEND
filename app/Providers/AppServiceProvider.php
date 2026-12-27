<?php

namespace App\Providers;

use App\Models\AntecedenteMedico;
use App\Models\ArchivoClinico;
use App\Models\Consulta;
use App\Models\HorarioAtencion;
use App\Models\Pago;
use App\Models\Receta;
use App\Models\Reserva;
use App\Observers\AuditoriaObserver;
use App\Policies\AntecedenteMedicoPolicy;
use App\Policies\ArchivoClinicoPolicy;
use App\Policies\ConsultaPolicy;
use App\Policies\HorarioPolicy;
use App\Policies\PagoPolicy;
use App\Policies\RecetaPolicy;
use App\Policies\ReservaPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditoriaObserver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Los modelos del paquete no pueden incorporar nuestro trait.
        config('permission.models.role')::observe(AuditoriaObserver::class);
        config('permission.models.permission')::observe(AuditoriaObserver::class);

        Gate::policy(Reserva::class, ReservaPolicy::class);
        Gate::policy(Pago::class, PagoPolicy::class);
        Gate::policy(HorarioAtencion::class, HorarioPolicy::class);
        Gate::policy(AntecedenteMedico::class, AntecedenteMedicoPolicy::class);
        Gate::policy(Consulta::class, ConsultaPolicy::class);
        Gate::policy(Receta::class, RecetaPolicy::class);
        Gate::policy(ArchivoClinico::class, ArchivoClinicoPolicy::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        $normalizarEmail = fn (Request $request): string => strtolower(trim((string) $request->input('ema_usuario', '')));

        RateLimiter::for('auth-login', function (Request $request) use ($normalizarEmail) {
            $email = $normalizarEmail($request);

            return [
                Limit::perMinute(5)->by(($email ?: 'anon') . '|' . $request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('auth-registro', fn (Request $request) => Limit::perMinutes(10, 5)->by($request->ip()));

        RateLimiter::for('auth-correo', function (Request $request) use ($normalizarEmail) {
            $email = $normalizarEmail($request);
            $ruta = $request->path();

            return array_values(array_filter([
                $email !== '' ? Limit::perMinutes(15, 3)->by("{$ruta}|{$email}") : null,
                Limit::perMinutes(15, 10)->by("{$ruta}|{$request->ip()}"),
            ]));
        });

        RateLimiter::for('auth-password-token', function (Request $request) use ($normalizarEmail) {
            $email = $normalizarEmail($request);

            return Limit::perMinutes(15, 5)->by("{$request->path()}|" . ($email ?: 'anon') . '|' . $request->ip());
        });

        RateLimiter::for('auth-cambiar-password', fn (Request $request) => Limit::perMinutes(15, 5)->by(
            (string) ($request->user()?->getAuthIdentifier() ?? $request->ip())
        ));
    }
}
