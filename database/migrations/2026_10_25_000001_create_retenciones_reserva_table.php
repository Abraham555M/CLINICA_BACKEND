<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retencion_reserva', function (Blueprint $table) {
            $table->uuid('id_retencion')->primary();
            $table->foreignId('id_usuario')->constrained('usuario', 'id_usuario');
            $table->foreignId('id_paciente')->constrained('paciente', 'id_paciente');
            $table->foreignId('id_doctor')->constrained('doctor', 'id_doctor');
            $table->foreignId('id_servicio')->constrained('servicio', 'id_servicio');
            $table->date('fch_reserva');
            $table->string('hor_reserva', 8);
            $table->dateTime('vence_en')->index();
            $table->timestamps();
            $table->index(['id_paciente', 'fch_reserva']);
            $table->index(['id_doctor', 'fch_reserva']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retencion_reserva');
    }
};
