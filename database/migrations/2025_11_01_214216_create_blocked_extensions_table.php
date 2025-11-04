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
        Schema::create('blocked_extensions', function (Blueprint $table) {
            $table->id();
            $table->string('extension', 20)->unique(); // Extensión bloqueada (sin punto)
            $table->string('reason')->nullable(); // Razón del bloqueo
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['extension', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocked_extensions');
    }
};
