<?php

namespace App\Policies;

use App\Enums\SuratStatus;
use App\Models\Surat;
use App\Models\User;

class SuratPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'operator'], true);
    }

    public function update(User $user, Surat $surat): bool
    {
        return $surat->status === SuratStatus::Dibooking || $surat->status === SuratStatus::Terbit;
    }

    public function delete(User $user, Surat $surat): bool
    {
        return $user->isSuperAdmin();
    }
}
