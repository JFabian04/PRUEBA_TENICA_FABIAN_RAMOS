<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Colsubsidio File Management API",
 *     description="API para gestión de archivos con validación de cuotas, extensiones y análisis de ZIP",
 *     @OA\Contact(
 *         email="admin@colsubsidio.com"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="Servidor de desarrollo local"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Ingrese el token JWT obtenido en el login"
 * )
 *
 * @OA\Schema(
 *     schema="File",
 *     type="object",
 *     title="Archivo",
 *     description="Modelo de archivo subido",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="original_name", type="string", example="documento.pdf"),
 *     @OA\Property(property="extension", type="string", example="pdf"),
 *     @OA\Property(property="size_bytes", type="integer", example=1048576),
 *     @OA\Property(property="human_size", type="string", example="1.00 MB"),
 *     @OA\Property(property="is_zip", type="boolean", example=false),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="StorageInfo",
 *     type="object",
 *     title="Información de Almacenamiento",
 *     @OA\Property(property="quota_bytes", type="integer", nullable=true),
 *     @OA\Property(property="quota_mb", type="number", format="float", nullable=true),
 *     @OA\Property(property="used_bytes", type="integer"),
 *     @OA\Property(property="used_mb", type="number", format="float"),
 *     @OA\Property(property="available_bytes", type="integer", nullable=true),
 *     @OA\Property(property="available_mb", type="number", format="float", nullable=true),
 *     @OA\Property(property="percentage", type="number", format="float", nullable=true),
 *     @OA\Property(property="has_limit", type="boolean")
 * )
 */
abstract class Controller
{
    //
}
