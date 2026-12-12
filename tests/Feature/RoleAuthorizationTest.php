<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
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

        // Deliberately without the role middleware, so the FormRequest
        // authorization layer is exercised on its own. SubstituteBindings is
        // kept so {user} is model-bound exactly like the real API route.
        Route::middleware(\Illuminate\Routing\Middleware\SubstituteBindings::class)
            ->post('/test-role/store-user', fn (StoreUserRequest $request) => response('stored'));
        // Returning the bound model's key proves {user} was model-bound, not
        // passed through as a raw route string.
        Route::middleware(\Illuminate\Routing\Middleware\SubstituteBindings::class)
            ->put('/test-role/update-user/{user}', fn (UpdateUserRequest $request, User $user) => response($user->nip_nim));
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

    public function test_guest_is_redirected_to_login_before_the_role_check()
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

    public function test_student_token_cannot_list_create_or_show_users()
    {
        $student = $this->makeUser('24060121140001', UserRole::Mahasiswa);
        $targetAdmin = $this->makeUser('197001012000011001', UserRole::Admin);
        Sanctum::actingAs($student);

        $this->getJson('/api/user')->assertForbidden();
        $this->getJson('/api/user/' . $targetAdmin->nip_nim)->assertForbidden();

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

    public function test_user_requests_authorize_only_admin_independently_of_the_route_middleware()
    {
        $admin = $this->makeUser('197001012000011001', UserRole::Admin);
        $student = $this->makeUser('24060121140001', UserRole::Mahasiswa);
        $target = $this->makeUser('198001012005011001', UserRole::Dosen);

        $payload = [
            'nip_nim' => '24060121140005',
            'username' => 'another-user',
            'password' => 'password123',
            'role' => UserRole::Mahasiswa->value,
        ];

        $this->actingAs($student)
            ->post('/test-role/store-user', $payload)
            ->assertForbidden();

        $this->actingAs($student)
            ->put('/test-role/update-user/' . $target->nip_nim, $payload)
            ->assertForbidden();

        $this->actingAs($admin)
            ->post('/test-role/store-user', $payload)
            ->assertOk();

        // Reusing the target's own nip_nim and username is only valid when the
        // bound User is ignored by the unique rules, so this asserts both that
        // {user} was model-bound and that UpdateUserRequest handles the model.
        // nip_nim is a bigint column, so it is cast for the string validation rule.
        $targetNipNim = (string) $target->nip_nim;

        $this->actingAs($admin)
            ->put('/test-role/update-user/' . $targetNipNim, [
                'nip_nim' => $targetNipNim,
                'username' => $target->username,
                'password' => 'password123',
                'role' => UserRole::Dosen->value,
            ])
            ->assertOk()
            ->assertSee($targetNipNim);
    }
}
