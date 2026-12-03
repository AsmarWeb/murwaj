<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MobilePostCommentResource;
use App\Http\Resources\MobilePostResource;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MobilePostController extends Controller
{
    private function postsQuery(Request $request): Builder
    {
        return Post::query()
            ->with(['user', 'media'])
            ->withCount(['likes', 'comments'])
            ->withExists([
                'likes as liked_by_me' => fn ($query) => $query->where('user_id', $request->user()->id),
            ]);
    }

    public function index(Request $request)
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $query = $this->postsQuery($request);
        $term = trim((string) ($input['q'] ?? ''));

        if ($term !== '') {
            $query->where('caption', 'like', '%'.$term.'%');
        }

        return MobilePostResource::collection(
            $query->latest()->paginate($input['per_page'] ?? 10)->appends($input)
        );
    }

    public function store(Request $request)
    {
        $input = $request->validate([
            'caption' => ['required', 'string', 'min:5', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $storedPaths = [];

        try {
            $post = DB::transaction(function () use ($request, $input, &$storedPaths) {
                $post = Post::create([
                    'user_id' => $request->user()->id,
                    'caption' => trim($input['caption']),
                ]);

                foreach ((array) $request->file('images', []) as $image) {
                    $path = $image->store('posts', 'public');
                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException('The uploaded image could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $post->media()->create([
                        'file_path' => $path,
                        'file_type' => $image->getMimeType() ?: 'image/jpeg',
                    ]);
                }

                return $post;
            });
        } catch (Throwable $error) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }
            throw $error;
        }

        $post = $this->postsQuery($request)->findOrFail($post->getKey());

        return (new MobilePostResource($post))->response()->setStatusCode(201);
    }

    public function comments(Request $request, Post $post)
    {
        $input = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return MobilePostCommentResource::collection(
            $post->comments()->with('user')->latest()->paginate($input['per_page'] ?? 20)
        );
    }

    public function storeComment(Request $request, Post $post)
    {
        $input = $request->validate([
            'comment' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'comment' => trim($input['comment']),
        ])->load('user');

        return (new MobilePostCommentResource($comment))->response()->setStatusCode(201);
    }

    public function toggleLike(Request $request, Post $post)
    {
        [$liked, $count] = DB::transaction(function () use ($request, $post) {
            $lockedPost = Post::query()->whereKey($post->getKey())->lockForUpdate()->firstOrFail();
            $existing = $lockedPost->likes()->where('user_id', $request->user()->id)->first();

            if ($existing) {
                $existing->delete();
                $liked = false;
            } else {
                $lockedPost->likes()->create(['user_id' => $request->user()->id]);
                $liked = true;
            }

            return [$liked, $lockedPost->likes()->count()];
        });

        return response()->json([
            'data' => [
                'liked' => $liked,
                'likes_count' => $count,
            ],
        ]);
    }

    public function destroy(Request $request, Post $post)
    {
        abort_unless((int) $post->user_id === (int) $request->user()->id, 403);

        $paths = $post->media()->pluck('file_path')->filter(
            fn ($path) => is_string($path) && $path !== '' && ! str_contains($path, '..') && ! str_contains($path, '\\')
        )->values()->all();

        DB::transaction(fn () => $post->delete());

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }

        return response()->noContent();
    }

    public function destroyComment(Request $request, Comment $comment)
    {
        abort_unless((int) $comment->user_id === (int) $request->user()->id, 403);

        $comment->delete();

        return response()->noContent();
    }
}
