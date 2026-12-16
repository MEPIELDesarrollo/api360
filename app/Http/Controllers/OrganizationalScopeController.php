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
        $items = OrganizationalScope::with('parent:id,code,name')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return response()->json($items, 200);
    }

    /**
     * Catálogo activo agrupado por tipo (UN / CC, Area)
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
            'UN / CC' => $items->get('UN / CC', []),
            'Area'    => $items->get('Area', []),
        ], 200);
    }

    /**
     * Crear nuevo elemento (UN / CC o Area)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'      => ['required', Rule::in(['UN / CC', 'Area'])],
            'parent_id' => [
                Rule::requiredIf($request->type === 'Area'),
                'nullable',
                'integer',
                Rule::exists('organizational_scopes', 'id')->where(function ($query) {
                    return $query->where('type', 'UN / CC')->whereNull('deleted_at');
                }),
            ],
            'code'      => 'nullable|string|max:50',
            'name'      => [
                'required',
                'string',
                'max:150',
                Rule::unique('organizational_scopes')->where(function ($query) use ($request) {
                    return $query->where('type', $request->type)->whereNull('deleted_at');
                }),
            ],
            'is_active' => 'boolean',
        ], [
            'parent_id.required' => 'Debes seleccionar el UN / CC al que pertenece el Área.',
            'name.unique'        => 'Ya existe un registro con ese nombre dentro del mismo tipo de alcance.',
        ]);

        $item = OrganizationalScope::create([
            'type'      => $validated['type'],
            'parent_id' => $validated['type'] === 'Area' ? $validated['parent_id'] : null,
            'code'      => $validated['code'] ?? null,
            'name'      => $validated['name'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Elemento creado correctamente',
            'item'    => $item->load('parent:id,code,name'),
        ], 201);
    }

    /**
     * Actualizar elemento existente
     */
    public function update(Request $request, $id)
    {
        $item = OrganizationalScope::findOrFail($id);

        $validated = $request->validate([
            'type'      => ['required', Rule::in(['UN / CC', 'Area'])],
            'parent_id' => [
                Rule::requiredIf($request->type === 'Area'),
                'nullable',
                'integer',
                Rule::exists('organizational_scopes', 'id')->where(function ($query) {
                    return $query->where('type', 'UN / CC')->whereNull('deleted_at');
                }),
            ],
            'code'      => 'nullable|string|max:50',
            'name'      => [
                'required',
                'string',
                'max:150',
                Rule::unique('organizational_scopes')
                    ->ignore($item->id)
                    ->where(function ($query) use ($request) {
                        return $query->where('type', $request->type)->whereNull('deleted_at');
                    }),
            ],
            'is_active' => 'boolean',
        ], [
            'parent_id.required' => 'Debes seleccionar el UN / CC al que pertenece el Área.',
            'name.unique'        => 'Ya existe otro registro con ese nombre dentro del mismo tipo de alcance.',
        ]);

        $validated['parent_id'] = $validated['type'] === 'Area' ? $validated['parent_id'] : null;

        $item->update($validated);

        return response()->json([
            'message' => 'Elemento actualizado correctamente',
            'item'    => $item->load('parent:id,code,name'),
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
            'item'    => $item->load('parent:id,code,name'),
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