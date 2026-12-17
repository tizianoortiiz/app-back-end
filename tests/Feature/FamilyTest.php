<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Baby;
use App\Models\User;
use App\Services\BabyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FamilyTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    private Baby $baby;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creator = User::factory()->create();
        $this->baby = app(BabyService::class)->create($this->creator, ['name' => 'Emma', 'birth_date' => '2026-03-01']);
    }

    private function join(Role $role = Role::Grandparent): User
    {
        $user = User::factory()->create();
        app(BabyService::class)->addMember($this->baby, $user, $role);

        return $user;
    }

    private function memberId(User $user): int
    {
        return $this->baby->members()->where('user_id', $user->id)->firstOrFail()->id;
    }

    public function test_parent_sees_all_emails_and_relative_only_their_own(): void
    {
        $relative = $this->join();
        $url = "/api/babies/{$this->baby->id}/family";

        Sanctum::actingAs($this->creator);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.user.email', $relative->email);

        Sanctum::actingAs($relative);
        $data = $this->getJson($url)->assertOk()->json('data');
        $this->assertArrayNotHasKey('email', $data[0]['user']);
        $this->assertSame($relative->email, $data[1]['user']['email']);
    }

    public function test_parent_removes_a_member_who_then_loses_access(): void
    {
        $relative = $this->join();

        Sanctum::actingAs($this->creator);
        $this->deleteJson("/api/babies/{$this->baby->id}/family/{$this->memberId($relative)}")->assertOk();

        Sanctum::actingAs($relative);
        $this->getJson("/api/babies/{$this->baby->id}")->assertNotFound();
    }

    public function test_creator_cannot_be_removed(): void
    {
        Sanctum::actingAs($this->join(Role::Parent));

        $this->deleteJson("/api/babies/{$this->baby->id}/family/{$this->memberId($this->creator)}")->assertUnprocessable();
    }

    public function test_relative_cannot_remove_members_and_strangers_see_nothing(): void
    {
        $relative = $this->join();
        $url = "/api/babies/{$this->baby->id}/family";

        Sanctum::actingAs($relative);
        $this->deleteJson("$url/{$this->memberId($this->creator)}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson($url)->assertNotFound();
    }

    public function test_member_of_another_baby_is_not_found(): void
    {
        $other = app(BabyService::class)->create(User::factory()->create(), ['name' => 'Leo', 'birth_date' => '2026-01-01']);

        Sanctum::actingAs($this->creator);
        $this->deleteJson("/api/babies/{$this->baby->id}/family/{$other->members()->first()->id}")->assertNotFound();
    }
}
