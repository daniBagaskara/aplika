<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TenantModelPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->school_id !== null;
    }

    public function view(User $user, Model $record): bool
    {
        return $this->belongsToSameTenant($user, $record);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->school_id !== null;
    }

    public function update(User $user, Model $record): bool
    {
        return $this->belongsToSameTenant($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->belongsToSameTenant($user, $record);
    }

    private function belongsToSameTenant(User $user, Model $record): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $recordSchoolId = $record->getAttribute('school_id');

        return $user->school_id !== null
            && $recordSchoolId !== null
            && (int) $user->school_id === (int) $recordSchoolId;
    }
}
