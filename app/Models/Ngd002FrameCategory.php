<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ngd002FrameCategory extends Model
{
    protected $table = 'ngd002_frames_category';

    protected $fillable = ['category_name', 'category_image', 'status', 'sort_order'];

    public static function tableName(): string
    {
        return 'ngd002_frames_category';
    }

    public function frames(): HasMany
    {
        return $this->hasMany(Ngd002Frame::class, 'category_id');
    }
}
