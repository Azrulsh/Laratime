<?php

namespace App\Services;

use App\Role;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RoleManagement
{
    public function delete(array $ids)
    {
        DB::transaction(function () use ($ids) {
            $roles = Role::whereIn('id', $ids)->lockForUpdate()->get();
            if ($roles->count() !== count($ids)) {
                abort(404, 'One or more selected records are unavailable. Nothing was deleted.');
            }
            if ($roles->contains('id', 1) || User::withTrashed()->whereIn('role_id', $ids)->exists()) {
                throw new ValidationException(Validator::make(['role' => false], ['role' => 'accepted'], [
                    'role.accepted' => 'The administrator role and roles assigned to accounts cannot be deleted.',
                ]));
            }
            foreach ($roles as $role) {
                $role->delete();
            }
        });
    }
}
