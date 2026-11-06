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
        Schema::create('pago', function (Blueprint $table) {
            $table->id("id_pago");
            
            $table->foreignId("id_reserva")
                ->constrained(table: "reserva", column: "id_reserva")
                ->onDelete("cascade");
                
            $table->decimal("mnt_pago", 10, 2);
            $table->decimal('mnt_esperado_pago', 10, 2)->nullable(); // tarifa del servicio al registrar la reserva
            $table->string("met_pago", 50); // YAPE, PLIN, TRANSFERENCIA, SALDO_FAVOR, TARJETA, EFECTIVO
            $table->string("url_com_pago", 255)->nullable(); // URL / Ruta del voucher Yape/Plin
            $table->string("num_ope_pago", 100)->nullable(); // Número de operación de Yape/Plin/Banco
            $table->string("pas_pago", 50)->default("MANUAL"); // MANUAL, MERCADOPAGO, STRIPE, SISTEMA
            $table->string("id_txn_pago", 255)->nullable(); // ID externo de transacción pasarela
            
            $table->tinyInteger("est_pago")->default(1);
            /*
                1: Pendiente de Revisión / Procesando
                2: Aprobado
                3: Convertido en Crédito (Saldo a Favor)
                4: Rechazado
            */

            $table->timestamp("fch_rev_pago")->nullable(); // Fecha/hora de revisión por administración
            $table->foreignId('id_usuario_revisor')
                ->nullable()
                ->constrained(table: 'usuario', column: 'id_usuario')
                ->nullOnDelete();
            $table->string("obs_rev_pago", 255)->nullable(); // Observaciones de la revisión

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pago');
    }
};
