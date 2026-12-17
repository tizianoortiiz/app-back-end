<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Baby;
use App\Models\User;
use App\Services\BabyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BabyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
    }

    private function actingUser(?User $user = null): User
    {
        $user ??= User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeBaby(User $parent): Baby
    {
        return app(BabyService::class)->create($parent, ['name' => 'Emma', 'birth_date' => '2026-03-01']);
    }

    public function test_create_baby_adds_parent_and_albums(): void
    {
        $user = $this->actingUser();

        $id = $this->postJson('/api/babies', ['name' => 'Emma', 'birth_date' => '2026-03-01', 'gender' => 'female'])
            ->assertCreated()->assertJsonPath('data.my_role', 'parent')->json('data.id');

        $this->assertDatabaseHas('baby_members', ['baby_id' => $id, 'user_id' => $user->id, 'role' => 'parent']);
        $this->assertDatabaseHas('albums', ['baby_id' => $id, 'type' => 'general']);
        $this->assertDatabaseHas('albums', ['baby_id' => $id, 'type' => 'personal', 'owner_id' => $user->id]);
    }

    public function test_create_validates_input(): void
    {
        $this->actingUser();

        $this->postJson('/api/babies', ['birth_date' => '01/03/2026'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'birth_date']);
    }

    public function test_list_show_and_update_own_babies(): void
    {
        $mine = $this->makeBaby($this->actingUser());
        $this->makeBaby(User::factory()->create());

        $this->getJson('/api/babies')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson("/api/babies/$mine->id")->assertOk();
        $this->putJson("/api/babies/$mine->id", ['name' => 'Emma Sofia'])->assertOk()->assertJsonPath('data.name', 'Emma Sofia');
    }

    public function test_strangers_get_not_found(): void
    {
        $baby = $this->makeBaby(User::factory()->create());
        $this->actingUser();

        $this->getJson("/api/babies/$baby->id")->assertNotFound();
        $this->putJson("/api/babies/$baby->id", ['name' => 'X'])->assertNotFound();
        $this->deleteJson("/api/babies/$baby->id")->assertNotFound();
    }

    public function test_relatives_can_view_but_not_modify(): void
    {
        $baby = $this->makeBaby(User::factory()->create());
        $relative = $this->actingUser();
        app(BabyService::class)->addMember($baby, $relative, Role::Grandparent);

        $this->getJson("/api/babies/$baby->id")->assertOk()->assertJsonPath('data.my_role', 'grandparent');
        $this->putJson("/api/babies/$baby->id", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/babies/$baby->id")->assertForbidden();
    }

    public function test_delete_removes_records_and_files(): void
    {
        $user = $this->actingUser();
        $baby = $this->makeBaby($user);
        Storage::disk('media')->put('babies/1/foto.jpg', 'x');
        $media = $baby->media()->create([
            'uploaded_by' => $user->id, 'disk' => 'media', 'path' => 'babies/1/foto.jpg',
            'original_name' => 'foto.jpg', 'mime_type' => 'image/jpeg', 'type' => 'photo', 'size' => 1,
        ]);
        $baby->albums()->first()->media()->attach($media->id);

        $this->deleteJson("/api/babies/$baby->id")->assertOk();

        Storage::disk('media')->assertMissing('babies/1/foto.jpg');
        foreach (['babies', 'baby_members', 'albums', 'baby_media', 'album_media'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
