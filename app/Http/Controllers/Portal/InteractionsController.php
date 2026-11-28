<?php

namespace App\Http\Controllers\Portal;

use App\Events\NewMediaPurchaseRequest;
use App\Http\Controllers\Controller;
use App\Models\MediaActivity;
use App\Models\MediaComment;
use App\Models\MediaCommentLike;
use App\Models\MediaFavorite;
use App\Models\MediaItem;
use App\Models\MediaPurchaseRequest;
use App\Models\MediaSave;
use App\Services\MediaActivityService;
use App\Services\MemberNotifier;
use App\Services\Realtime;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Approved-member interactions (comment / like / favorite / save / purchase request).
 * Guests and pending members are blocked by auth:member + member.approved.
 */
class InteractionsController extends Controller
{
    public function toggleFavorite(Request $request, $mediaId)
    {
        $member = auth('member')->user();
        $item = MediaItem::where('status', 'published')->findOrFail($mediaId);

        $existing = MediaFavorite::where('member_id', $member->id)->where('media_item_id', $item->id)->first();
        if ($existing) {
            $existing->delete();
            return response()->json(['status' => 'success', 'favorited' => false]);
        }

        MediaFavorite::create(['member_id' => $member->id, 'media_item_id' => $item->id]);
        MediaActivityService::record(MediaActivity::TYPE_FAVORITE, $member, $item);
        return response()->json(['status' => 'success', 'favorited' => true]);
    }

    public function toggleSave(Request $request, $mediaId)
    {
        $member = auth('member')->user();
        $item = MediaItem::where('status', 'published')->findOrFail($mediaId);

        $existing = MediaSave::where('member_id', $member->id)->where('media_item_id', $item->id)->first();
        if ($existing) {
            $existing->delete();
            return response()->json(['status' => 'success', 'saved' => false]);
        }

        MediaSave::create(['member_id' => $member->id, 'media_item_id' => $item->id]);
        MediaActivityService::record(MediaActivity::TYPE_SAVE, $member, $item);
        return response()->json(['status' => 'success', 'saved' => true]);
    }

    public function storeComment(Request $request, $mediaId)
    {
        $data = $request->validate([
            'body' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:media_comments,id',
        ]);

        $member = auth('member')->user();
        $item = MediaItem::where('status', 'published')->findOrFail($mediaId);

        $parent = null;
        if (!empty($data['parent_id'])) {
            $parent = MediaComment::with('member')->where('media_item_id', $item->id)->find($data['parent_id']);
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

        MediaActivityService::record($parent ? MediaActivity::TYPE_REPLY : MediaActivity::TYPE_COMMENT, $member, $item, $comment);

        if ($parent && $parent->member_id !== $member->id && $parent->member) {
            $preview = $member->name . ': ' . Str::limit($comment->body, 80);
            MemberNotifier::send(
                $parent->member,
                'comment_reply',
                'رد جديد على تعليقك',
                'New reply to your comment',
                $preview,
                $preview,
                route('digital_media.public', ['media' => $item->id])
            );
        }

        return response()->json(['status' => 'success', 'id' => $comment->id]);
    }

    public function toggleLike(Request $request, $commentId)
    {
        $member = auth('member')->user();
        $comment = MediaComment::with(['member', 'mediaItem'])->findOrFail($commentId);

        $existing = MediaCommentLike::where('media_comment_id', $comment->id)
            ->where('member_id', $member->id)->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['status' => 'success', 'liked' => false]);
        }

        MediaCommentLike::create([
            'media_comment_id' => $comment->id,
            'member_id' => $member->id,
        ]);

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
                route('portal.comments')
            );
        }

        return response()->json(['status' => 'success', 'liked' => true]);
    }

    public function storePurchaseRequest(Request $request, $mediaId)
    {
        $data = $request->validate([
            'member_note' => 'nullable|string|max:1000',
        ]);

        $member = auth('member')->user();
        $item = MediaItem::where('status', 'published')->where('is_purchasable', true)->findOrFail($mediaId);

        $row = MediaPurchaseRequest::create([
            'member_id' => $member->id,
            'media_item_id' => $item->id,
            'status' => 'new',
            'member_note' => $data['member_note'] ?? null,
        ]);

        Realtime::dispatch(new NewMediaPurchaseRequest($row));

        return response()->json(['status' => 'success', 'id' => $row->id]);
    }
}
