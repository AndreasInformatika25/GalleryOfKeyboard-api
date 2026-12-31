<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'customer_id' => $this->whenHas('customer_id'),
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'subtotal' => (float) (string) $this->subtotal,
            'tax' => (float) (string) $this->tax,
            'total' => (float) (string) $this->total,
            'items' => TransactionItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->whenHas('created_at'),
            'updated_at' => $this->whenHas('updated_at'),
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'courier' => $this->courier,
            'shipping_cost' => (float) $this->shipping_cost,
            'shipping_address' => $this->shipping_address,
            'paid_at' => $this->paid_at,
            'delivered_at' => $this->delivered_at,
            'auto_complete_at' => $this->auto_complete_at,
            'completed_at' => $this->completed_at,
            'return_reason' => $this->return_reason,
            'return_requested_at' => $this->return_requested_at,
            'return_note' => $this->return_note,
            'returned_at' => $this->returned_at,
            'return_images' => TransactionReturnImageResource::collection($this->whenLoaded('returnImages')),
        ];
    }
}
