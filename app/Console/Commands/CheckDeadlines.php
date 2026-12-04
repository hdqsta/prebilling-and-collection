<?php

namespace App\Console\Commands;

use App\Events\DeadlineApproaching;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Console\Command;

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
        // Kirim pengingat ke PIC untuk task yang belum selesai dan jatuh tempo H-7, H-3, dan H-1
        foreach ([7, 3, 1] as $days) {
            $tasks = Task::where('status', '!=', 'Selesai')
                ->whereDate('deadline', Carbon::today()->addDays($days))
                ->get();

            foreach ($tasks as $task) {
                event(new DeadlineApproaching($task, $days));
                $this->line("H-{$days}: {$task->customer_name}");
            }
        }

        $this->info('Pengecekan batas waktu selesai.');
    }
}
