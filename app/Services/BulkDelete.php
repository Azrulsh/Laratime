<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BulkDelete
{
    public function delete($modelClass, array $ids, $actor)
    {
        DB::transaction(function () use ($modelClass, $ids, $actor) {
            $model = new $modelClass;
            $query = $model->newQuery();
            if (method_exists($model, 'scopeVisibleTo')) {
                $query->visibleTo($actor);
            }
            $entries = $query->whereIn('id', $ids)->lockForUpdate()->get();
            if ($entries->count() !== count($ids)) {
                abort(404, 'One or more selected records are unavailable. Nothing was deleted.');
            }
            foreach ($entries as $entry) {
                $entry->delete();
            }
        });
    }
}
