<?php

namespace App\Http\Controllers\Frontend;

use App\Events\NewMediaPurchaseRequest;
use App\Http\Controllers\Controller;
use App\Models\MediaActivity;
use App\Models\MediaCategory;
use App\Models\MediaComment;
use App\Models\MediaCommentLike;
use App\Models\MediaFavorite;
use App\Models\MediaItem;
use App\Models\MediaPurchaseRequest;
use App\Models\MediaSave;
use App\Models\Tag;
use App\Services\MediaActivityService;
use App\Services\MemberNotifier;
use App\Services\Realtime;
use App\Support\MediaPlayback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DigitalMediaController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type');
        $tag = $request->get('tag');
        $q = $request->get('q');

        $categories = MediaCategory::where('is_active', true)->orderBy('sort_order')->get();

        $items = MediaItem::with(['category', 'tags'])
            ->where('status', 'published')
            ->when($type, function ($query) use ($type) {
                $query->whereHas('category', fn ($c) => $c->where('type', $type));
            })
            ->when($tag, function ($query) use ($tag) {
                $query->whereHas('tags', fn ($t) => $t->where('slug', $tag));
            })
            ->when($q, function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('title_ar', 'like', '%' . $q . '%')
                        ->orWhere('title_en', 'like', '%' . $q . '%');
                });
            })
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12);

        $tags = Tag::orderBy('name_ar')->limit(30)->get();

        // Shared links point here with ?media=ID: give crawlers (WhatsApp, Facebook, X…)
        // that item's own title, description and branded preview image.
        $shareItem = null;
        if ($mediaId = (int) $request->get('media')) {
            $item = MediaItem::with('category')->where('status', 'published')->find($mediaId);
            if ($item) {
                $shareItem = $this->shareMeta($item);
            }
        }

        return view('frontend.digital_media.index', array_merge(parent::$data, [
            'share_item' => $shareItem,
            'active_menu' => 'digital_media',
            'categories' => $categories,
            'items' => $items,
            'tags' => $tags,
            'current_type' => $type,
            'current_tag' => $tag,
            'q' => $q,
        ]));
    }

    /**
     * JSON payload for the AJAX modal player.
     */
    public function show(Request $request, $id)
    {
        $item = MediaItem::with(['category', 'tags'])
            ->where('status', 'published')
            ->findOrFail($id);

        $item->increment('views_count');

        $member = $this->approvedMember();

        $comments = MediaComment::with(['member', 'likes', 'replies.member', 'replies.likes'])
            ->where('media_item_id', $item->id)
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($c) => $this->formatComment($c, $member));

        $favorited = false;
        $saved = false;
        if ($member) {
            $favorited = MediaFavorite::where('member_id', $member->id)->where('media_item_id', $item->id)->exists();
            $saved = MediaSave::where('member_id', $member->id)->where('media_item_id', $item->id)->exists();
        }

        // HLS (encrypted) or the original file, depending on the "media encryption" site setting
        $stream = MediaPlayback::stream($item);

        return response()->json([
            'id' => $item->id,
            'title' => $item->localizedTitle(),
            'title_ar' => $item->title_ar,
            'title_en' => $item->title_en,
            'description' => app()->getLocale() === 'en' && $item->description_en
                ? $item->description_en
                : $item->description_ar,
            'media_type' => $item->media_type,
            'source_type' => $item->source_type,
            'external_url' => $item->external_url,
            'embed_url' => $this->toEmbedUrl($item->external_url),
            // how the external link plays inside the modal frame (see MediaPlayback::external)
            'external' => $item->source_type === 'external' ? MediaPlayback::external($item->external_url) : null,
            // light WebP poster when ready: a multi-MB cover must not compete with the first chunk
            'thumbnail' => $item->thumbnail ? \App\Support\ResponsiveImage::cachedUrl($item->thumbnail, 1280) : $this->thumbnailUrl($item->thumbnail),
            'duration' => $item->duration,
            'views_count' => $item->views_count,
            'is_purchasable' => (bool) $item->is_purchasable,
            'price' => $item->price,
            'category' => optional($item->category)->localizedName(),
            'category_type' => optional($item->category)->type,
            'tags' => $item->tags->map(fn ($t) => [
                'slug' => $t->slug,
                'name' => $t->localizedName(),
            ]),
            'stream' => $stream,
            'comments' => $comments,
            'comments_count' => MediaComment::where('media_item_id', $item->id)->where('is_active', true)->count(),
            'favorites_count' => MediaFavorite::where('media_item_id', $item->id)->count(),
            'favorited' => $favorited,
            'saved' => $saved,
            'is_member' => (bool) $member,
            'share_url' => route('digital_media.public', ['media' => $item->id]),
            'login_url' => route('portal.login'),
            'register_url' => route('portal.register'),
            'csrf' => csrf_token(),
        ]);
    }

    /**
     * Lightweight playable source for the homepage video slider: no comments, no
     * member state. Views are counted only when the visitor pressed play (?count=1),
     * never for a muted autoplay preview.
     */
    public function source(Request $request, $id)
    {
        $item = MediaItem::where('status', 'published')->findOrFail($id);

        if ($request->boolean('count')) {
            $item->increment('views_count');
        }

        $payload = self::sourcePayload($item);

        return response()->json($payload)->header('Cache-Control', 'no-store, private');
    }

    /**
     * What the hero slider needs to start playing an item (also embedded in the homepage for
     * uploaded videos, saving a round trip — see sourceForPage()).
     */
    public static function sourcePayload(MediaItem $item): array
    {
        $payload = [
            'id' => $item->id,
            'kind' => 'none',
            'url' => null,
            'mime' => null,
            'provider' => null,
            'orientation' => 'landscape',
            'controllable' => true,
        ];

        if ($stream = MediaPlayback::stream($item)) {
            $payload['kind'] = $stream['type'];
            $payload['url'] = $stream['type'] === 'hls' ? $stream['playlist'] : $stream['file'];
            $payload['mime'] = $stream['mime'] ?? 'application/vnd.apple.mpegurl';
        } elseif ($item->source_type === 'external' && $item->external_url) {
            // any supported platform (YouTube, Vimeo, Facebook reels/videos, Instagram, TikTok…)
            // plays inside the slide's own frame; vertical clips get a vertical frame
            $ext = MediaPlayback::external($item->external_url);
            if ($ext['kind'] !== 'link' && $ext['kind'] !== 'none') {
                $payload['kind'] = $ext['kind'];
                $payload['url'] = $ext['url'];
                $payload['mime'] = $ext['mime'];
            }
            $payload['provider'] = $ext['provider'];
            $payload['orientation'] = $ext['orientation'];
            $payload['controllable'] = $ext['controllable'];
        }

        return $payload;
    }

    /**
     * Playable source embedded in the homepage for uploaded videos: one less request before
     * the first frame (it matters most on slow, high-latency connections). Signed and
     * short-lived like the endpoint; the slider falls back to the endpoint once it expires.
     * External links are left to the endpoint (resolving some share links needs a network call).
     */
    public static function sourceForPage(MediaItem $item): ?array
    {
        if ($item->source_type !== 'upload') {
            return null;
        }
        $payload = self::sourcePayload($item);
        if ($payload['kind'] === 'none') {
            return null;
        }
        $payload['expires'] = now()->addSeconds((int) config('digital_media.stream_url_ttl', 300))->timestamp;
        return $payload;
    }

    /** Videos picked for the homepage slider shown before the hero slider. */
    public static function heroSlides(int $limit = 8)
    {
        if (!Schema::hasColumn('media_items', 'show_in_hero_slider')) {
            return collect();
        }

        return MediaItem::with(['category', 'tags'])
            ->forHeroSlider()
            ->limit($limit)
            ->get();
    }

    /**
     * Episodes for the homepage podcast section ("أصوات من غزة"): the category chosen
     * in the site settings, or every active podcast-type category.
     */
    public static function podcastEpisodes(?int $categoryId, int $limit = 6)
    {
        return MediaItem::with('category')
            ->published()
            ->whereHas('category', function ($q) use ($categoryId) {
                $q->where('is_active', true);
                $categoryId ? $q->where('id', $categoryId) : $q->where('type', 'podcast');
            })
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function comments(Request $request, $id)
    {
        $member = $this->approvedMember();
        if (!$member) {
            return $this->membershipRequired();
        }

        $data = $request->validate([
            'body' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:media_comments,id',
        ]);

        $item = MediaItem::where('status', 'published')->findOrFail($id);

        $parent = null;
        if (!empty($data['parent_id'])) {
            $parent = MediaComment::with('member')
                ->where('media_item_id', $item->id)
                ->find($data['parent_id']);
            if (!$parent) {
                return response()->json(['status' => 'error', 'message' => 'invalid_parent'], 422);
            }
        }

        $comment = MediaComment::create([
            'member_id' => $member->id,
            'media_item_id' => $item->id,
            'parent_id' => optional($parent)->id,
            'body' => $data['body'],
            'is_active' => true,
        ]);

        MediaActivityService::record(
            $parent ? MediaActivity::TYPE_REPLY : MediaActivity::TYPE_COMMENT,
            $member,
            $item,
            $comment
        );

        if ($parent && $parent->member_id !== $member->id && $parent->member) {
            $preview = $member->name . ': ' . Str::limit($comment->body, 80);
            MemberNotifier::send(
                $parent->member,
                'comment_reply',
                'رد جديد على تعليقك',
                'New reply to your comment',
                $preview,
                $preview,
                $this->mediaUrl($item)
            );
        }

        $comment->load(['member', 'likes']);

        return response()->json([
            'status' => 'success',
            'comment' => $this->formatComment($comment, $member),
            'comments_count' => MediaComment::where('media_item_id', $item->id)->where('is_active', true)->count(),
        ]);
    }

    public function likeComment(Request $request, $commentId)
    {
        $member = $this->approvedMember();
        if (!$member) {
            return $this->membershipRequired();
        }

        $comment = MediaComment::with(['member', 'mediaItem'])->findOrFail($commentId);
        $existing = MediaCommentLike::where('media_comment_id', $comment->id)
            ->where('member_id', $member->id)->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            MediaCommentLike::create([
                'media_comment_id' => $comment->id,
                'member_id' => $member->id,
            ]);
            $liked = true;

            if ($comment->mediaItem) {
                MediaActivityService::record(MediaActivity::TYPE_LIKE, $member, $comment->mediaItem, $comment);
            }

            if ($comment->member_id !== $member->id && $comment->member) {
                MemberNotifier::send(
                    $comment->member,
                    'comment_like',
                    'إعجاب جديد بتعليقك',
                    'Someone liked your comment',
                    $member->name . ' أعجب بتعليقك',
                    $member->name . ' liked your comment',
                    $comment->mediaItem ? $this->mediaUrl($comment->mediaItem) : route('portal.comments')
                );
            }
        }

        return response()->json([
            'status' => 'success',
            'liked' => $liked,
            'likes_count' => $comment->likes()->count(),
        ]);
    }

    public function toggleFavorite(Request $request, $id)
    {
        $member = $this->approvedMember();
        if (!$member) {
            return $this->membershipRequired();
        }

        $item = MediaItem::where('status', 'published')->findOrFail($id);
        $existing = MediaFavorite::where('member_id', $member->id)
            ->where('media_item_id', $item->id)->first();

        if ($existing) {
            $existing->delete();
            $favorited = false;
        } else {
            MediaFavorite::create(['member_id' => $member->id, 'media_item_id' => $item->id]);
            MediaActivityService::record(MediaActivity::TYPE_FAVORITE, $member, $item);
            $favorited = true;
        }

        return response()->json([
            'status' => 'success',
            'favorited' => $favorited,
            'favorites_count' => MediaFavorite::where('media_item_id', $item->id)->count(),
        ]);
    }

    public function toggleSave(Request $request, $id)
    {
        $member = $this->approvedMember();
        if (!$member) {
            return $this->membershipRequired();
        }

        $item = MediaItem::where('status', 'published')->findOrFail($id);
        $existing = MediaSave::where('member_id', $member->id)
            ->where('media_item_id', $item->id)->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['status' => 'success', 'saved' => false]);
        }

        MediaSave::create(['member_id' => $member->id, 'media_item_id' => $item->id]);
        MediaActivityService::record(MediaActivity::TYPE_SAVE, $member, $item);

        return response()->json(['status' => 'success', 'saved' => true]);
    }

    /**
     * Sync guest localStorage favorites into DB after login.
     */
    public function syncFavorites(Request $request)
    {
        $member = $this->approvedMember();
        if (!$member) {
            return $this->membershipRequired();
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->get('ids', [])))));
        $synced = 0;
        foreach ($ids as $mediaId) {
            $exists = MediaItem::where('id', $mediaId)->where('status', 'published')->exists();
            if (!$exists) {
                continue;
            }
            MediaFavorite::firstOrCreate([
                'member_id' => $member->id,
                'media_item_id' => $mediaId,
            ]);
            $synced++;
        }

        return response()->json(['status' => 'success', 'synced' => $synced]);
    }

    public function purchase(Request $request, $id)
    {
        $member = $this->approvedMember();
        if (!$member) {
            return $this->membershipRequired();
        }

        $data = $request->validate([
            'member_note' => 'nullable|string|max:1000',
        ]);

        $item = MediaItem::where('status', 'published')
            ->where('is_purchasable', true)
            ->findOrFail($id);

        $row = MediaPurchaseRequest::create([
            'member_id' => $member->id,
            'media_item_id' => $item->id,
            'status' => 'new',
            'member_note' => $data['member_note'] ?? null,
        ]);

        Realtime::dispatch(new NewMediaPurchaseRequest($row));

        return response()->json(['status' => 'success', 'id' => $row->id]);
    }

    public static function featuredByType(int $limit = 4): array
    {
        $types = ['podcast', 'audio', 'live', 'short_video', 'long_video'];
        $out = [];
        foreach ($types as $type) {
            $out[$type] = MediaItem::with('category')
                ->where('status', 'published')
                ->whereHas('category', fn ($q) => $q->where('type', $type)->where('is_active', true))
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();
        }
        return $out;
    }

    /** Open Graph / Twitter card data for a shared media item. */
    private function shareMeta(MediaItem $item): array
    {
        $isEn = app()->getLocale() === 'en';
        $title = $item->localizedTitle();
        $description = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($isEn && $item->description_en ? $item->description_en : $item->description_ar))));
        $category = optional($item->category)->localizedName();
        if ($description === '') {
            $description = trim(($category ? $category . ' — ' : '') . __('site.digital_media'));
        }

        return [
            'title' => $title,
            'description' => Str::limit($description, 200),
            'url' => route('digital_media.public', ['media' => $item->id]),
            'image' => \App\Support\MediaShareImage::urlFor($item),
            'type' => $item->media_type === 'audio' ? 'website' : 'video.other',
            'category' => $category,
        ];
    }

    private function approvedMember()
    {
        $member = auth('member')->user();
        return ($member && $member->isApproved()) ? $member : null;
    }

    private function membershipRequired()
    {
        return response()->json(['status' => 'error', 'message' => 'membership_required'], 403);
    }

    /** Deep link that reopens the media in the modal (digital-media.js reads ?media=). */
    private function mediaUrl(MediaItem $item): string
    {
        return route('digital_media.public', ['media' => $item->id]);
    }

    private function formatComment(MediaComment $c, $member = null): array
    {
        $liked = $member ? $c->likes->contains('member_id', $member->id) : false;
        $name = optional($c->member)->name ?: '—';

        return [
            'id' => $c->id,
            'body' => $c->body,
            'member_name' => $name,
            'member_initial' => mb_strtoupper(mb_substr(trim($name), 0, 1)),
            'is_mine' => $member && (int) $c->member_id === (int) $member->id,
            'created_at' => optional($c->created_at)->diffForHumans(),
            'likes_count' => $c->likes->count(),
            'liked' => $liked,
            'replies' => $c->relationLoaded('replies')
                ? $c->replies->where('is_active', true)->map(fn ($r) => $this->formatComment($r, $member))->values()
                : [],
        ];
    }

    private function thumbnailUrl(?string $path): ?string
    {
        if (!$path) {
            return asset('assets/front/images/misc/1.jpg');
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }
        return url(ltrim($path, '/'));
    }

    private function toEmbedUrl(?string $url): ?string
    {
        return MediaPlayback::embedUrl($url);
    }
}
