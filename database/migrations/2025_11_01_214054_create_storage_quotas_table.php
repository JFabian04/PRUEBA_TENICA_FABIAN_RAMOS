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
        Schema::create('storage_quotas', function (Blueprint $table) {
            $table->id();
            $table->enum('quota_type', ['global', 'group', 'user']); // Tipo de cuota
            $table->foreignId('group_id')->nullable()->constrained()->onDelete('cascade'); // Si es por grupo
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade'); // Si es por usuario
            $table->unsignedBigInteger('quota_bytes'); // Límite en bytes
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Índices para búsquedas rápidas
            $table->index(['quota_type', 'is_active']);
            $table->index('user_id');
            $table->index('group_id');
            
            // Solo puede haber una cuota global activa
            $table->unique(['quota_type', 'group_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('storage_quotas');
    }
};
