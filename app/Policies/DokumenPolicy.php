<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Dokumen;
use App\Models\User;

class DokumenPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Dokumen $dokumen): bool
    {
        return $this->viewAny($user) && ! $dokumen->trashed() && $dokumen->status === 'ready';
    }

    public function update(User $user, Dokumen $dokumen): bool
    {
        return $this->view($user, $dokumen);
    }

    public function delete(User $user, Dokumen $dokumen): bool
    {
        return $this->viewAny($user) && ! $dokumen->trashed();
    }

    public function restore(User $user, Dokumen $dokumen): bool
    {
        return $this->viewAny($user) && $dokumen->trashed();
    }

    public function forceDelete(User $user, Dokumen $dokumen): bool
    {
        return false;
    }
}
