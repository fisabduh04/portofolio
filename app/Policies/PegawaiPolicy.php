<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && in_array($user->role, [UserRole::Admin, UserRole::Operator, UserRole::Kepala, UserRole::Staff], true);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $this->viewAny($user) || ((bool) $user->is_active && $user->role !== UserRole::Siswa
            && $user->pegawai_id !== null && (int) $user->pegawai_id === (int) $pegawai->id);
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $this->view($user, $pegawai);
    }

    public function manageDocuments(User $user, Pegawai $pegawai): bool
    {
        return $this->view($user, $pegawai);
    }

    public function updateEmail(User $user, Pegawai $pegawai): bool
    {
        if (! $this->update($user, $pegawai)) {
            return false;
        }
        if (! $pegawai->exists) {
            return $this->create($user);
        }
        $account = $pegawai->user;
        if ($account === null || $account->is($user)) {
            return true;
        }

        return Gate::forUser($user)->allows('manage', $account)
            || ($user->role === UserRole::Staff && in_array($account->role, [UserRole::Guru, UserRole::Staff], true));
    }

    public function delete(User $user, Pegawai $pegawai): bool
    {
        return (bool) $user->is_active && $user->isManagement();
    }
}
