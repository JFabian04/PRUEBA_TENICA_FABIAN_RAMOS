<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\StorageQuota;
use App\Services\Quota\StorageQuotaService;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Admin - Storage Quotas",
 *     description="Gestión de cuotas de almacenamiento (solo administradores)"
 * )
 */
class StorageQuotaController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/storage-quotas",
     *     tags={"Admin - Storage Quotas"},
     *     summary="Listar cuotas de almacenamiento (global y grupos)",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Lista de cuotas")
     * )
     */
    public function index(Request $request)
    {
        // Solo mostrar cuota global y cuotas de grupos
        $quotas = StorageQuota::query()
            ->whereIn('quota_type', ['global', 'group'])
            ->with(['group'])
            ->orderByRaw("FIELD(quota_type, 'global', 'group')")
            ->orderBy('id')
            ->get()
            ->map(function ($quota) {
                return [
                    'id' => $quota->id,
                    'quota_type' => $quota->quota_type,
                    'quota_bytes' => $quota->quota_bytes,
                    'quota_mb' => round($quota->quota_bytes / 1048576, 2),
                    'group' => $quota->group ? [
                        'id' => $quota->group->id,
                        'name' => $quota->group->name,
                    ] : null,
                    'is_active' => $quota->is_active,
                    'created_at' => $quota->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $quotas
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/storage-quotas/sync",
     *     tags={"Admin - Storage Quotas"},
     *     summary="Sincronizar cuotas faltantes",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Cuotas sincronizadas")
     * )
     */
    public function sync()
    {
        $service = app(StorageQuotaService::class);
        $created = $service->syncMissingQuotas();

        return response()->json([
            'success' => true,
            'message' => "Sincronización completada. {$created} cuotas creadas.",
            'created' => $created
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/storage-quotas/{id}",
     *     tags={"Admin - Storage Quotas"},
     *     summary="Obtener detalles de una cuota",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Detalles de la cuota")
     * )
     */
    public function show(StorageQuota $storageQuota)
    {
        return response()->json([
            'success' => true,
            'data' => $storageQuota->load(['user', 'group'])
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/storage-quotas/{id}",
     *     tags={"Admin - Storage Quotas"},
     *     summary="Actualizar cuota de almacenamiento",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="quota_mb", type="number"),
     *             @OA\Property(property="is_active", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Cuota actualizada exitosamente")
     * )
     */
    public function update(Request $request, StorageQuota $storageQuota)
    {
        $validated = $request->validate([
            'quota_mb' => 'sometimes|numeric|min:1',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['quota_mb'])) {
            $validated['quota_bytes'] = $validated['quota_mb'] * 1048576;
            unset($validated['quota_mb']);
        }

        $storageQuota->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Cuota actualizada exitosamente',
            'data' => [
                'id' => $storageQuota->id,
                'quota_type' => $storageQuota->quota_type,
                'quota_bytes' => $storageQuota->quota_bytes,
                'quota_mb' => round($storageQuota->quota_bytes / 1048576, 2),
                'group' => $storageQuota->group ? [
                    'id' => $storageQuota->group->id,
                    'name' => $storageQuota->group->name,
                ] : null,
                'is_active' => $storageQuota->is_active,
            ]
        ]);
    }
}

