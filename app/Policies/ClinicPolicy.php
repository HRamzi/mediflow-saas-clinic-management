<?php

namespace App\Policies;

use App\Models\Clinic;
use App\Models\StaffUser;
use Illuminate\Auth\Access\Response;

class ClinicPolicy
{
    /**
     * Determine whether the user can view the list of clinics.
     *
     * Every staff member may; TenantScope limits the list
     * to the user's own tenant.
     */
    public function viewAny(StaffUser $staffUser): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the given clinic.
     *
     * TenantScope already stops other tenants at the find step;
     * this second check holds even if that first lock is ever removed.
     */
    public function view(StaffUser $staffUser, Clinic $clinic): bool
    {
        return $staffUser->tenant_id === $clinic->tenant_id;
    }

    /**
     * Determine whether the user can update the given clinic.
     *
     * Only the owner may, and only for a clinic of their own tenant.
     * TenantScope already stops other tenants at the find step;
     * the tenant comparison is the second lock.
     */
    public function update(StaffUser $staffUser, Clinic $clinic): bool
    {
        return $staffUser->role === 'owner'
            && $staffUser->tenant_id === $clinic->tenant_id;
    }
}
