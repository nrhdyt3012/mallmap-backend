<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $role): User
    {
        return Sanctum::actingAs(User::factory()->create(['role' => $role]));
    }

    private array $person = ['name' => 'Budi', 'gender' => 'laki-laki', 'email' => 'budi@mail.com', 'password' => 'rahasia123'];

    public function test_there_is_no_public_registration_and_no_viewer_account(): void
    {
        $this->postJson('/api/register', $this->person)->assertNotFound();
        $this->as('superadmin');
        $this->postJson('/api/admin/users', $this->person + ['role' => 'viewer'])->assertJsonValidationErrors('role');
    }

    public function test_viewer_cannot_manage_content_or_users(): void
    {
        $this->as('viewer');
        $this->postJson('/api/admin/categories', ['name' => 'X'])->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/me')->assertOk();
    }

    public function test_admin_manages_content_but_not_users(): void
    {
        $this->as('admin');
        $this->postJson('/api/admin/categories', ['name' => 'X'])->assertCreated();
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_only_one_superadmin(): void
    {
        $this->as('superadmin');
        $this->postJson('/api/admin/users', $this->person + ['role' => 'superadmin'])->assertJsonValidationErrors('role');
        $id = $this->postJson('/api/admin/users', $this->person + ['role' => 'admin'])->assertCreated()->json('id');
        $this->putJson("/api/admin/users/$id", ['role' => 'superadmin'] + $this->person)->assertJsonValidationErrors('role');
    }

    public function test_superadmin_changes_own_and_admin_passwords(): void
    {
        $me = $this->as('superadmin');
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$me, $admin] as $user) {
            $this->putJson("/api/admin/users/{$user->id}", [
                'name' => 'N', 'gender' => 'laki-laki', 'email' => $user->email,
                'role' => $user->role, 'password' => 'sandiBaru123',
            ])->assertOk();
            $this->assertTrue(Hash::check('sandiBaru123', $user->fresh()->password));
        }
        $this->deleteJson("/api/admin/users/{$me->id}")->assertUnprocessable();
    }

    public function test_guest_is_rejected(): void
    {
        $this->postJson('/api/admin/categories', ['name' => 'X'])->assertUnauthorized();
    }
}
