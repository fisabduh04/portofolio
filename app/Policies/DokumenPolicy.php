<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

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
        return ($this->viewAny($user) || $this->employeeAccess($user, $dokumen)) && ! $dokumen->trashed() && $dokumen->status === 'ready';
    }

    public function update(User $user, Dokumen $dokumen): bool
    {
        return $this->view($user, $dokumen);
    }

    public function delete(User $user, Dokumen $dokumen): bool
    {
        return ($this->viewAny($user) || $this->employeeAccess($user, $dokumen)) && ! $dokumen->trashed();
    }

    public function restore(User $user, Dokumen $dokumen): bool
    {
        return ($this->viewAny($user) || $this->employeeAccess($user, $dokumen)) && $dokumen->trashed();
    }

    public function forceDelete(User $user, Dokumen $dokumen): bool
    {
        return $this->viewAny($user) && $dokumen->trashed();
    }

    private function employeeAccess(User $user, Dokumen $dokumen): bool
    {
        return $dokumen->pegawai_id !== null && $dokumen->pegawai !== null
            && Gate::forUser($user)->allows('manageDocuments', $dokumen->pegawai);
    }
}
