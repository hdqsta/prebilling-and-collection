<?php

use Illuminate\Support\Facades\Broadcast;

// Tiap user hanya boleh mendengarkan channel pribadinya sendiri
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
