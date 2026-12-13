<?php

namespace Tests\Feature;

use App\Models\StaffUser;
use App\Models\Clinic;
use App\Models\Tenant;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\StaffUserSeeder;
use Database\Seeders\TenantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Feature tests for account lockout and unlock functionality.
 *
 * Purpose:
 * - Verify accounts are automatically locked after repeated
 *   failed login attempts.
 * - Verify owners can unlock locked accounts.
 * - Verify non-authorized staff members cannot unlock accounts.
 *
 * Covered Scenarios:
 * - Three failed login attempts lock an account.
 * - Owner can unlock a locked account.
 * - Receptionist cannot unlock a locked account.
 * - Owner cannot unlock staff from another tenant (404).
 * - Unlocking an unknown staff id returns 404.
 */
class AccountLockoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seed required data before each test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            TenantSeeder::class,
            ClinicSeeder::class,
            StaffUserSeeder::class,
        ]);
    }

    /**
     * Verify that an account is automatically locked
     * after three failed login attempts.
     *
     * Process:
     * 1. Submit three failed login attempts.
     * 2. Attempt login with the correct password.
     * 3. Verify access is denied.
     *
     * Expected Result:
     * - Account becomes inactive.
     * - Login returns HTTP 401.
     *
     * @return void
     */
    public function test_account_locked_after_three_failed_attempts(): void
    {
        // Arrange & Act — three failed login attempts.
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'ahmed.meziane@cliniquebenali.dz',
                'password' => 'wrongpassword',
            ]);
        }

        // Act — attempt login with correct credentials.
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ahmed.meziane@cliniquebenali.dz',
            'password' => 'Doctor1234',
        ]);

        // Assert.
        $response->assertStatus(401);

        $user = StaffUser::withoutGlobalScopes()
            ->where('email', 'ahmed.meziane@cliniquebenali.dz')
            ->first();

        $this->assertFalse($user->is_active);
    }

    /**
     * Verify that an owner can unlock a locked account.
     *
     * Process:
     * 1. Lock a user account.
     * 2. Authenticate as an owner.
     * 3. Call the unlock endpoint.
     * 4. Verify the account becomes active.
     *
     * Expected Result:
     * - HTTP 200 OK.
     * - User account is active.
     *
     * @return void
     */
    public function test_owner_can_unlock_account(): void
    {
        // Arrange
        $owner = StaffUser::withoutGlobalScopes()
            ->where('role', 'owner')
            ->first();

        $lockedUser = StaffUser::withoutGlobalScopes()
            ->where('email', 'ahmed.meziane@cliniquebenali.dz')
            ->first();

        $lockedUser->update([
            'is_active' => false,
        ]);

        // Act
        $response = $this->actingAs($owner, 'sanctum')
            ->putJson("/api/v1/staff/users/{$lockedUser->id}/unlock");

        // Assert
        $response->assertStatus(200);

        $lockedUser->refresh();

        $this->assertTrue($lockedUser->is_active);
    }

    /**
     * Verify that a receptionist cannot unlock accounts.
     *
     * Process:
     * 1. Authenticate as a receptionist.
     * 2. Attempt to unlock a staff user.
     *
     * Expected Result:
     * - HTTP 403 Forbidden.
     * - Account remains locked.
     *
     * @return void
     */
    public function test_receptionist_cannot_unlock_account(): void
    {
        // Arrange
        $receptionist = StaffUser::withoutGlobalScopes()
            ->where('role', 'receptionist')
            ->first();

        $lockedUser = StaffUser::withoutGlobalScopes()
            ->where('email', 'ahmed.meziane@cliniquebenali.dz')
            ->first();

        $lockedUser->update([
            'is_active' => false,
        ]);

        // Act
        $response = $this->actingAs($receptionist, 'sanctum')
            ->putJson("/api/v1/staff/users/{$lockedUser->id}/unlock");

        // Assert
        $response->assertStatus(403);

        $lockedUser->refresh();

        $this->assertFalse($lockedUser->is_active);
    }


    /**
     * Verify that an owner cannot unlock a staff member
     *
     * Process:
     * 1. Create a second tenant with a clinic and a locked receptionist.
     * 2. Authenticate as the first tenant's owner.
     * 3. Try to unlock the other tenant's receptionist.
     *
     * Expected Result:
     * - HTTP 404: the other tenant's staff is invisible.
     * - The account stays locked.
     *
     * @return void
     */
    public function test_owner_cannot_unlock_staff_from_another_tenant(): void
    {
        // Arrange — Karim, owner of Clinique Benali (from the seeders)
        $karim = StaffUser::withoutGlobalScopes()
            ->where('email', 'karim@cliniquebenali.dz')
            ->first();

        // Arrange — a second tenant (the seeders only create Benali)
        $amina = Tenant::create([
            'name'              => 'Clinique Amina',
            'owner_name'        => 'Dr. Amina Haddad',
            'email'             => 'contact@cliniqueamina.dz',
            'phone'             => '+213660000000',
            'country'           => 'Algeria',
            'status'            => 'active',
            'subscription_plan' => 'professional',
        ]);

        $aminaClinic = Clinic::create([
            'tenant_id'                   => $amina->id,
            'name'                        => 'Clinique Amina Algiers',
            'city'                        => 'Algiers',
            'address'                     => '12 Rue Krim Belkacem, Algiers',
            'phone_number'                => '+213660000001',
            'email'                       => 'algiers@cliniqueamina.dz',
            'operating_hours_start'       => '08:00:00',
            'operating_hours_end'         => '18:00:00',
            'min_receptionists_per_shift' => 2,
            'min_nurses_per_shift'        => 3,
            'min_doctors_per_shift'       => 2,
            'status'                      => 'active',
        ]);

        $yasmine = StaffUser::create([
            'tenant_id'      => $amina->id,
            'home_clinic_id' => $aminaClinic->id,
            'first_name'     => 'Yasmine',
            'last_name'      => 'Saadi',
            'phone_number'   => '+213660000010',
            'email'          => 'yasmine@cliniqueamina.dz',
            'password_hash'  => Hash::make('Recep1234'),
            'role'           => 'receptionist',
            'is_active'      => false,
        ]);

        // Act
        $response = $this->actingAs($karim, 'sanctum')
            ->putJson("/api/v1/staff/users/{$yasmine->id}/unlock");

        // Assert
        $response->assertStatus(404);

        $yasmine->refresh();
        $this->assertFalse($yasmine->is_active);
    }

    /**
     * Verify that unlocking an unknown staff id returns 404
     * instead of crashing with 500.
     *
     * Expected Result:
     * - HTTP 404 Not Found.
     *
     * @return void
     */
    public function test_unlock_unknown_staff_returns_404(): void
    {
        // Arrange — Karim, owner of Clinique Benali (from the seeders)
        $karim = StaffUser::withoutGlobalScopes()
            ->where('email', 'karim@cliniquebenali.dz')
            ->first();

        // Act
        $response = $this->actingAs($karim, 'sanctum')
            ->putJson("/api/v1/staff/users/00000000-0000-0000-0000-000000000000/unlock");

        // Assert
        $response->assertStatus(404);
    }
}
