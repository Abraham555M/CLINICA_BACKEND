<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reserva', function (Blueprint $table) {
            $table->id("id_reserva");
            $table->date("fch_reserva");
            $table->string("hor_reserva");
            $table->dateTime('fch_lim_reserva')->nullable(); // fecha límite de pago de la reserva
            $table->dateTime("fch_con_reserva")->nullable(); // fecha de confirmación 
            $table->dateTime("fch_can_reserva")->nullable(); // fecha de cancelación
            $table->string("mtv_can_reserva", 255)->nullable(); // motivo de cancelación
            $table->enum("cnl_por_reserva", ['PACIENTE', 'DOCTOR', 'ADMIN', 'SISTEMA'])->nullable(); // quién canceló
            $table->tinyInteger("est_reserva")->default(1); 
            /*
                1: Pendiente - Recién creada / esperada de comprobante de pago
                2: Confirmada - Cita confirmada por pago o por la clínica
                3: Atendida - Cita realizada por el doctor
                4: Cancelada - Cita cancelada (con al menos 24h de antelación)
                5: No Asistió - El paciente no asistió a la cita
                6: Expirada - Excedió el tiempo límite de confirmación/pago
            */
            $table->foreignId("id_paciente")
                ->constrained(table: "paciente", column: "id_paciente")
                ->onDelete("cascade");

            $table->foreignId("id_doctor")
                ->constrained(table: "doctor", column: "id_doctor")
                ->onDelete("cascade");

            $table->foreignId("id_servicio")
                ->constrained(table: "servicio", column: "id_servicio")
                ->onDelete("cascade");

            $table->softDeletes();    
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reserva');
    }
};
