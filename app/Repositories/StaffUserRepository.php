<?php

namespace App\Repositories;

use App\Models\StaffUser;
use Illuminate\Support\Collection;

class StaffUserRepository
{
    /**
     * Retrieve all staff users belonging to a tenant.
     *
     * @param string $tenantId The tenant identifier.
     *
     * @return Collection<int, StaffUser>
     */
    public function getAll(string $tenantId): Collection
    {
        return StaffUser::where('tenant_id', $tenantId)->get();
    }


    /**
     * Find a staff user by id, within the logged-in user's tenant.
     *
     * The tenant filter (TenantScope) applies, so a staff user
     * from another tenant counts as not found.
     *
     * @param string $id The staff user's id.
     *
     * @return StaffUser
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If no staff user with this id exists in the tenant (Laravel answers 404).
     */
    public function getById(string $id): StaffUser
    {
        return StaffUser::findOrFail($id);
    }
}
