<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['position', 'caption', 'alt_text', 'image_path', 'credit_name', 'credit_url', 'license_name', 'license_url'])]
class HomepageSlide extends Model
{
    public function getImageUrlAttribute(): string
    {
        return Storage::disk('homepage')->url($this->image_path);
    }
}
