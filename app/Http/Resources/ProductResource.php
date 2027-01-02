<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResource extends JsonResource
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
            'product_category_id' => $this->whenHas('product_category_id'),
            'category' => new ProductCategoryResource($this->whenLoaded('category')),
            'image' => $this->image ? asset(Storage::url($this->image)) : null,
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float)(string)$this->price,
            'stock' => $this->stock,
            'created_at' => $this->whenHas('created_at'),
            'updated_at' => $this->whenHas('updated_at'),
        ];
    }
}
