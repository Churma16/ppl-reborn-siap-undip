<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth', 'role:' . UserRole::Admin->value])
            ->get('/test-role/admin-only', fn () => response('admin-only-ok'));

        Route::middleware(['auth', 'role:' . UserRole::Admin->value . ',' . UserRole::Departemen->value])
            ->get('/test-role/admin-or-departemen', fn () => response('multi-role-ok'));
    }

    private function makeUser(string $nipNim, UserRole $role): User
    {
        return User::create([
            'username' => 'user' . $nipNim,
            'nip_nim' => $nipNim,
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    public function test_guest_is_redirected_to_login_by_role_middleware()
    {
        $this->get('/test-role/admin-only')->assertRedirect('/login');
    }

    public function test_user_with_matching_role_passes_the_middleware()
    {
        $admin = $this->makeUser('197001012000011001', UserRole::Admin);

        $this->actingAs($admin)
            ->get('/test-role/admin-only')
            ->assertOk();
    }

    public function test_user_with_other_role_is_forbidden()
    {
        $student = $this->makeUser('24060121140001', UserRole::Mahasiswa);

        $this->actingAs($student)
            ->get('/test-role/admin-only')
            ->assertForbidden();
    }

    public function test_user_without_role_is_forbidden_instead_of_crashing()
    {
        // The role column is not nullable in the database, so an unassigned role
        // is modelled here as a user whose role attribute was never set.
        $userWithoutRole = new User([
            'username' => 'no-role',
            'nip_nim' => '199901012000011001',
            'password' => bcrypt('password'),
        ]);
        $userWithoutRole->role = null;

        $this->actingAs($userWithoutRole)
            ->get('/test-role/admin-only')
            ->assertForbidden();
    }

    public function test_middleware_accepts_any_of_multiple_roles()
    {
        $admin = $this->makeUser('197001012000011001', UserRole::Admin);
        $departmentStaff = $this->makeUser('197503032000031001', UserRole::Departemen);
        $lecturer = $this->makeUser('198001012005011001', UserRole::Dosen);

        $this->actingAs($admin)
            ->get('/test-role/admin-or-departemen')
            ->assertOk();

        $this->actingAs($departmentStaff)
            ->get('/test-role/admin-or-departemen')
            ->assertOk();

        $this->actingAs($lecturer)
            ->get('/test-role/admin-or-departemen')
            ->assertForbidden();
    }

    public function test_unauthenticated_api_request_is_rejected()
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_student_token_cannot_list_or_create_users()
    {
        $student = $this->makeUser('24060121140001', UserRole::Mahasiswa);
        Sanctum::actingAs($student);

        $this->getJson('/api/user')->assertForbidden();

        $this->postJson('/api/user', [
            'nip_nim' => '24060121140002',
            'username' => 'intruder',
            'password' => 'password123',
            'role' => UserRole::Admin->value,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['username' => 'intruder']);
    }

    public function test_lecturer_token_cannot_update_or_delete_users()
    {
        $lecturer = $this->makeUser('198001012005011001', UserRole::Dosen);
        $targetAdmin = $this->makeUser('197001012000011001', UserRole::Admin);
        Sanctum::actingAs($lecturer);

        $this->putJson('/api/user/' . $targetAdmin->nip_nim, [
            'nip_nim' => $targetAdmin->nip_nim,
            'username' => $targetAdmin->username,
            'password' => 'new-password-123',
            'role' => UserRole::Admin->value,
        ])->assertForbidden();

        $this->deleteJson('/api/user/' . $targetAdmin->nip_nim)->assertForbidden();

        $this->assertDatabaseHas('users', ['nip_nim' => $targetAdmin->nip_nim]);
    }

    public function test_admin_token_can_list_and_create_users()
    {
        $admin = $this->makeUser('197001012000011001', UserRole::Admin);
        Sanctum::actingAs($admin);

        $this->getJson('/api/user')->assertOk();

        $this->postJson('/api/user', [
            'nip_nim' => '24060121140003',
            'username' => 'new-student',
            'password' => 'password123',
            'role' => UserRole::Mahasiswa->value,
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'nip_nim' => '24060121140003',
            'username' => 'new-student',
        ]);
    }
}
