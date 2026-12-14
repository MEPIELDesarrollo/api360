<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

trait FiltersByPermission
{
    /**
     * Filtra por una columna de texto directa en la tabla principal.
     */
    protected function applyPermissionDataFilter(Builder $query, string $basePermission, string $column): Builder
    {
        $allowedValues = $this->resolveAllowedBranchValues($basePermission);

        if ($allowedValues === null) {
            return $query;
        }

        if (empty($allowedValues)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn(DB::raw("LOWER({$column})"), $allowedValues);
    }

    /**
     * Filtra por una o más relaciones hacia catálogos (ej. option_lists: area, areas, integrationType)
     * comparando el sufijo del permiso contra `slug` o `name`.
     *
     * @param Builder      $query          Consulta Eloquent
     * @param string       $basePermission Permiso padre (ej. 'it.sistemas.catalogo.ver')
     * @param string|array $relations      Nombre(s) de la relación en el modelo (ej. ['area', 'areas'])
     */
    protected function applyPermissionRelationFilter(Builder $query, string $basePermission, string|array $relations): Builder
    {
        $allowedValues = $this->resolveAllowedBranchValues($basePermission);

        // Si no hay ramas hijas configuradas para este permiso padre, no filtra
        if ($allowedValues === null) {
            return $query;
        }

        // Si hay ramas configuradas pero el rol tiene 0 marcadas, devuelve lista vacía
        if (empty($allowedValues)) {
            return $query->whereRaw('1 = 0');
        }

        $relationList = (array) $relations;

        return $query->where(function (Builder $outer) use ($relationList, $allowedValues) {
            foreach ($relationList as $relation) {
                $outer->orWhereHas($relation, function (Builder $sub) use ($allowedValues) {
                    $sub->whereIn(DB::raw('LOWER(slug)'), $allowedValues)
                        ->orWhereIn(DB::raw('LOWER(name)'), $allowedValues);
                });
            }
        });
    }

    /**
     * Devuelve:
     * - null: si el permiso padre no tiene sub-ramas definidas en BD.
     * - array: lista en minúsculas de los sufijos permitidos para el usuario actual.
     */
    private function resolveAllowedBranchValues(string $basePermission): ?array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        $availableBranches = Permission::where('parent_name', $basePermission)
            ->pluck('name');

        if ($availableBranches->isEmpty()) {
            return null;
        }

        $userAllowedBranches = $user->getAllPermissions()
            ->pluck('name')
            ->intersect($availableBranches);

        if ($userAllowedBranches->isEmpty()) {
            return [];
        }

        return $userAllowedBranches
            ->map(fn (string $perm) => mb_strtolower(str_replace($basePermission . '.', '', $perm)))
            ->values()
            ->all();
    }
}