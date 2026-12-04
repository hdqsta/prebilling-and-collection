<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    // Relasi untuk user yang membuat task
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relasi untuk user yang ditugaskan
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    protected $fillable = [
        'customer_name', 'service_type', 'payment_term', 'province',
        'level', 'assigned_to', 'created_by', 'deadline', 'notes',
    ];

    public function files()
    {
        return $this->hasMany(TaskFile::class);
    }

    public function extensionRequests()
    {
        return $this->hasMany(ExtensionRequest::class);
    }

    public function logs()
    {
        return $this->hasMany(TaskLog::class)->orderBy('created_at', 'desc');
    }
}
