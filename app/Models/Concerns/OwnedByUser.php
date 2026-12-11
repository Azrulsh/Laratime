<?php

namespace App\Models\Concerns;

trait OwnedByUser
{
    public function scopeVisibleTo($query, $user)
    {
        if (!$user || !$user->isAdministrator()) {
            $query->where($this->getTable().'.user_id', $user ? $user->id : 0);
        }

        return $query;
    }
}
