<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    /**
     * Sales yang membuat task boleh melihat, mengubah, dan menghapusnya.
     */
    public function manage(User $user, Task $task): Response
    {
        return (int) $task->created_by === $user->id
            ? Response::allow()
            : Response::deny('Anda tidak diizinkan mengakses pekerjaan ini.');
    }

    /**
     * Collection yang ditugaskan boleh mengerjakan task (tahap, status, dokumen, perpanjangan).
     */
    public function work(User $user, Task $task): Response
    {
        return (int) $task->assigned_to === $user->id
            ? Response::allow()
            : Response::deny('Anda tidak diizinkan mengakses pekerjaan ini.');
    }
}
