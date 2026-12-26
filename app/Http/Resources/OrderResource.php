<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'order_number' => $this->order_number,
            'user_id' => $this->user_id,
            'store_id' => $this->store_id,
            'voucher_id' => $this->voucher_id,
            'voucher_code' => $this->voucher_code,
            'customer_name' => $this->customer_name,
            'delivery_address' => $this->delivery_address,
            'customer_location' => $this->customer_location,
            'service_type' => $this->service_type,
            'delivery_type' => $this->delivery_type,
            'delivery_fee' => (float) $this->delivery_fee,
            'table_number' => $this->table_number,
            'special_notes' => $this->special_notes,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'order_status' => $this->order_status,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) ($this->discount_amount ?? 0),
            'total' => (float) $this->total,
            'formatted_total' => $this->formatted_total,
            'qris_code' => $this->qris_code,
            'is_priority' => (bool) $this->is_priority,
            'decline_reason' => $this->decline_reason,
            'preparation_time_minutes' => $this->preparation_time_minutes,
            'received_at' => $this->received_at?->toISOString(),
            'cooking_at' => $this->cooking_at?->toISOString(),
            'ready_at' => $this->ready_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'store' => StoreResource::make($this->whenLoaded('store')),
            'buyer' => UserResource::make($this->whenLoaded('buyer')),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'payment' => PaymentResource::make($this->whenLoaded('payment')),
            'review' => ReviewResource::make($this->whenLoaded('review')),
        ];
    }
}
