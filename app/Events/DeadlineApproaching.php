<?php

namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// ShouldBroadcastNow: dikirim langsung dari scheduler, tidak perlu queue worker
class DeadlineApproaching implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Task $task, public int $daysLeft) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('user.'.$this->task->assigned_to);
    }

    /**
     * Kirim data seperlunya saja, bukan seluruh model.
     */
    public function broadcastWith(): array
    {
        return [
            'task_id' => $this->task->id,
            'customer_name' => $this->task->customer_name,
            'deadline' => $this->task->deadline,
            'days_left' => $this->daysLeft,
            'url' => route('collection.tasks.show', $this->task->id),
        ];
    }
}
