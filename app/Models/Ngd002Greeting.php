<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ngd002Greeting extends Model
{
    protected $table = 'ngd002_greetings';

    protected $fillable = ['image_path', 'status', 'sort_index'];

    protected $casts = [
        'status'     => 'integer',
        'sort_index' => 'integer',
    ];

    public static function tableName(): string
    {
        return 'ngd002_greetings';
    }
}
