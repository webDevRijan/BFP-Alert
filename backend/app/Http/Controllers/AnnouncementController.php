<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementComment;
use App\Models\AnnouncementCommentLike;
use App\Models\AnnouncementLike;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\SecurityLogService;
use App\Support\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly SecurityLogService $securityLogService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $viewerId = Auth::guard('sanctum')->id();

        $query = Announcement::query()
            ->with($this->announcementRelations())
            ->withCount(['likes as real_likes_count', 'comments'])
            ->where('status', 'active')
            ->latest('created_at');

        $this->applyFilters($query, $request, allowStatus: false);

        return response()->json([
            'announcements' => $query->get()
                ->map(fn (Announcement $announcement) =>
                    $this->serializeAnnouncement($announcement, $viewerId)
                )
                ->values(),
        ]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $viewerId = $request->user()?->id;

        $query = Announcement::query()
            ->with($this->announcementRelations())
            ->withCount(['likes as real_likes_count', 'comments']);

        $this->applyFilters($query, $request, allowStatus: true);

        match ($request->string('sort')->toString()) {
            'most_liked' => $query->orderByDesc('real_likes_count'),
            'most_commented' => $query->orderByDesc('comments_count'),
            default => $query->latest('created_at'),
        };

        return response()->json([
            'announcements' => $query->get()
                ->map(fn (Announcement $announcement) =>
                    $this->serializeAnnouncement($announcement, $viewerId)
                )
                ->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'status' => ['nullable', Rule::in(['active', 'archived'])],
            'priority' => ['nullable', Rule::in(['general', 'important', 'urgent'])],
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('announcements', 'public')
            : null;

        $announcement = Announcement::query()->create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'image' => $imagePath,
            'status' => $validated['status'] ?? 'active',
            'priority' => $validated['priority'] ?? 'general',
            'likes_count' => 0,
        ]);

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'announcement_created',
            description: "Announcement #{$announcement->id} was created.",
            actor: $request->user(),
            auditable: $announcement,
            metadata: [
                'status' => $announcement->status,
                'priority' => $announcement->priority,
                'has_image' => (bool) $announcement->image,
            ],
        );

        if ($announcement->status === 'active') {
            $this->notifyCitizens($announcement);
        }

        return response()->json([
            'message' => 'Announcement published successfully.',
            'announcement' => $this->serializeAnnouncement(
                $this->loadAnnouncement($announcement),
                $request->user()->id,
            ),
        ], 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string', 'max:10000'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['active', 'archived'])],
            'priority' => ['sometimes', Rule::in(['general', 'important', 'urgent'])],
        ]);

        $before = $announcement->only(['title', 'content', 'image', 'status', 'priority']);
        $wasActive = $announcement->status === 'active';

        $updates = [];
        foreach (['title', 'content', 'status', 'priority'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updates[$field] = $validated[$field];
            }
        }

        if ($request->hasFile('image')) {
            $this->deleteStoredImage($announcement->image);
            $updates['image'] = $request->file('image')->store('announcements', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteStoredImage($announcement->image);
            $updates['image'] = null;
        }

        $announcement->update($updates);

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'announcement_updated',
            description: "Announcement #{$announcement->id} was updated.",
            actor: $request->user(),
            auditable: $announcement,
            metadata: [
                'before' => $before,
                'after' => $announcement->fresh()->only([
                    'title', 'content', 'image', 'status', 'priority',
                ]),
            ],
        );

        if (!$wasActive && $announcement->fresh()->status === 'active') {
            $this->notifyCitizens($announcement->fresh());
        }

        return response()->json([
            'message' => 'Announcement updated successfully.',
            'announcement' => $this->serializeAnnouncement(
                $this->loadAnnouncement($announcement->fresh()),
                $request->user()->id,
            ),
        ]);
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'announcement_deleted',
            description: "Announcement #{$announcement->id} was deleted.",
            actor: $request->user(),
            auditable: $announcement,
            metadata: [
                'title' => $announcement->title,
                'priority' => $announcement->priority,
            ],
        );

        $this->deleteStoredImage($announcement->image);
        $announcement->delete();

        return response()->json(['message' => 'Announcement deleted successfully.']);
    }

    public function toggleStatus(Request $request, Announcement $announcement): JsonResponse
    {
        $newStatus = $announcement->status === 'active' ? 'archived' : 'active';
        $announcement->update(['status' => $newStatus]);

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'announcement_status_changed',
            description: "Announcement #{$announcement->id} status changed to {$newStatus}.",
            actor: $request->user(),
            auditable: $announcement,
            metadata: ['status' => $newStatus],
        );

        if ($newStatus === 'active') {
            $this->notifyCitizens($announcement->fresh());
        }

        return response()->json([
            'message' => $newStatus === 'active'
                ? 'Announcement is active and visible to citizens.'
                : 'Announcement was archived.',
            'announcement' => $this->serializeAnnouncement(
                $this->loadAnnouncement($announcement->fresh()),
                $request->user()->id,
            ),
        ]);
    }

    public function addComment(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status === 'active', 404);

        $validated = $request->validate([
            'text' => ['required', 'string', 'max:1000'],
        ]);

        $comment = AnnouncementComment::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $request->user()->id,
            'parent_id' => null,
            'text' => $validated['text'],
        ]);

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'announcement_commented',
            description: "A citizen commented on announcement #{$announcement->id}.",
            actor: $request->user(),
            auditable: $announcement,
        );

        return response()->json([
            'message' => 'Comment posted.',
            'comment' => $this->serializeComment(
                $this->loadComment($comment),
                $request->user()->id,
            ),
        ], 201);
    }

    public function adminReply(
        Request $request,
        Announcement $announcement,
        AnnouncementComment $comment,
    ): JsonResponse {
        $this->assertCommentBelongsToAnnouncement($announcement, $comment);

        abort_if(
            $comment->parent_id !== null,
            422,
            'BFP replies can only be attached to the original citizen comment.',
        );

        abort_unless(
            $comment->user?->role === Roles::CITIZEN,
            422,
            'BFP replies are intended for citizen comments.',
        );

        $validated = $request->validate([
            'text' => ['required', 'string', 'max:1000'],
        ]);

        $reply = AnnouncementComment::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $request->user()->id,
            'parent_id' => $comment->id,
            'text' => $validated['text'],
        ]);

        $reply = $this->loadComment($reply);

        $this->securityLogService->audit(
            $request,
            scope: 'operational',
            action: 'announcement_comment_replied',
            description: "BFP replied to comment #{$comment->id} on announcement #{$announcement->id}.",
            actor: $request->user(),
            auditable: $announcement,
            metadata: ['comment_id' => $comment->id, 'reply_id' => $reply->id],
        );

        $this->notifyCitizenOfReply($announcement, $comment, $reply);

        return response()->json([
            'message' => 'Official BFP reply posted.',
            'reply' => $this->serializeComment($reply, $request->user()->id),
        ], 201);
    }

    public function adminLikeComment(
        Request $request,
        Announcement $announcement,
        AnnouncementComment $comment,
    ): JsonResponse {
        $this->assertCitizenComment($announcement, $comment);

        AnnouncementCommentLike::query()->firstOrCreate([
            'announcement_comment_id' => $comment->id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Citizen comment liked by BFP.',
            'liked' => true,
            'likes' => $comment->likes()->count(),
        ]);
    }

    public function adminUnlikeComment(
        Request $request,
        Announcement $announcement,
        AnnouncementComment $comment,
    ): JsonResponse {
        $this->assertCitizenComment($announcement, $comment);

        AnnouncementCommentLike::query()
            ->where('announcement_comment_id', $comment->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json([
            'message' => 'BFP like removed from citizen comment.',
            'liked' => false,
            'likes' => $comment->likes()->count(),
        ]);
    }

    public function like(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status === 'active', 404);

        AnnouncementLike::query()->firstOrCreate([
            'announcement_id' => $announcement->id,
            'user_id' => $request->user()->id,
        ]);

        $likes = $announcement->likes()->count();
        $announcement->updateQuietly(['likes_count' => $likes]);

        return response()->json([
            'message' => 'Announcement liked.',
            'liked' => true,
            'likes' => $likes,
        ]);
    }

    public function unlike(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status === 'active', 404);

        AnnouncementLike::query()
            ->where('announcement_id', $announcement->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        $likes = $announcement->likes()->count();
        $announcement->updateQuietly(['likes_count' => $likes]);

        return response()->json([
            'message' => 'Like removed.',
            'liked' => false,
            'likes' => $likes,
        ]);
    }

    private function announcementRelations(): array
    {
        return [
            'user',
            'topLevelComments' => fn ($query) => $query
                ->with([
                    'user',
                    'likes',
                    'replies' => fn ($replyQuery) => $replyQuery
                        ->with(['user', 'likes'])
                        ->oldest('created_at'),
                ])
                ->withCount('likes')
                ->latest('created_at'),
        ];
    }

    private function applyFilters(
        Builder $query,
        Request $request,
        bool $allowStatus,
    ): void {
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $priority = (string) $request->input('priority', '');
        if (in_array($priority, ['general', 'important', 'urgent'], true)) {
            $query->where('priority', $priority);
        }

        if ($allowStatus) {
            $status = (string) $request->input('status', '');
            if (in_array($status, ['active', 'archived'], true)) {
                $query->where('status', $status);
            }
        }
    }

    private function loadAnnouncement(Announcement $announcement): Announcement
    {
        return $announcement
            ->load($this->announcementRelations())
            ->loadCount(['likes as real_likes_count', 'comments']);
    }

    private function loadComment(AnnouncementComment $comment): AnnouncementComment
    {
        return $comment
            ->load([
                'user',
                'likes',
                'replies' => fn ($query) => $query
                    ->with(['user', 'likes'])
                    ->oldest('created_at'),
            ])
            ->loadCount('likes');
    }

    private function serializeAnnouncement(
        Announcement $announcement,
        ?int $viewerId = null,
    ): array {
        $likes = (int) (
            $announcement->real_likes_count
            ?? $announcement->likes()->count()
        );

        $liked = $viewerId
            ? $announcement->likes()->where('user_id', $viewerId)->exists()
            : false;

        $comments = $announcement->relationLoaded('topLevelComments')
            ? $announcement->topLevelComments
            : collect();

        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'content' => $announcement->content,
            'image' => $this->publicImagePath($announcement->image),
            'status' => $announcement->status,
            'priority' => $announcement->priority ?? 'general',
            'created_at' => $announcement->created_at?->toISOString(),
            'updated_at' => $announcement->updated_at?->toISOString(),
            'author' => [
                'id' => $announcement->user?->id,
                'name' => $announcement->user?->name ?? 'BFP Administrator',
            ],
            'likes' => $likes,
            'liked' => $liked,
            'comments_count' => (int) ($announcement->comments_count ?? 0),
            'comments' => $comments
                ->map(fn (AnnouncementComment $comment) =>
                    $this->serializeComment($comment, $viewerId)
                )
                ->values()
                ->all(),
        ];
    }

    private function serializeComment(
        AnnouncementComment $comment,
        ?int $viewerId = null,
    ): array {
        $role = $comment->user?->role;
        $likes = (int) (
            $comment->likes_count
            ?? ($comment->relationLoaded('likes')
                ? $comment->likes->count()
                : $comment->likes()->count())
        );

        $liked = $viewerId
            ? ($comment->relationLoaded('likes')
                ? $comment->likes->contains('user_id', $viewerId)
                : $comment->likes()->where('user_id', $viewerId)->exists())
            : false;

        $replies = $comment->relationLoaded('replies')
            ? $comment->replies
            : collect();

        return [
            'id' => $comment->id,
            'parent_id' => $comment->parent_id,
            'name' => $comment->user?->name
                ?? ($role === Roles::BFP_ADMINISTRATOR
                    ? 'BFP Administrator'
                    : 'Citizen'),
            'role' => $role,
            'is_official' => $role === Roles::BFP_ADMINISTRATOR,
            'text' => $comment->text,
            'likes' => $likes,
            'liked' => $liked,
            'created_at' => $comment->created_at?->toISOString(),
            'replies' => $replies
                ->map(fn (AnnouncementComment $reply) =>
                    $this->serializeComment($reply, $viewerId)
                )
                ->values()
                ->all(),
        ];
    }

    private function assertCommentBelongsToAnnouncement(
        Announcement $announcement,
        AnnouncementComment $comment,
    ): void {
        abort_unless(
            (int) $comment->announcement_id === (int) $announcement->id,
            404,
        );

        if (!$comment->relationLoaded('user')) {
            $comment->load('user');
        }
    }

    private function assertCitizenComment(
        Announcement $announcement,
        AnnouncementComment $comment,
    ): void {
        $this->assertCommentBelongsToAnnouncement($announcement, $comment);

        abort_if(
            $comment->parent_id !== null,
            422,
            'Only original citizen comments can be liked by BFP.',
        );

        abort_unless(
            $comment->user?->role === Roles::CITIZEN,
            422,
            'Only citizen comments can be liked by BFP.',
        );
    }

    private function publicImagePath(?string $value): ?string
    {
        $path = $this->storageImagePath($value);
        return $path ? '/storage/'.$path : null;
    }

    private function storageImagePath(?string $value): ?string
    {
        if (!$value) return null;

        $path = parse_url($value, PHP_URL_PATH) ?: $value;
        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        if (str_starts_with($path, 'public/')) {
            $path = substr($path, strlen('public/'));
        }

        $position = strpos($path, 'announcements/');
        if ($position !== false) {
            $path = substr($path, $position);
        }

        return $path !== '' ? $path : null;
    }

    private function deleteStoredImage(?string $value): void
    {
        $path = $this->storageImagePath($value);

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function notifyCitizens(Announcement $announcement): void
    {
        if (!Schema::hasTable('user_notifications')) return;

        $now = now();

        User::query()
            ->where('role', Roles::CITIZEN)
            ->where('is_active', true)
            ->select('id')
            ->chunkById(500, function ($users) use ($announcement, $now) {
                $rows = $users->map(fn (User $user) => [
                    'user_id' => $user->id,
                    'type' => 'announcement.published',
                    'title' => $announcement->priority === 'urgent'
                        ? 'Urgent BFP announcement'
                        : 'New BFP announcement',
                    'message' => $announcement->title
                        ?: 'The Bureau of Fire Protection posted a new public announcement.',
                    'data' => json_encode([
                        'announcement_id' => $announcement->id,
                        'priority' => $announcement->priority,
                    ]),
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($rows) {
                    UserNotification::query()->insert($rows);
                }
            });
    }

    private function notifyCitizenOfReply(
        Announcement $announcement,
        AnnouncementComment $citizenComment,
        AnnouncementComment $reply,
    ): void {
        if (!Schema::hasTable('user_notifications')) return;
        if (!$citizenComment->user_id) return;

        UserNotification::query()->create([
            'user_id' => $citizenComment->user_id,
            'type' => 'announcement.reply',
            'title' => 'BFP replied to your comment',
            'message' => $announcement->title
                ?: 'A BFP Administrator replied to your announcement comment.',
            'data' => [
                'announcement_id' => $announcement->id,
                'comment_id' => $citizenComment->id,
                'reply_id' => $reply->id,
            ],
            'read_at' => null,
        ]);
    }
}
