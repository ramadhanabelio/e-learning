<?php

namespace App\Models;

use App\Models\Course;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = [
        'course_id',
        'title',
        'file_path'
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
