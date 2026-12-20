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

    /**
     * Find one clinic of the authenticated user's tenant, or fail with a 404.
     *
     * TenantScope hides other tenants' clinics, so findOrFail
     * treats them exactly like ids that don't exist.
     *
     * @param string $id The clinic's UUID.
     *
     * @return Clinic
     */
    public function getById(string $id): Clinic
    {
        return Clinic::findOrFail($id);
    }

    /**
     * Save the given changes on a clinic.
     *
     * Only the keys present in $changes are written; every other
     * column keeps its value.
     *
     * @param Clinic $clinic  The clinic to update.
     * @param array  $changes The validated changes, column => new value.
     *
     * @return Clinic The same clinic, now holding the new values.
     */
    public function update(Clinic $clinic, array $changes): Clinic
    {
        $clinic->update($changes);

        return $clinic;
    }
}
