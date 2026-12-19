<?php

namespace App\Repositories;

use App\Models\Clinic;
use Illuminate\Support\Collection;

/**
 * Data access for clinics.
 *
 * Every query goes through the Clinic model, so TenantScope
 * limits results to the authenticated user's tenant automatically.
 */
class ClinicRepository
{
    /**
     * Retrieve all clinics of the authenticated user's tenant.
     *
     * No tenant parameter is needed: TenantScope adds the
     * tenant filter to the query.
     *
     * @return Collection<int, Clinic>
     */
    public function getAll(): Collection
    {
        return Clinic::all();
    }
}