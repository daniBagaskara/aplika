<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class SchoolScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::hasUser()) {
            return;
        }

        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null || $user->isSuperAdmin()) {
            return;
        }

        if ($user->school_id !== null) {
            $builder->where($model->qualifyColumn('school_id'), $user->school_id);

            return;
        }

        // Fail-closed: non-super-admin without a school_id must never read tenant records.
        $builder->whereRaw('1 = 0');
    }
}
