<?php

namespace App\Modules\Mosques\Application;

use App\Models\Mosque;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListPublicMosques
{
    public function handle(?string $search, ?string $city, int $perPage): LengthAwarePaginator
    {
        return Mosque::query()
            ->publiclyVisible()
            ->when($search, fn (Builder $query, string $term) => $query->whereLike('name', '%'.SearchTerm::escape($term).'%'))
            ->when($city, fn (Builder $query, string $value) => $query->whereLike('city', SearchTerm::escape($value)))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
