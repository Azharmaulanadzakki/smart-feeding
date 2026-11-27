<?php

namespace App\Services;

use App\DataStructures\Tree;
use App\Models\Farm;
use App\Models\Pond;
use App\Models\User;

/**
 * Menyusun hierarki Peternakan -> Area -> Kolam -> Perangkat menjadi
 * struktur Tree native PHP untuk visualisasi dan penelusuran rekursif.
 */
class FarmHierarchyService
{
    public function forUser(User $user): Tree
    {
        $farms = Farm::query()
            ->visibleTo($user)
            ->with([
                'areas:id,farm_id,name',
                'ponds' => fn ($query) => $query->select('id', 'farm_id', 'farm_area_id', 'name', 'status', 'fish_count'),
                'ponds.devices' => fn ($query) => $query->select('id', 'pond_id', 'device_code', 'status'),
            ])
            ->orderBy('name')
            ->get(['id', 'name']);

        $tree = new Tree;

        $root = $tree->insert(null, 'root', $user->isAdmin() ? 'Seluruh Peternakan' : 'Peternakan Saya');

        foreach ($farms as $farm) {
            $farmNode = $tree->insert($root->id, "farm-{$farm->id}", $farm->name, [
                'type' => 'farm',
                'ponds' => $farm->ponds->count(),
            ]);

            foreach ($farm->areas as $area) {
                $areaNode = $tree->insert($farmNode->id, "area-{$area->id}", $area->name, [
                    'type' => 'area',
                ]);

                $this->attachPonds($tree, $areaNode->id, $farm->ponds->where('farm_area_id', $area->id));
            }

            $this->attachPonds($tree, $farmNode->id, $farm->ponds->whereNull('farm_area_id'));
        }

        return $tree;
    }

    /**
     * @param  iterable<int, Pond>  $ponds
     */
    private function attachPonds(Tree $tree, string $parentId, iterable $ponds): void
    {
        foreach ($ponds as $pond) {
            $pondNode = $tree->insert($parentId, "pond-{$pond->id}", $pond->name, [
                'type' => 'pond',
                'status' => $pond->status->value,
                'fish' => (int) $pond->fish_count,
            ]);

            foreach ($pond->devices as $device) {
                $tree->insert($pondNode->id, "device-{$device->id}", $device->device_code, [
                    'type' => 'device',
                    'status' => $device->status->value,
                ]);
            }
        }
    }
}
