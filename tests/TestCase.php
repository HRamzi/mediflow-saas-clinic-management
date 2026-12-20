<?php

namespace Tests;

use App\Models\StaffUser;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Log the given staff user in for the next requests, through Sanctum.
     */
    protected function actingAsStaff(StaffUser $staffUser): static
    {
        return $this->actingAs($staffUser, 'sanctum');
    }
}
