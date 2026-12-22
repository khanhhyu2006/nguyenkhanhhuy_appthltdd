<?php

namespace App\Http\Resources\ApiApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommunityPostResource extends JsonResource
{
    /** Chỉ xuất nội dung cộng đồng và thông tin tham gia cần thiết trên app. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'price' => $this->price,
            'item_condition' => $this->item_condition ?? null,
            'status' => $this->status,
            'moderation_note' => $this->moderation_note,
            'author_id' => $this->author_id,
            'room_code' => $this->room_code ?? null,
            'room_rent' => $this->room_rent,
            'electricity_rate' => $this->electricity_rate,
            'water_rate' => $this->water_rate,
            'created_at' => $this->created_at,
            'joined_membership_id' => $this->joined_membership_id,
            'participants_count' => (int) ($this->participants_count ?? 0),
            'joined_by_me' => (bool) ($this->joined_by_me ?? false),
            'images' => collect($this->images ?? [])->map(fn ($image): array => [
                'id' => $image->id,
                'url' => '/api/v1/community-images/'.$image->token,
                'mime_type' => $image->mime_type,
            ])->values()->all(),
            'comments' => collect($this->comments ?? [])->map(fn ($comment): array => [
                'id' => (int) $comment->id,
                'author_id' => (int) $comment->user_id,
                'author_name' => $comment->author_name,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
                'edited' => $comment->updated_at !== null && $comment->created_at !== null && $comment->updated_at->gt($comment->created_at),
            ])->values()->all(),
        ];
    }
}
