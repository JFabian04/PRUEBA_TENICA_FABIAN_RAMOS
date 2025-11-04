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
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('original_name'); // Nombre original del archivo
            $table->string('stored_name')->unique(); // Nombre con el que se guardó (hash)
            $table->string('mime_type', 100);
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes'); // Tamaño en bytes
            $table->string('storage_path'); // Ruta relativa donde se guardó
            $table->string('disk', 20)->default('local'); // Disco de almacenamiento (local, s3, etc)
            $table->boolean('is_zip')->default(false); // Si es un archivo comprimido
            $table->json('zip_contents')->nullable(); // Contenido del zip (si aplica)
            $table->timestamps();
            $table->softDeletes(); // Borrado lógico
            
            // Índices
            $table->index('user_id');
            $table->index('extension');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
