<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

// Jadikan user admin; kalau email belum terdaftar, buat akun admin baru.
// Berguna untuk database yang sudah berjalan sebelum role admin ada.
Artisan::command('user:make-admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if ($user) {
        $user->update(['role' => 'admin', 'is_active' => true]);
        $this->info("{$user->name} sekarang admin.");

        return 0;
    }

    $this->warn("User {$email} belum ada, membuat akun admin baru.");
    $name = $this->ask('Nama');
    $password = $this->secret('Password (min. 8 karakter)');

    $validator = Validator::make(
        ['email' => $email, 'name' => $name, 'password' => $password, 'password_confirmation' => $this->secret('Ulangi password')],
        ['email' => 'required|email', 'name' => 'required|string|max:255', 'password' => ['required', 'confirmed', Password::min(8)]],
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => 'admin']);
    $this->info("Admin {$name} ({$email}) berhasil dibuat.");
})->purpose('Jadikan user sebagai admin, atau buat akun admin baru');
