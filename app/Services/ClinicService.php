<?php

namespace App\Services;

use App\Models\Clinic;
use App\Repositories\ClinicRepository;
use Illuminate\Support\Collection;

/**
 * Business logic for clinics.
 */
class ClinicService
{
    /**
     * Create a new ClinicService instance.
     *
     * @param ClinicRepository $clinicRepository Data access for clinics.
     */
    public function __construct(
        private ClinicRepository $clinicRepository
    ) {}

    /**
     * Get all clinics of the authenticated user's tenant.
     *
     * @return Collection<int, Clinic>
     */
    public function getAll(): Collection
    {
        return $this->clinicRepository->getAll();
    }

    /**
     * Get one clinic of the authenticated user's tenant.
     *
     * @param string $id The clinic's UUID.
     *
     * @return Clinic
     */
    public function getById(string $id): Clinic
    {
        return $this->clinicRepository->getById($id);
    }
}
