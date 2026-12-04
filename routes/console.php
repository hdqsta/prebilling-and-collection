<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// Untuk database yang sudah berjalan sebelum role admin ada: php artisan user:make-admin email@contoh.com
Artisan::command('user:make-admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("User {$email} tidak ditemukan.");

        return 1;
    }

    $user->update(['role' => 'admin', 'is_active' => true]);
    $this->info("{$user->name} sekarang admin.");
})->purpose('Jadikan user yang sudah ada sebagai admin');
