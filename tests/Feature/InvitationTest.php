<?php

namespace Tests\Feature;

use App\Models\Baby;
use App\Models\User;
use App\Services\BabyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(?User $user = null): User
    {
        $user ??= User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function invite(Baby $baby, ?string $email = 'abu@example.com'): string
    {
        return $this->postJson("/api/babies/$baby->id/invitations", ['email' => $email, 'role' => 'grandparent'])
            ->assertCreated()->json('token');
    }

    private function setUpFamily(): Baby
    {
        return app(BabyService::class)->create($this->actingUser(), ['name' => 'Emma', 'birth_date' => '2026-03-01']);
    }

    private function guest(): User
    {
        return $this->actingUser(User::factory()->create(['email' => 'abu@example.com']));
    }

    public function test_create_stores_only_the_hash(): void
    {
        $baby = $this->setUpFamily();
        $token = $this->invite($baby);

        $this->assertDatabaseHas('baby_invitations', ['token_hash' => hash('sha256', $token)]);
        $this->assertDatabaseMissing('baby_invitations', ['token_hash' => $token]);
        $list = $this->getJson("/api/babies/$baby->id/invitations")->assertOk()->getContent();
        $this->assertStringNotContainsString($token, $list);
        $this->assertStringNotContainsString('hash', $list);
    }

    public function test_accept_adds_member_and_personal_album(): void
    {
        $baby = $this->setUpFamily();
        $token = $this->invite($baby);
        $guest = $this->guest();

        $this->postJson('/api/invitations/accept', ['token' => $token])->assertOk()->assertJsonPath('data.my_role', 'grandparent');

        $this->assertDatabaseHas('baby_members', ['baby_id' => $baby->id, 'user_id' => $guest->id, 'role' => 'grandparent']);
        $this->assertDatabaseHas('albums', ['baby_id' => $baby->id, 'owner_id' => $guest->id, 'type' => 'personal']);
    }

    public function test_expired_invitation_is_rejected_and_can_be_replaced(): void
    {
        $baby = $this->setUpFamily();
        $parent = auth()->user();
        $token = $this->invite($baby);
        $this->travel(7)->days();
        $this->travel(1)->minutes();
        $this->guest();

        $this->postJson('/api/invitations/accept', ['token' => $token])->assertStatus(410);
        $this->assertDatabaseCount('baby_members', 1);

        $this->actingUser($parent);
        $this->invite($baby);
    }

    public function test_used_invitation_is_rejected(): void
    {
        $token = $this->invite($this->setUpFamily(), null);
        $this->guest();
        $this->postJson('/api/invitations/accept', ['token' => $token])->assertOk();

        $this->actingUser();
        $this->postJson('/api/invitations/accept', ['token' => $token])->assertConflict();
        $this->assertDatabaseCount('baby_members', 2);
    }

    public function test_email_must_match(): void
    {
        $token = $this->invite($this->setUpFamily());
        $this->actingUser();

        $this->postJson('/api/invitations/accept', ['token' => $token])->assertForbidden();
    }

    public function test_no_duplicate_pending_invitations_and_revoke(): void
    {
        $baby = $this->setUpFamily();
        $this->invite($baby);
        $payload = ['email' => 'ABU@example.com', 'role' => 'family'];

        $this->postJson("/api/babies/$baby->id/invitations", $payload)->assertConflict();
        $this->deleteJson("/api/babies/$baby->id/invitations/{$baby->invitations()->first()->id}")->assertOk();
        $this->postJson("/api/babies/$baby->id/invitations", $payload)->assertCreated();
    }

    public function test_unknown_token(): void
    {
        $this->actingUser();

        $this->postJson('/api/invitations/accept', ['token' => str_repeat('a', 64)])->assertNotFound();
    }
}
