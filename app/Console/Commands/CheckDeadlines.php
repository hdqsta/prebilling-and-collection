<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Task;
use Carbon\Carbon;
use App\Events\DeadlineApproaching;

class CheckDeadlines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'deadlines:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checks for tasks nearing their deadline and sends notifications.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today();
        
        // Cari tugas dengan batas waktu 7 hari lagi
        $sevenDays = $today->copy()->addDays(7)->toDateString();
        $sevenDayTasks = Task::where('deadline', $sevenDays)->get();

        foreach ($sevenDayTasks as $task) {
            $this->info("Peringatan: Pekerjaan '{$task->customer_name}' akan jatuh tempo dalam 7 hari.");
            // Di sini Anda bisa menambahkan logika untuk mengirim email atau notifikasi
        }

        // Cari tugas dengan batas waktu 3 hari lagi
        $threeDays = $today->copy()->addDays(3)->toDateString();
        $threeDayTasks = Task::where('deadline', $threeDays)->get();

        foreach ($threeDayTasks as $task) {
            $this->warn("Peringatan: Pekerjaan '{$task->customer_name}' akan jatuh tempo dalam 3 hari.");
        }

        // Cari tugas dengan batas waktu 1 hari lagi
        $oneDay = $today->copy()->addDay()->toDateString();
        $oneDayTasks = Task::where('deadline', $oneDay)->get();

        foreach ($oneDayTasks as $task) {
            $this->error("Peringatan: Pekerjaan '{$task->customer_name}' akan jatuh tempo besok!");
         event(new DeadlineApproaching($task));
        }

        $this->info('Pengecekan batas waktu selesai.');
    }
}