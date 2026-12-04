<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskFile extends Model
{
    protected $fillable = ['task_id', 'file_path', 'file_name', 'uploaded_by_role'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
