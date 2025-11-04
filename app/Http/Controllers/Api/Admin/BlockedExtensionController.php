<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedExtension;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Admin - Blocked Extensions",
 *     description="Gestión de extensiones bloqueadas (solo administradores)"
 * )
 */
class BlockedExtensionController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/blocked-extensions",
     *     tags={"Admin - Blocked Extensions"},
     *     summary="Listar todas las extensiones bloqueadas",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Lista de extensiones bloqueadas")
     * )
     */
    public function index()
    {
        $extensions = BlockedExtension::orderBy('extension')->get();

        return response()->json([
            'success' => true,
            'data' => $extensions
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/blocked-extensions",
     *     tags={"Admin - Blocked Extensions"},
     *     summary="Agregar nueva extensión bloqueada",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"extension"},
     *             @OA\Property(property="extension", type="string", example="exe"),
     *             @OA\Property(property="reason", type="string", example="Archivo ejecutable potencialmente peligroso"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Extensión bloqueada exitosamente")
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'extension' => 'required|string|max:10|unique:blocked_extensions',
            'reason' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        // Remover el punto si lo incluyen
        $validated['extension'] = strtolower(str_replace('.', '', $validated['extension']));
        $validated['is_active'] = $validated['is_active'] ?? true;

        $blockedExtension = BlockedExtension::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Extensión bloqueada exitosamente',
            'data' => $blockedExtension
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/blocked-extensions/{id}",
     *     tags={"Admin - Blocked Extensions"},
     *     summary="Obtener detalles de una extensión bloqueada",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Detalles de la extensión")
     * )
     */
    public function show(BlockedExtension $blockedExtension)
    {
        return response()->json([
            'success' => true,
            'data' => $blockedExtension
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/blocked-extensions/{id}",
     *     tags={"Admin - Blocked Extensions"},
     *     summary="Actualizar extensión bloqueada",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="extension", type="string"),
     *             @OA\Property(property="reason", type="string"),
     *             @OA\Property(property="is_active", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Extensión actualizada exitosamente")
     * )
     */
    public function update(Request $request, BlockedExtension $blockedExtension)
    {
        $validated = $request->validate([
            'extension' => 'sometimes|string|max:10|unique:blocked_extensions,extension,' . $blockedExtension->id,
            'reason' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['extension'])) {
            $validated['extension'] = strtolower(str_replace('.', '', $validated['extension']));
        }

        $blockedExtension->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Extensión actualizada exitosamente',
            'data' => $blockedExtension
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/blocked-extensions/{id}",
     *     tags={"Admin - Blocked Extensions"},
     *     summary="Eliminar extensión bloqueada",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Extensión eliminada exitosamente")
     * )
     */
    public function destroy(BlockedExtension $blockedExtension)
    {
        $blockedExtension->delete();

        return response()->json([
            'success' => true,
            'message' => 'Extensión desbloqueada exitosamente'
        ]);
    }
}
