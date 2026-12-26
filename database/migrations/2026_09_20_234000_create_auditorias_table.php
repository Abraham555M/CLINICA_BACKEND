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
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id('id_auditoria');           
            $table->string('tip_evento', 20); // Evento del dominio o de autenticación (CREAR, ACTUALIZAR, LOGIN, etc.).
            $table->string('auditable_type'); // Relación polimórfica (Modelo e ID del registro auditado)
            $table->string('auditable_id', 191)->nullable(); // IDs numéricos, UUID de retenciones y accesos sin usuario conocido.
            // Valores de los campos (antes y después del cambio)
            $table->json('val_anterior')->nullable();
            $table->json('val_nuevo')->nullable();
            $table->json('contexto')->nullable(); // Origen, actor, ruta y datos adicionales del evento, sin credenciales.
            // Metadatos de red y cliente
            $table->string('dir_ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent(); // Fecha y hora del registro de auditoría
            $table->index(['auditable_type', 'auditable_id']); // Índices para consultas rápidas

            $table->foreignId('id_usuario') // Usuario que realizó la acción
                ->nullable()
                ->constrained(table: 'usuario', column: 'id_usuario')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};

