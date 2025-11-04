<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\File\FileUploadService;
use App\Services\File\StorageQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\Tag(
 *     name="Files",
 *     description="Operaciones relacionadas con la gestión de archivos"
 * )
 */
class FileController extends Controller
{
    protected FileUploadService $uploadService;
    protected StorageQuotaService $quotaService;

    public function __construct(
        FileUploadService $uploadService,
        StorageQuotaService $quotaService
    ) {
        $this->uploadService = $uploadService;
        $this->quotaService = $quotaService;
    }

    /**
     * Obtener lista de archivos del usuario autenticado
     *
     * @OA\Get(
     *     path="/api/files",
     *     summary="Listar archivos del usuario",
     *     description="Obtiene todos los archivos subidos por el usuario autenticado",
     *     operationId="getFiles",
     *     tags={"Files"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de archivos obtenida exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="files", type="array", @OA\Items(ref="#/components/schemas/File")),
     *                 @OA\Property(property="storage_info", ref="#/components/schemas/StorageInfo")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autenticado")
     * )
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();
        
        $files = $user->files()
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($file) {
                return [
                    'id' => $file->id,
                    'original_name' => $file->original_name,
                    'extension' => $file->extension,
                    'size_bytes' => $file->size_bytes,
                    'human_size' => $file->human_size,
                    'is_zip' => $file->is_zip,
                    'created_at' => $file->created_at->toISOString(),
                ];
            });

        $storageInfo = $this->quotaService->getStorageInfo($user);

        return response()->json([
            'success' => true,
            'data' => [
                'files' => $files,
                'storage_info' => $storageInfo,
            ],
        ]);
    }

    /**
     * Subir un nuevo archivo
     *
     * @OA\Post(
     *     path="/api/files/upload",
     *     summary="Subir archivo",
     *     description="Sube un archivo validando extensión, cuota y contenido ZIP",
     *     operationId="uploadFile",
     *     tags={"Files"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"file"},
     *                 @OA\Property(
     *                     property="file",
     *                     type="string",
     *                     format="binary",
     *                     description="Archivo a subir"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Archivo subido exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Archivo subido exitosamente"),
     *             @OA\Property(property="data", ref="#/components/schemas/File")
     *         )
     *     ),
     *     @OA\Response(
     *         response=413,
     *         description="Cuota de almacenamiento excedida",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="error", type="string", example="Cuota de almacenamiento (10 MB) excedida")
     *         )
     *     ),
     *     @OA\Response(
     *         response=415,
     *         description="Tipo de archivo no permitido",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="error", type="string", example="El tipo de archivo '.exe' no está permitido")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validación fallida")
     * )
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:102400', // Max 100MB
        ]);

        $user = Auth::user();
        $file = $request->file('file');

        try {
            $uploadedFile = $this->uploadService->upload($file, $user);

            return response()->json([
                'success' => true,
                'message' => 'Archivo subido exitosamente',
                'data' => [
                    'id' => $uploadedFile->id,
                    'original_name' => $uploadedFile->original_name,
                    'extension' => $uploadedFile->extension,
                    'size_bytes' => $uploadedFile->size_bytes,
                    'human_size' => $uploadedFile->human_size,
                    'is_zip' => $uploadedFile->is_zip,
                    'created_at' => $uploadedFile->created_at->toISOString(),
                ],
            ], 201);
        } catch (\App\Exceptions\FileUploadException $e) {
            return $e->render();
        }
    }

    /**
     * Descargar un archivo
     *
     * @OA\Get(
     *     path="/api/files/{id}/download",
     *     summary="Descargar archivo",
     *     description="Descarga un archivo del usuario",
     *     operationId="downloadFile",
     *     tags={"Files"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del archivo",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Archivo descargado"),
     *     @OA\Response(response=403, description="No autorizado"),
     *     @OA\Response(response=404, description="Archivo no encontrado")
     * )
     *
     * @param int $id
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|JsonResponse
     */
    public function download(int $id)
    {
        $user = Auth::user();
        $file = $user->files()->findOrFail($id);

        $filePath = $this->uploadService->getDownloadPath($file);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'error' => 'Archivo no encontrado en el almacenamiento',
            ], 404);
        }

        return response()->download($filePath, $file->original_name);
    }

    /**
     * Eliminar un archivo
     *
     * @OA\Delete(
     *     path="/api/files/{id}",
     *     summary="Eliminar archivo",
     *     description="Elimina un archivo del usuario",
     *     operationId="deleteFile",
     *     tags={"Files"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID del archivo",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Archivo eliminado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Archivo eliminado exitosamente")
     *         )
     *     ),
     *     @OA\Response(response=403, description="No autorizado"),
     *     @OA\Response(response=404, description="Archivo no encontrado")
     * )
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $user = Auth::user();
        $file = $user->files()->findOrFail($id);

        $this->uploadService->delete($file);

        return response()->json([
            'success' => true,
            'message' => 'Archivo eliminado exitosamente',
        ]);
    }

    /**
     * Obtener información de almacenamiento del usuario
     *
     * @OA\Get(
     *     path="/api/files/storage-info",
     *     summary="Información de almacenamiento",
     *     description="Obtiene información sobre el uso de almacenamiento del usuario",
     *     operationId="getStorageInfo",
     *     tags={"Files"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Información obtenida exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/StorageInfo")
     *         )
     *     )
     * )
     *
     * @return JsonResponse
     */
    public function storageInfo(): JsonResponse
    {
        $user = Auth::user();
        $storageInfo = $this->quotaService->getStorageInfo($user);

        return response()->json([
            'success' => true,
            'data' => $storageInfo,
        ]);
    }
}
