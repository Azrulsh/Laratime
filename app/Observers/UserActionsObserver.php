<?php

namespace App\Observers;

use App\UserAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class UserActionsObserver
{
    public function created(Model $model): void { $this->record($model, 'created'); }
    public function updated(Model $model): void { $this->record($model, 'updated'); }
    public function deleted(Model $model): void { $this->record($model, 'deleted'); }

    private function record(Model $model, string $action): void
    {
        if (Auth::check()) {
            UserAction::create(['user_id' => Auth::id(), 'action' => $action, 'action_model' => $model->getTable(), 'action_id' => $model->getKey()]);
        }
    }
}
