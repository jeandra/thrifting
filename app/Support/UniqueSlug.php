<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UniqueSlug
{
    /**
     * Builds a URL slug that is unique in the model's table, including soft-deleted rows.
     *
     * @param  class-string<Model>  $model
     */
    public static function for(string $model, string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'item';
        $candidate = $slug;
        $suffix = 2;
        $table = (new $model)->getTable();

        while (DB::table($table)
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $slug.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
