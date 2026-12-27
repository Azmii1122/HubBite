<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'store_name' => $this->store_name,
            'slug' => $this->slug,
            'campus_hub' => $this->campus_hub,
            'category' => $this->category,
            'description' => $this->description,
            'address' => $this->address,
            'contact' => $this->contact,
            'opening_time' => $this->opening_time,
            'closing_time' => $this->closing_time,
            'store_status' => $this->store_status,
            'crowd_status' => $this->crowd_status,
            'is_live' => (bool) $this->is_live,
            'is_verified' => (bool) $this->is_verified,
            'allow_delivery' => (bool) $this->allow_delivery,
            'is_popular' => (bool) $this->is_popular,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'rating_count' => $this->rating_count,
            'distance' => $this->distance,
            'delivery_time' => $this->delivery_time,
            'image' => $this->image,
            'banner_image' => $this->banner_image,
            'wallet_balance' => $this->wallet_balance !== null ? (float) $this->wallet_balance : 0.0,
            'owner' => UserResource::make($this->whenLoaded('user')),
            'menus_count' => $this->whenCounted('menus'),
            'orders_count' => $this->whenCounted('orders'),
            'reviews_count' => $this->whenCounted('reviews'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
