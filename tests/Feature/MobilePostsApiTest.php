<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobilePostsApiTest extends TestCase
{
    use RefreshDatabase;

    private function mobileToken(User $user): string
    {
        return $user->createToken('mobile:posts-test', ['mobile:account'])->plainTextToken;
    }

    private function withMobileToken(string $token): static
    {
        // Re-resolve Sanctum for each simulated HTTP request.
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_posts_api_requires_a_mobile_bearer_token(): void
    {
        $this->getJson('/api/v1/posts')->assertUnauthorized();
    }

    public function test_mobile_user_can_read_posts_without_exposing_private_user_fields(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $post = Post::create(['user_id' => $owner->id, 'caption' => 'Looking for a compact camera']);
        $token = $this->mobileToken($viewer);

        $this->withMobileToken($token)->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonPath('data.0.id', $post->id)
            ->assertJsonPath('data.0.caption', 'Looking for a compact camera')
            ->assertJsonPath('data.0.user.id', $owner->id)
            ->assertJsonPath('data.0.is_mine', false)
            ->assertJsonMissingPath('data.0.user.email')
            ->assertJsonMissingPath('data.0.user.phone');
    }

    public function test_mobile_user_can_create_a_request_with_an_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $token = $this->mobileToken($user);
        $image = UploadedFile::fake()->image('camera.jpg', 640, 640);

        $response = $this->withMobileToken($token)->post('/api/v1/posts', [
            'caption' => 'Looking for a used mirrorless camera',
            'images' => [$image],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.caption', 'Looking for a used mirrorless camera');
        $this->assertDatabaseHas('posts', ['user_id' => $user->id, 'caption' => 'Looking for a used mirrorless camera']);
        $media = PostMedia::query()->firstOrFail();
        Storage::disk('public')->assertExists($media->file_path);
    }

    public function test_mobile_user_can_toggle_a_like_without_creating_duplicates(): void
    {
        $user = User::factory()->create();
        $post = Post::create(['user_id' => $user->id, 'caption' => 'Looking for a standing desk']);
        $token = $this->mobileToken($user);

        $this->withMobileToken($token)->postJson('/api/v1/posts/'.$post->id.'/like')
            ->assertOk()->assertJsonPath('data.liked', true)->assertJsonPath('data.likes_count', 1);

        $this->withMobileToken($token)->postJson('/api/v1/posts/'.$post->id.'/like')
            ->assertOk()->assertJsonPath('data.liked', false)->assertJsonPath('data.likes_count', 0);

        $this->assertDatabaseCount('likes', 0);
    }

    public function test_comment_creation_and_deletion_are_limited_to_the_comment_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::create(['user_id' => $owner->id, 'caption' => 'Looking for a bicycle helmet']);
        $ownerToken = $this->mobileToken($owner);
        $otherToken = $this->mobileToken($other);

        $created = $this->withMobileToken($otherToken)->postJson('/api/v1/posts/'.$post->id.'/comments', [
            'comment' => 'I know a store that may have this.',
        ])->assertCreated()->assertJsonPath('data.comment', 'I know a store that may have this.');

        $commentId = $created->json('data.id');
        $this->withMobileToken($ownerToken)->deleteJson('/api/v1/comments/'.$commentId)->assertForbidden();
        $this->withMobileToken($otherToken)->deleteJson('/api/v1/comments/'.$commentId)->assertNoContent();
        $this->assertDatabaseMissing('comments', ['id' => $commentId]);
    }

    public function test_users_cannot_delete_other_users_posts_but_owners_can(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::create(['user_id' => $owner->id, 'caption' => 'Looking for a desk lamp']);
        $ownerToken = $this->mobileToken($owner);
        $otherToken = $this->mobileToken($other);

        $this->withMobileToken($otherToken)->deleteJson('/api/v1/posts/'.$post->id)->assertForbidden();
        $this->withMobileToken($ownerToken)->deleteJson('/api/v1/posts/'.$post->id)->assertNoContent();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }
}
