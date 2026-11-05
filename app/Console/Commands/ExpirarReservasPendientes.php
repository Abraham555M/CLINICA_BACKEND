<?php

namespace App\Console\Commands;

use App\Models\Pago;
use App\Models\Reserva;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirarReservasPendientes extends Command
{
    protected $signature = 'reservas:expirar-pendientes';

    protected $description = 'Expira reservas pendientes cuyo plazo de pago ha vencido';

    public function handle(): int
    {
        $total = 0;
        Reserva::whereIn('est_reserva', [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_PENDIENTE_SUBSANACION])
            ->where(function ($query) {
                $query->where('fch_lim_reserva', '<=', now())->orWhereNull('fch_lim_reserva');
            })->select('id_reserva')->chunkById(100, function ($reservas) use (&$total) {
                foreach ($reservas as $item) {
                    $total += DB::transaction(function () use ($item) {
                        $reserva = Reserva::whereKey($item->id_reserva)->lockForUpdate()->first();
                        if (! $reserva || ! $reserva->plazoVencido()) {
                            return 0;
                        }
                        $pagos = $reserva->pagos()->lockForUpdate()->get();
                        // No liberar una reserva con dinero aprobado por inconsistencias previas.
                        if ($pagos->contains('est_pago', Pago::ESTADO_APROBADO)) {
                            return 0;
                        }
                        $reserva->update(['est_reserva' => Reserva::ESTADO_EXPIRADA]);
                        foreach ($pagos->where('est_pago', Pago::ESTADO_PENDIENTE_REVISION) as $pago) {
                            $pago->update(['est_pago' => Pago::ESTADO_RECHAZADO,
                                'obs_rev_pago' => 'Pago anulado por vencimiento del plazo de la reserva.']);
                        }
                        $reserva->notificarPaciente('La reserva expiró al vencer su plazo y el horario fue liberado.');

                        return 1;
                    }, 3);
                }
            }, 'id_reserva');

        \App\Models\RetencionReserva::where('vence_en', '<=', now())->delete();

        $this->info("Reservas expiradas: {$total}");

        return self::SUCCESS;
    }
}
