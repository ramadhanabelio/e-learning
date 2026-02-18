<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Discussion;
use App\Models\User;

class Reply extends Model
{
    protected $fillable = [
        'discussion_id',
        'user_id',
        'content'
    ];

    public function discussion()
    {
        return $this->belongsTo(Discussion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
