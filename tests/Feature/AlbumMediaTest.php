<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\BabyMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AlbumMediaTest extends ApiTestCase
{
    public function test_parent_creates_updates_and_deletes_albums(): void
    {
        $baby = $this->makeBaby($this->actingUser());
        $base = "/api/babies/$baby->id/albums";

        $id = $this->postJson($base, ['title' => 'Primer baño'])->assertCreated()->assertJsonPath('data.type', 'custom')->json('data.id');
        $this->putJson("$base/$id", ['title' => 'Baños'])->assertOk()->assertJsonPath('data.title', 'Baños');
        $this->deleteJson("$base/$id")->assertOk();
        $this->deleteJson("$base/{$this->general($baby)->id}")->assertForbidden();
        $this->assertDatabaseCount('albums', 2);
    }

    public function test_upload_photo_stores_it_privately_without_exposing_paths(): void
    {
        $user = $this->actingUser();
        $baby = $this->makeBaby($user);
        $album = $this->general($baby);

        $response = $this->postJson("/api/babies/$baby->id/albums/$album->id/media", [
            'file' => $this->photo('foto.jpg'), 'captured_at' => '2026-05-10T12:00:00-03:00',
        ])->assertCreated()->assertJsonPath('data.original_name', 'foto.jpg')->assertJsonPath('data.uploaded_by.id', $user->id);

        $media = BabyMedia::firstOrFail();
        Storage::disk('media')->assertExists($media->path);
        $this->assertSame('15:00', $media->captured_at->format('H:i'));
        $this->assertStringNotContainsString($media->path, stripslashes($response->getContent()));
        $this->assertArrayNotHasKey('path', $response->json('data'));
    }

    public function test_upload_rejects_wrong_content_extension_and_size(): void
    {
        $baby = $this->makeBaby($this->actingUser());
        $url = "/api/babies/$baby->id/albums/{$this->general($baby)->id}/media";

        // Archivo real (no fake) para que el MIME se detecte por contenido.
        $path = tempnam(sys_get_temp_dir(), 'm');
        file_put_contents($path, '<?php echo 1;');
        $disguised = new UploadedFile($path, 'foto.jpg', 'image/jpeg', null, true);

        $this->postJson($url, ['file' => $disguised])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->postJson($url, ['file' => UploadedFile::fake()->create('x.exe', 10, 'image/jpeg')])->assertUnprocessable();
        $this->postJson($url, ['file' => UploadedFile::fake()->create('x.mp4', 102401, 'video/mp4')])->assertUnprocessable();
        $this->assertDatabaseCount('baby_media', 0);
    }

    public function test_authenticated_download_with_range_support(): void
    {
        $user = $this->actingUser();
        $baby = $this->makeBaby($user);
        $album = $this->general($baby);
        $url = "/api/babies/$baby->id/albums/$album->id/media/".$this->upload($baby, $album)."/download";
        $bytes = Storage::disk('media')->get(BabyMedia::first()->path);

        $response = $this->get($url)->assertOk()->assertHeader('content-type', 'image/jpeg')->assertDownload('foto.jpg');
        $this->assertSame($bytes, file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->get($url, ['Range' => 'bytes=0-9'])->assertStatus(206)->assertHeader('content-length', 10);
    }

    public function test_personal_albums_are_private(): void
    {
        $parent = $this->actingUser();
        $baby = $this->makeBaby($parent);
        $grandma = $this->join($baby);
        $uncle = $this->join($baby, Role::AuntUncle);
        $album = $this->personal($baby, $grandma);
        $base = "/api/babies/$baby->id/albums/$album->id";

        $this->actingUser($grandma);
        $media = $this->upload($baby, $album);

        $this->actingUser($uncle);
        foreach ([$base, "$base/media", "$base/media/$media", "$base/media/$media/download"] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->deleteJson("$base/media/$media")->assertForbidden();
        $ids = array_column($this->getJson("/api/babies/$baby->id/albums")->json('data'), 'id');
        $this->assertNotContains($album->id, $ids);

        // El padre consulta, pero no modifica.
        $this->actingUser($parent);
        $this->get("$base/media/$media/download")->assertOk();
        $this->postJson("$base/media", ['file' => $this->photo('a.jpg')])->assertForbidden();
        $this->deleteJson("$base/media/$media")->assertForbidden();
        $this->putJson($base, ['title' => 'X'])->assertForbidden();
        // Tampoco puede publicar en otro álbum algo que solo está en el personal de otra persona.
        $this->postJson("/api/babies/$baby->id/albums/{$this->general($baby)->id}/media/attach", ['media_id' => $media])->assertNotFound();
    }

    public function test_cannot_attach_media_from_a_private_album_or_another_baby(): void
    {
        $parent = $this->actingUser();
        $baby = $this->makeBaby($parent);
        $private = $this->upload($baby, $this->personal($baby, $parent));
        $otherBaby = $this->makeBaby($parent);
        $foreign = $this->upload($otherBaby, $this->general($otherBaby));
        $url = "/api/babies/$baby->id/albums/{$this->general($baby)->id}/media/attach";

        $this->actingUser($this->join($baby));
        $this->postJson($url, ['media_id' => $private])->assertNotFound();
        $this->actingUser($parent);
        $this->postJson($url, ['media_id' => $foreign])->assertNotFound();
    }

    public function test_one_file_in_many_albums_and_deleted_only_with_the_last(): void
    {
        $baby = $this->makeBaby($this->actingUser());
        $general = $this->general($baby);
        $custom = $baby->albums()->create(['type' => 'custom', 'title' => 'Navidad', 'created_by' => auth()->id()]);
        $media = $this->upload($baby, $general);
        $base = "/api/babies/$baby->id/albums";

        $this->postJson("$base/$custom->id/media/attach", ['media_id' => $media])->assertOk();
        $this->assertCount(1, Storage::disk('media')->allFiles());

        $this->deleteJson("$base/$general->id/media/$media")->assertOk()->assertJsonPath('data.permanently_deleted', false);
        $this->assertCount(1, Storage::disk('media')->allFiles());
        $this->deleteJson("$base/$custom->id/media/$media")->assertOk()->assertJsonPath('data.permanently_deleted', true);
        $this->assertCount(0, Storage::disk('media')->allFiles());
        $this->assertDatabaseCount('baby_media', 0);
    }

    public function test_deleting_an_album_moves_orphans_to_general(): void
    {
        $baby = $this->makeBaby($this->actingUser());
        $custom = $baby->albums()->create(['type' => 'custom', 'title' => 'Paseos', 'created_by' => auth()->id()]);
        $media = $this->upload($baby, $custom);

        $this->deleteJson("/api/babies/$baby->id/albums/$custom->id")->assertOk();

        $this->assertDatabaseHas('album_media', ['album_id' => $this->general($baby)->id, 'media_id' => $media]);
        $this->assertCount(1, Storage::disk('media')->allFiles());
    }

    public function test_relative_cannot_delete_others_media_in_general(): void
    {
        $baby = $this->makeBaby($this->actingUser());
        $general = $this->general($baby);
        $media = $this->upload($baby, $general);

        $this->actingUser($this->join($baby));
        $this->deleteJson("/api/babies/$baby->id/albums/$general->id/media/$media")->assertForbidden();
    }
}
