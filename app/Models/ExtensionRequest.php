<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtensionRequest extends Model
{
    use HasFactory;

    protected $fillable = ['task_id', 'requested_by', 'new_deadline', 'reason'];

    /**
     * Get the task that the extension request belongs to.
     */
    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
