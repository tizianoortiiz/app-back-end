<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Album;
use App\Models\Baby;
use App\Models\User;
use App\Services\BabyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
    }

    protected function actingUser(?User $user = null): User
    {
        $user ??= User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    protected function makeBaby(User $parent): Baby
    {
        return app(BabyService::class)->create($parent, ['name' => 'Emma', 'birth_date' => '2026-03-01']);
    }

    protected function join(Baby $baby, Role $role = Role::Grandparent): User
    {
        $user = User::factory()->create();
        app(BabyService::class)->addMember($baby, $user, $role);

        return $user;
    }

    protected function general(Baby $baby): Album
    {
        return $baby->albums()->where('system_key', 'general')->firstOrFail();
    }

    protected function personal(Baby $baby, User $user): Album
    {
        return $baby->albums()->where('system_key', 'personal:'.$user->id)->firstOrFail();
    }

    /** JPEG mínimo embebido, para no depender de la extensión GD. */
    protected function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAAAP/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AP//Z'));
    }

    protected function upload(Baby $baby, Album $album, string $name = 'foto.jpg'): int
    {
        return $this->postJson("/api/babies/$baby->id/albums/$album->id/media", ['file' => $this->photo($name)])
            ->assertCreated()->json('data.id');
    }
}
