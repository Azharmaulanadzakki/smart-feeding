<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Pencarian teks pada kolom yang ditentukan model.
 *
 * Memakai pola LIKE '%kata%' agar pengguna dapat menemukan kata di tengah nama
 * (mis. "Alpha" pada "Kolam Alpha"). Pola ini tidak memakai index B-Tree,
 * karena itu query selalu dibatasi lebih dulu oleh scope kepemilikan/filter
 * (farm_id, pond_id, status) yang memiliki index komposit. Untuk dataset yang
 * jauh lebih besar, FULLTEXT index dapat ditambahkan tanpa mengubah API scope.
 */
trait Searchable
{
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        /** @var array<int, string> $columns */
        $columns = property_exists($this, 'searchable') ? $this->searchable : ['name'];

        $query->where(function (Builder $query) use ($columns, $term) {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', '%'.$term.'%');
            }
        });
    }
}
