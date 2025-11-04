<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * @OA\Tag(
 *     name="Admin - Users",
 *     description="Gestión de usuarios (solo administradores)"
 * )
 */
class UserController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/users",
     *     tags={"Admin - Users"},
     *     summary="Listar todos los usuarios",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Lista de usuarios")
     * )
     */
    public function index()
    {
        $users = User::with(['role', 'groups', 'files'])
            ->withCount('files')
            ->get()
            ->map(function ($user) {
                // Obtener cuota del usuario
                $userQuota = \App\Models\StorageQuota::where('quota_type', 'user')
                    ->where('user_id', $user->id)
                    ->first();
                
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->name ?? null,
                    'role_id' => $user->role_id,
                    'is_active' => $user->is_active,
                    'groups' => $user->groups->map(function($group) {
                        return [
                            'id' => $group->id,
                            'name' => $group->name
                        ];
                    }),
                    'files_count' => $user->files_count,
                    'storage_used' => $user->getTotalStorageUsed(),
                    'storage_quota' => $userQuota ? $userQuota->quota_bytes : $user->getStorageQuota(),
                    'quota_active' => $userQuota ? $userQuota->is_active : false,
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users",
     *     tags={"Admin - Users"},
     *     summary="Crear nuevo usuario",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","role_id"},
     *             @OA\Property(property="name", type="string", example="Juan Pérez"),
     *             @OA\Property(property="email", type="string", example="juan@example.com"),
     *             @OA\Property(property="password", type="string", example="password123"),
     *             @OA\Property(property="role_id", type="integer", example=2),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Usuario creado exitosamente")
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'is_active' => 'boolean',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $validated['is_active'] ?? true;

        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado exitosamente',
            'data' => $user->load('role')
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Obtener detalles de un usuario",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Detalles del usuario")
     * )
     */
    public function show(User $user)
    {
        return response()->json([
            'success' => true,
            'data' => $user->load(['role', 'groups', 'files'])
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Actualizar usuario",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="email", type="string"),
     *             @OA\Property(property="password", type="string"),
     *             @OA\Property(property="role_id", type="integer"),
     *             @OA\Property(property="is_active", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Usuario actualizado exitosamente")
     * )
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|string|min:6',
            'role_id' => 'sometimes|exists:roles,id',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado exitosamente',
            'data' => $user->load('role')
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Eliminar usuario",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Usuario eliminado exitosamente")
     * )
     */
    public function destroy(User $user)
    {
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado exitosamente'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users/{id}/groups",
     *     tags={"Admin - Users"},
     *     summary="Asignar grupos a un usuario",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"group_ids"},
     *             @OA\Property(property="group_ids", type="array", @OA\Items(type="integer"), example={1,2})
     *         )
     *     ),
     *     @OA\Response(response=200, description="Grupos asignados exitosamente")
     * )
     */
    public function assignGroups(Request $request, User $user)
    {
        $validated = $request->validate([
            'group_ids' => 'required|array',
            'group_ids.*' => 'exists:groups,id'
        ]);

        $user->groups()->sync($validated['group_ids']);

        return response()->json([
            'success' => true,
            'message' => 'Grupos asignados exitosamente',
            'data' => $user->load('groups')
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/users/{id}/quota",
     *     tags={"Admin - Users"},
     *     summary="Actualizar cuota de almacenamiento del usuario",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"quota_mb","is_active"},
     *             @OA\Property(property="quota_mb", type="number", example=25),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Cuota actualizada exitosamente")
     * )
     */
    public function updateQuota(Request $request, User $user)
    {
        $validated = $request->validate([
            'quota_mb' => 'required|numeric|min:1',
            'is_active' => 'required|boolean',
        ]);

        // Buscar o crear la cuota del usuario
        $quota = \App\Models\StorageQuota::updateOrCreate(
            [
                'quota_type' => 'user',
                'user_id' => $user->id,
            ],
            [
                'quota_bytes' => $validated['quota_mb'] * 1048576,
                'is_active' => $validated['is_active'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Cuota del usuario actualizada exitosamente',
            'data' => [
                'id' => $quota->id,
                'quota_mb' => round($quota->quota_bytes / 1048576, 2),
                'is_active' => $quota->is_active,
            ]
        ]);
    }
}

