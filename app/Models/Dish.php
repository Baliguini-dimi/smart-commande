<?php

namespace App\Models;

use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Dish extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description',
        'price', 'image', 'allergens', 'is_available', 'is_featured', 'image_credit', 'sort_order',
    ];

    protected $casts = [
        'allergens' => 'array',
        'is_available' => 'boolean',
        'is_featured' => 'boolean',
        'price' => 'decimal:0',
    ];

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** For the lists, where the picture is as wide as a thumb. */
    public function thumbImageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url(FileUploadService::thumbPath($this->image)) : null;
    }

    public function smallImageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url(FileUploadService::smallPath($this->image)) : null;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function optionGroups()
    {
        return $this->hasMany(OptionGroup::class)->orderBy('sort_order')->orderBy('id');
    }
}
