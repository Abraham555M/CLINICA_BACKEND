<?php

namespace App\Providers;

use App\Models\AntecedenteMedico;
use App\Models\HorarioAtencion;
use App\Models\Pago;
use App\Models\Reserva;
use App\Policies\AntecedenteMedicoPolicy;
use App\Policies\HorarioPolicy;
use App\Policies\PagoPolicy;
use App\Policies\ReservaPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        Schema::defaultStringLength(191);

        Gate::policy(Reserva::class, ReservaPolicy::class);
        Gate::policy(Pago::class, PagoPolicy::class);
        Gate::policy(HorarioAtencion::class, HorarioPolicy::class);
        Gate::policy(AntecedenteMedico::class, AntecedenteMedicoPolicy::class);
    }
}
