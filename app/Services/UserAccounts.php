<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UserAccounts
{
    public function update($id, array $attributes)
    {
        return DB::transaction(function () use ($id, $attributes) {
            $administrators = User::where('role_id', 1)->lockForUpdate()->get();
            $user = User::lockForUpdate()->findOrFail($id);
            if ((int) $user->role_id === 1 && (int) $attributes['role_id'] !== 1 && $administrators->count() <= 1) {
                $this->reject('The last administrator cannot be demoted.');
            }
            $user->update($attributes);

            return $user;
        });
    }

    public function delete(array $ids, $actorId)
    {
        DB::transaction(function () use ($ids, $actorId) {
            $administrators = User::where('role_id', 1)->lockForUpdate()->get();
            $users = User::whereIn('id', $ids)->lockForUpdate()->get();
            if ($users->count() !== count($ids)) {
                abort(404, 'One or more selected records are unavailable. Nothing was deleted.');
            }
            if ($users->contains('id', $actorId)) {
                $this->reject('You cannot delete your own account.');
            }
            $deletedAdmins = $users->where('role_id', 1)->count();
            if ($deletedAdmins && $administrators->count() - $deletedAdmins < 1) {
                $this->reject('The last administrator cannot be deleted.');
            }
            foreach ($users as $user) {
                $user->delete();
            }
        });
    }

    private function reject($message)
    {
        throw new ValidationException(Validator::make(['account' => false], ['account' => 'accepted'], ['account.accepted' => $message]));
    }
}
