<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatchUserRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * Listar usuarios con filtros opcionales (username, email) y paginación.
     * Query param trashed=true para listar solo eliminados (soft deleted).
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'username' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'max:255'],
            'trashed' => ['sometimes', 'boolean'],
        ]);

        $query = User::query();

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('username')) {
            $query->where('username', 'like', '%' . $request->username . '%');
        }
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        $users = $query->orderBy('id')->paginate(15);

        return response()->json(UserResource::collection($users));
    }

    /**
     * Crear usuario. hiring_date por defecto = hoy si no se envía.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['password'] = $data['password'] ?? Str::random(8);
        if (! isset($data['hiring_date'])) {
            $data['hiring_date'] = now()->toDateString();
        }

        $user = User::create($data);

        return response()->json(UserResource::make($user), 201);
    }

    /**
     * Detalle de un usuario. 404 si no existe.
     */
    public function show(string $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        return response()->json(UserResource::make($user));
    }

    /**
     * Actualización completa (PUT). Todos los campos requeridos.
     */
    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $user->update($request->validated());

        return response()->json(UserResource::make($user->fresh()));
    }

    /**
     * Actualización parcial (PATCH). Solo los campos enviados.
     */
    public function patch(PatchUserRequest $request, string $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $user->update($request->validated());

        return response()->json(UserResource::make($user->fresh()));
    }

    /**
     * Eliminar usuario (soft delete).
     */
    public function destroy(string $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $user->delete();

        return response()->json(['message' => 'El usuario ha sido eliminado correctamente.']);
    }

    /**
     * Restaurar usuario eliminado (soft deleted).
     */
    public function restore(string $id): JsonResponse
    {
        $user = User::onlyTrashed()->find($id);

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $user->restore();

        return response()->json(['message' => 'Usuario restaurado correctamente.']);
    }
}
