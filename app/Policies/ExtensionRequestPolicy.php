<?php

namespace App\Policies;

use App\Models\ExtensionRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ExtensionRequestPolicy
{
    /**
     * Hanya pembuat task yang boleh menyetujui/menolak, dan hanya selama masih Pending.
     */
    public function decide(User $user, ExtensionRequest $extension): Response
    {
        if ((int) $extension->task->created_by !== $user->id) {
            return Response::deny('Anda tidak diizinkan memproses permintaan ini.');
        }

        return $extension->status === 'Pending'
            ? Response::allow()
            : Response::denyWithStatus(409, 'Permintaan ini sudah diproses.');
    }
}
