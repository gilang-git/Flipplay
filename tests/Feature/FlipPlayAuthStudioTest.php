<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayAuthStudioTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $email = null): User
    {
        return User::forceCreate([
            'name' => ucfirst($role),
            'email' => $email ?? "{$role}@example.com",
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer ' . auth('api')->login($user), 'Accept' => 'application/json'];
    }

    private function mediaPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Interstellar',
            'type' => 'movie',
            'genre' => 'Sci-Fi',
            'release_year' => 2014,
        ], $overrides);
    }

    public function test_register_ignores_role_from_request(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'role' => 'creator',
        ])->assertStatus(201)->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'role' => 'user']);
    }

    public function test_register_rejects_duplicate_email_and_short_password(): void
    {
        $this->makeUser('user');

        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'user@example.com', 'password' => '123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_returns_token_and_rejects_wrong_password(): void
    {
        $this->makeUser('user');

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'salah123'])
            ->assertStatus(401);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'password123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_in', 'user' => ['id', 'role']]);
    }

    public function test_logged_out_token_cannot_be_reused(): void
    {
        $headers = $this->headersFor($this->makeUser('user'));

        $this->getJson('/api/auth/me', $headers)->assertOk()->assertJsonPath('user.email', 'user@example.com');
        $this->postJson('/api/auth/logout', [], $headers)->assertOk();

        auth('api')->forgetUser();
        $this->getJson('/api/auth/me', $headers)->assertStatus(401);
    }

    public function test_public_routes_open_and_protected_routes_need_token(): void
    {
        $this->getJson('/api/media')->assertOk();
        $this->getJson('/api/media/999')->assertStatus(404);

        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->getJson('/api/pengguna')->assertStatus(401);
        $this->getJson('/api/studio/media')->assertStatus(401);
        $this->postJson('/api/studio/media', $this->mediaPayload())->assertStatus(401);
        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer token-palsu'])->assertStatus(401);
    }

    public function test_public_catalog_no_longer_accepts_writes(): void
    {
        $headers = $this->headersFor($this->makeUser('creator'));

        $this->postJson('/api/media', $this->mediaPayload(), $headers)->assertStatus(405);
    }

    public function test_user_role_is_forbidden_from_creator_studio(): void
    {
        $creator = $this->makeUser('creator');
        $media = $creator->media()->create($this->mediaPayload());
        $headers = $this->headersFor($this->makeUser('user'));

        $this->getJson('/api/studio/media', $headers)->assertStatus(403);
        $this->postJson('/api/studio/media', $this->mediaPayload(), $headers)->assertStatus(403);
        $this->getJson("/api/studio/media/{$media->id}", $headers)->assertStatus(403);
        $this->patchJson("/api/studio/media/{$media->id}", ['genre' => 'Drama'], $headers)->assertStatus(403);
        $this->deleteJson("/api/studio/media/{$media->id}", [], $headers)->assertStatus(403);

        // Role user tetap boleh mengakses route yang hanya butuh login
        $this->getJson('/api/pengguna', $headers)->assertOk();
    }

    public function test_creator_can_crud_content_with_thumbnail(): void
    {
        Storage::fake('public');
        $creator = $this->makeUser('creator');
        $headers = $this->headersFor($creator);

        $created = $this->post('/api/studio/media', $this->mediaPayload([
            'thumbnail' => UploadedFile::fake()->image('poster.jpg'),
        ]), $headers)->assertStatus(201)->assertJsonPath('data.creator.id', $creator->id);

        $id = $created->json('data.id');
        $oldPath = $created->json('data.thumbnail_path');
        Storage::disk('public')->assertExists($oldPath);
        $this->assertStringStartsWith('thumbnails/', $oldPath);
        $this->assertStringEndsWith('/storage/' . $oldPath, $created->json('data.thumbnail_url'));

        $this->getJson('/api/studio/media', $headers)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/studio/media/{$id}", $headers)->assertOk();
        $this->getJson("/api/media/{$id}")->assertOk()->assertJsonPath('data.thumbnail_path', $oldPath);

        $updated = $this->post("/api/studio/media/{$id}", [
            '_method' => 'PATCH',
            'genre' => 'Drama',
            'thumbnail' => UploadedFile::fake()->image('baru.png'),
        ], $headers)->assertOk()->assertJsonPath('data.genre', 'Drama')->assertJsonPath('data.title', 'Interstellar');

        $newPath = $updated->json('data.thumbnail_path');
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);

        $this->deleteJson("/api/studio/media/{$id}", [], $headers)->assertOk();
        Storage::disk('public')->assertMissing($newPath);
        $this->assertDatabaseMissing('media', ['id' => $id]);
    }

    public function test_creator_cannot_manage_other_creators_content(): void
    {
        $owner = $this->makeUser('creator');
        $media = $owner->media()->create($this->mediaPayload());
        $headers = $this->headersFor($this->makeUser('creator', 'lain@example.com'));

        $this->getJson('/api/studio/media', $headers)->assertOk()->assertJsonPath('meta.total', 0);
        $this->patchJson("/api/studio/media/{$media->id}", ['genre' => 'Horror'], $headers)->assertStatus(403);
        $this->deleteJson("/api/studio/media/{$media->id}", [], $headers)->assertStatus(403);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'genre' => 'Sci-Fi']);
    }

    public function test_studio_validation_rejects_invalid_input_and_file(): void
    {
        Storage::fake('public');
        $creator = $this->makeUser('creator');
        $creator->media()->create($this->mediaPayload());
        $headers = $this->headersFor($creator);

        $this->postJson('/api/studio/media', ['title' => ''], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'type', 'genre', 'release_year']);

        $this->postJson('/api/studio/media', $this->mediaPayload(), $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors('title');

        $this->post('/api/studio/media', $this->mediaPayload([
            'title' => 'Skrip',
            'thumbnail' => UploadedFile::fake()->create('shell.php', 10, 'text/x-php'),
        ]), $headers)->assertStatus(422)->assertJsonValidationErrors('thumbnail');

        $this->post('/api/studio/media', $this->mediaPayload([
            'title' => 'Besar',
            'thumbnail' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ]), $headers)->assertStatus(422)->assertJsonValidationErrors('thumbnail');

        $this->getJson('/api/studio/media/999', $headers)->assertStatus(404);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_catalog_lists_newest_content_first(): void
    {
        $creator = $this->makeUser('creator');
        $creator->media()->create($this->mediaPayload(['title' => 'Lama']));
        $creator->media()->create($this->mediaPayload(['title' => 'Baru']));

        $this->getJson('/api/media')->assertOk()->assertJsonPath('data.0.title', 'Baru');
        $this->getJson('/api/studio/media', $this->headersFor($creator))->assertJsonPath('data.0.title', 'Baru');
    }

    public function test_patch_rejects_emptied_fields_through_method_spoofing(): void
    {
        $creator = $this->makeUser('creator');
        $media = $creator->media()->create($this->mediaPayload());

        $this->post("/api/studio/media/{$media->id}", [
            '_method' => 'PATCH',
            'title' => '',
            'genre' => '',
            'release_year' => 'abc',
        ], $this->headersFor($creator))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'genre', 'release_year'])
            ->assertJsonPath('errors.title.0', 'Judul media wajib diisi');

        $this->assertDatabaseHas('media', ['id' => $media->id, 'title' => 'Interstellar']);
    }

    public function test_cors_allows_frontend_origin(): void
    {
        $this->call('OPTIONS', '/api/studio/media', [], [], [], [
            'HTTP_ORIGIN' => 'http://127.0.0.1:5500',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ])->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5500');
    }

    public function test_creator_seeder_creates_creator_accounts(): void
    {
        $this->seed(\Database\Seeders\CreatorSeeder::class);

        $this->postJson('/api/auth/login', ['email' => 'creator@flipplay.com', 'password' => 'creator123'])
            ->assertOk()
            ->assertJsonPath('user.role', 'creator');
    }

    public function test_share_link_created_with_backend_token_and_24h_expiry(): void
    {
        $user = $this->makeUser('user');
        $media = $this->makeMedia();

        $response = $this->postJson("/api/media/{$media->id}/links", [], $this->headersFor($user))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.media.id', $media->id);

        $token = $response->json('data.token');
        $this->assertGreaterThanOrEqual(20, strlen($token));
        $this->assertTrue(\Illuminate\Support\Carbon::parse($response->json('data.expires_at'))->between(
            now()->addHours(23), now()->addHours(25)
        ));
    }

    public function test_share_link_public_open_shows_media_without_creator_identity(): void
    {
        $user = $this->makeUser('user', 'rahasia@example.com');
        $media = $this->makeMedia();
        $token = $this->postJson("/api/media/{$media->id}/links", [], $this->headersFor($user))->json('data.token');

        $body = $this->getJson("/api/share/{$token}")->assertOk()->json();
        $this->assertSame('Interstellar', $body['data']['title']);
        $this->assertArrayNotHasKey('creator', $body['data']);
        $this->assertArrayNotHasKey('user', $body['data']);
        $this->assertArrayNotHasKey('pengguna', $body['data']);
        $this->assertStringNotContainsString('rahasia@example.com', json_encode($body));
    }

    public function test_revoked_and_expired_links_are_rejected_and_stay_in_owner_list(): void
    {
        $owner = $this->makeUser('user');
        $other = $this->makeUser('creator', 'creator@example.com');
        $media = $this->makeMedia();

        $tokenA = $this->postJson("/api/media/{$media->id}/links", [], $this->headersFor($owner))->json('data.token');
        $tokenB = $this->postJson("/api/media/{$media->id}/links", [], $this->headersFor($owner))->json('data.token');

        $linkA = \App\Models\MediaLink::where('token', $tokenA)->first();
        $linkB = \App\Models\MediaLink::where('token', $tokenB)->first();

        $this->deleteJson("/api/media-links/{$linkA->id}", [], $this->headersFor($other))->assertStatus(403);
        $this->deleteJson("/api/media-links/{$linkA->id}", [], $this->headersFor($owner))->assertOk();
        $this->getJson("/api/share/{$tokenA}")->assertStatus(404);

        $linkB->update(['expires_at' => now()->subHour()]);
        $this->getJson("/api/share/{$tokenB}")->assertStatus(404);
        $this->getJson('/api/share/token-yang-tidak-ada-sama-sekali')->assertStatus(404);

        $statuses = collect($this->getJson('/api/media-links', $this->headersFor($owner))->json('data'))
            ->pluck('status', 'token');
        $this->assertSame('revoked', $statuses[$tokenA]);
        $this->assertSame('expired', $statuses[$tokenB]);
    }

    private function makeMedia(?User $creator = null): Media
    {
        $creator ??= $this->makeUser('creator', 'studio-' . uniqid() . '@example.com');

        return Media::forceCreate([
            'title' => 'Interstellar',
            'type' => 'movie',
            'genre' => 'Sci-Fi',
            'release_year' => 2014,
            'creator_id' => $creator->id,
        ]);
    }
}
