<?php

namespace App\Http\Controllers;

use App\Models\OrganizationalScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationalScopeController extends Controller
{
    /**
     * Listado completo para el módulo CRUD de Administración / Organización
     */
    public function index()
    {
        $items = OrganizationalScope::orderBy('type')
            ->orderBy('name')
            ->get();

        return response()->json($items, 200);
    }

    /**
     * Catálogo activo agrupado por tipo (UN, CC, Departamento)
     * para llenar los selectores al crear/editar usuarios.
     */
    public function activeGrouped()
    {
        $items = OrganizationalScope::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->groupBy('type')
            ->map(function ($group) {
                return $group->map(function ($item) {
                    return $item->code
                        ? "{$item->code} - {$item->name}"
                        : $item->name;
                })->values();
            });

        return response()->json([
            'UN'           => $items->get('UN', []),
            'CC'           => $items->get('CC', []),
            'Departamento' => $items->get('Departamento', []),
        ], 200);
    }

    /**
     * Crear nuevo elemento (UN, CC o Departamento)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'        => ['required', Rule::in(['UN', 'CC', 'Departamento'])],
            'code'        => 'nullable|string|max:50',
            'name'        => [
                'required',
                'string',
                'max:150',
                Rule::unique('organizational_scopes')->where(function ($query) use ($request) {
                    return $query->where('type', $request->type)->whereNull('deleted_at');
                }),
            ],
            'description' => 'nullable|string|max:255',
            'is_active'   => 'boolean',
        ], [
            'name.unique' => 'Ya existe un registro con ese nombre dentro del mismo tipo de alcance.',
        ]);

        $item = OrganizationalScope::create([
            'type'        => $validated['type'],
            'code'        => $validated['code'] ?? null,
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active'   => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Elemento creado correctamente',
            'item'    => $item,
        ], 201);
    }

    /**
     * Actualizar elemento existente
     */
    public function update(Request $request, $id)
    {
        $item = OrganizationalScope::findOrFail($id);

        $validated = $request->validate([
            'type'        => ['required', Rule::in(['UN', 'CC', 'Departamento'])],
            'code'        => 'nullable|string|max:50',
            'name'        => [
                'required',
                'string',
                'max:150',
                Rule::unique('organizational_scopes')
                    ->ignore($item->id)
                    ->where(function ($query) use ($request) {
                        return $query->where('type', $request->type)->whereNull('deleted_at');
                    }),
            ],
            'description' => 'nullable|string|max:255',
            'is_active'   => 'boolean',
        ], [
            'name.unique' => 'Ya existe otro registro con ese nombre dentro del mismo tipo de alcance.',
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'Elemento actualizado correctamente',
            'item'    => $item,
        ], 200);
    }

    /**
     * Activar / Desactivar elemento sin afectar usuarios históricos
     */
    public function toggleStatus($id)
    {
        $item = OrganizationalScope::findOrFail($id);
        $item->is_active = ! $item->is_active;
        $item->save();

        return response()->json([
            'message' => $item->is_active ? 'Elemento activado' : 'Elemento desactivado',
            'item'    => $item,
        ], 200);
    }

    /**
     * Eliminación lógica
     */
    public function destroy($id)
    {
        $item = OrganizationalScope::findOrFail($id);
        $item->delete();

        return response()->json(['message' => 'Elemento eliminado correctamente'], 200);
    }
}