<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @OA\Tag(
 *     name="Admin - Groups",
 *     description="Gestión de grupos (solo administradores)"
 * )
 */
class GroupController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/groups",
     *     tags={"Admin - Groups"},
     *     summary="Listar todos los grupos",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Lista de grupos")
     * )
     */
    public function index()
    {
        $groups = Group::withCount('users')
            ->with(['storageQuotas' => function ($query) {
                $query->where('is_active', true);
            }])
            ->get()
            ->map(function ($group) {
                $activeQuota = $group->activeQuota();
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'description' => $group->description,
                    'is_active' => $group->is_active,
                    'users_count' => $group->users_count,
                    'storage_quota' => $activeQuota ? $activeQuota->quota_bytes : null,
                    'created_at' => $group->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $groups
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/groups",
     *     tags={"Admin - Groups"},
     *     summary="Crear nuevo grupo",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Marketing"),
     *             @OA\Property(property="description", type="string", example="Equipo de marketing"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Grupo creado exitosamente")
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('groups')->where(fn($query) => $query->where('is_active', true)),
            ],
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;

        $group = Group::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Grupo creado exitosamente',
            'data' => $group
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/groups/{id}",
     *     tags={"Admin - Groups"},
     *     summary="Obtener detalles de un grupo",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Detalles del grupo")
     * )
     */
    public function show(Group $group)
    {
        return response()->json([
            'success' => true,
            'data' => $group->load(['users', 'storageQuotas'])
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/groups/{id}",
     *     tags={"Admin - Groups"},
     *     summary="Actualizar grupo",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="is_active", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Grupo actualizado exitosamente")
     * )
     */
    public function update(Request $request, Group $group)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255|unique:groups,name,' . $group->id,
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $group->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Grupo actualizado exitosamente',
            'data' => $group
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/groups/{id}",
     *     tags={"Admin - Groups"},
     *     summary="Eliminar grupo",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Grupo eliminado exitosamente")
     * )
     */
    public function destroy(Group $group)
    {
        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Grupo eliminado exitosamente'
        ]);
    }
}
