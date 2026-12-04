<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh (fiktif) supaya aplikasi langsung bisa dicoba setelah `migrate --seed`.
 */
class DemoTaskSeeder extends Seeder
{
    public function run(): void
    {
        $sales = User::where('email', 'sales@example.com')->firstOrFail();
        $one = User::where('email', 'collection1@example.com')->firstOrFail();
        $two = User::where('email', 'collection2@example.com')->firstOrFail();

        $tasks = [
            ['PT Sinar Musi Logistik', 'Internet Dedicated', 'PERBULAN', 'SUMSEL', 'Normal', $one, -2, 2, 'Dalam Proses'],
            ['CV Bangka Bahari', 'Broadband', 'OTC', 'BABEL', 'Easy', $one, 2, 3, 'Dalam Proses'],
            ['PT Jambi Agro Lestari', 'Data Center', 'TRIWULAN', 'JAMBI', 'Hard', $one, 6, 1, 'Belum Dimulai'],
            ['RS Bunda Lampung', 'Internet Dedicated', 'PERSEMESTER', 'LAMPUNG', 'Normal', $two, 14, 4, 'Selesai'],
            ['PT Rafflesia Energi', 'Broadband', '1X BAYAR DI AKHIR TAHUN', 'BENGKULU', 'Hard', $two, 21, 2, 'Dalam Proses'],
            ['Koperasi Tani Sejahtera', 'Broadband', 'PERBULAN', 'SUMSEL', 'Easy', $one, 30, 1, 'Belum Dimulai'],
        ];

        foreach ($tasks as [$customer, $service, $term, $province, $level, $pic, $days, $stage, $status]) {
            $task = Task::create([
                'customer_name' => $customer,
                'service_type' => $service,
                'payment_term' => $term,
                'province' => $province,
                'level' => $level,
                'assigned_to' => $pic->id,
                'created_by' => $sales->id,
                'deadline' => now()->addDays($days)->toDateString(),
                'notes' => 'Data contoh untuk demo.',
            ]);
            $task->forceFill(['current_stage' => $stage, 'status' => $status])->save();

            if ($stage > 1) {
                $task->logs()->create([
                    'user_id' => $pic->id,
                    'action' => 'Lanjut ke Tahap Berikutnya',
                    'details' => "Masuk Tahap {$stage}.",
                ]);
            }
        }

        // Satu permintaan perpanjangan yang menunggu keputusan Sales
        $overdue = Task::where('customer_name', 'PT Sinar Musi Logistik')->first();
        $overdue->extensionRequests()->create([
            'requested_by' => $one->id,
            'new_deadline' => now()->addDays(10)->toDateString(),
            'reason' => 'Customer masih menunggu tanda tangan direksi untuk BAST.',
        ]);
        $overdue->logs()->create([
            'user_id' => $one->id,
            'action' => 'Ajukan Perpanjangan',
            'details' => 'Customer masih menunggu tanda tangan direksi untuk BAST.',
        ]);
    }
}
