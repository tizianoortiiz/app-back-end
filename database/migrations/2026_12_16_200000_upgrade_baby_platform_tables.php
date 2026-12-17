<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('babies', function (Blueprint $table) {
            $table->string('gender', 20)->nullable()->after('birth_date');
        });

        Schema::table('baby_members', function (Blueprint $table) {
            $table->timestamp('joined_at')->nullable()->after('role');
        });
        DB::table('baby_members')->update(['joined_at' => DB::raw('created_at')]);

        Schema::table('baby_invitations', function (Blueprint $table) {
            // Email mientras la invitación está pendiente: el índice único evita duplicados.
            $table->string('pending_email')->nullable()->after('email');
            $table->foreignId('accepted_by')->nullable()->after('accepted_at')->constrained('users')->nullOnDelete();
            $table->unique(['baby_id', 'pending_email']);
        });

        Schema::table('albums', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('created_by')->constrained('users')->cascadeOnDelete();
            // 'general' o 'personal:{user_id}'; NULL en los álbumes personalizados.
            $table->string('system_key', 40)->nullable()->after('type');
            $table->string('description', 500)->nullable()->after('title');
            $table->unique(['baby_id', 'system_key']);
        });
        $used = [];
        foreach (DB::table('albums')->whereIn('type', ['general', 'personal'])->orderBy('id')->get() as $album) {
            $owner = $album->type === 'personal' ? $album->created_by : null;
            $key = $owner ? "personal:$owner" : 'general';

            if (! isset($used[$album->baby_id][$key])) {
                DB::table('albums')->where('id', $album->id)->update(['owner_id' => $owner, 'system_key' => $key]);
                $used[$album->baby_id][$key] = true;
            }
        }

        Schema::table('baby_media', function (Blueprint $table) {
            $table->unsignedBigInteger('baby_id')->nullable()->after('id');
            $table->string('disk', 40)->default('media')->after('uploaded_by');
            $table->string('type', 10)->default('photo')->after('mime_type');
        });

        // Relación intermedia: un archivo en varios álbumes sin duplicarlo.
        Schema::create('album_media', function (Blueprint $table) {
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('baby_media')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['album_id', 'media_id']);
        });

        // Conserva los archivos que ya existan antes de quitar baby_media.album_id.
        foreach (DB::table('baby_media')->orderBy('id')->get() as $media) {
            DB::table('baby_media')->where('id', $media->id)->update([
                'baby_id' => DB::table('albums')->where('id', $media->album_id)->value('baby_id'),
                'disk' => 'local',
                'type' => str_starts_with($media->mime_type, 'video/') ? 'video' : 'photo',
            ]);
            DB::table('album_media')->insert([
                'album_id' => $media->album_id, 'media_id' => $media->id,
                'created_at' => $media->created_at, 'updated_at' => $media->updated_at,
            ]);
        }

        Schema::table('baby_media', function (Blueprint $table) {
            $table->dropForeign(['album_id']);
            $table->dropColumn('album_id');
        });

        Schema::table('baby_media', function (Blueprint $table) {
            $table->unsignedBigInteger('baby_id')->nullable(false)->change();
            $table->foreign('baby_id')->references('id')->on('babies')->cascadeOnDelete();
            $table->index(['baby_id', 'captured_at']);
        });
    }
};
