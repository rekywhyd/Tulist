<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\Notification;
use App\Models\User;
use App\Mail\TaskDueReminderMail;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendDueReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:send-due-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send in-app notifications and emails for tasks (1 day before start time, 1 hour before start time, and 1 hour before end time)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);
        $sentCount = 0;
        $emailSentCount = 0;

        // Fetch tasks that are uncompleted and have a due date >= today
        // Fetch up to 2 days ahead to catch 1-day-before start time reminders
        $tasks = Task::with(['user', 'workspaces.members'])
            ->where('completed', false)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $now->toDateString())
            ->whereDate('due_date', '<=', $now->copy()->addDays(2)->toDateString())
            ->get();

        foreach ($tasks as $task) {
            $reminders = [];

            // 1 & 2: Start Time Reminders (1 Day Before Start, 1 Hour Before Start)
            $hasStartTime = !empty($task->start_time);
            $startTimeStr = $hasStartTime ? $task->start_time->format('H:i:s') : '00:00:00';
            $startDateTime = Carbon::createFromFormat('Y-m-d H:i:s', $task->due_date->format('Y-m-d') . ' ' . $startTimeStr, $timezone);
            $diffStartMinutes = $now->diffInMinutes($startDateTime, false);
            $startTimeLabel = $hasStartTime ? $task->start_time->format('H:i') : '00:00';

            // 1. Pengingat 1 Hari Sebelum start time (antara 23 dan 25 jam sebelum start time)
            if ($diffStartMinutes <= 1500 && $diffStartMinutes >= 1380) {
                $reminders[] = [
                    'type' => 'start_1_day',
                    'title' => '📅 Task Starts Tomorrow',
                    'message' => $hasStartTime
                        ? "Task \"{$task->title}\" starts tomorrow at {$startTimeLabel}."
                        : "Task \"{$task->title}\" is scheduled for tomorrow.",
                ];
            }

            // 2. Pengingat 1 Jam Sebelum start time (antara 1 s/d 65 menit sebelum start time)
            if ($hasStartTime && $diffStartMinutes <= 65 && $diffStartMinutes > 0) {
                $reminders[] = [
                    'type' => 'start_1_hour',
                    'title' => '⏰ Starts in 1 Hour',
                    'message' => "Task \"{$task->title}\" starts soon at {$startTimeLabel} (in less than 1 hour).",
                ];
            }

            // 3. Pengingat 1 Jam Sebelum end time (antara 1 s/d 65 menit sebelum end time)
            $hasEndTime = !empty($task->end_time);
            $endTimeStr = $hasEndTime ? $task->end_time->format('H:i:s') : '23:59:59';
            $endDateTime = Carbon::createFromFormat('Y-m-d H:i:s', $task->due_date->format('Y-m-d') . ' ' . $endTimeStr, $timezone);
            if ($hasStartTime && $endDateTime->lt($startDateTime)) {
                $endDateTime->addDay();
            }
            $diffEndMinutes = $now->diffInMinutes($endDateTime, false);
            $endTimeLabel = $hasEndTime ? $task->end_time->format('H:i') : '23:59';

            if ($diffEndMinutes <= 65 && $diffEndMinutes > 0) {
                $reminders[] = [
                    'type' => 'end_1_hour',
                    'title' => '⏰ Due in 1 Hour',
                    'message' => "Task \"{$task->title}\" is due soon at {$endTimeLabel} (in less than 1 hour).",
                ];
            }

            if (empty($reminders)) {
                continue;
            }

            $recipients = $this->getRecipients($task);

            foreach ($reminders as $reminder) {
                $reminderType = $reminder['type'];
                $title = $reminder['title'];
                $message = $reminder['message'];

                foreach ($recipients as $user) {
                    $userId = $user->id;
                    $exists = Notification::where('user_id', $userId)
                        ->where('type', 'due_reminder')
                        ->where('data->task_id', $task->id)
                        ->where('data->reminder_type', $reminderType)
                        ->exists();

                    if (!$exists) {
                        Notification::create([
                            'user_id' => $userId,
                            'title' => $title,
                            'message' => $message,
                            'type' => 'due_reminder',
                            'is_read' => false,
                            'data' => [
                                'task_id' => $task->id,
                                'task_title' => $task->title,
                                'reminder_type' => $reminderType,
                                'due_date' => $task->due_date->toDateString(),
                                'start_time' => $task->start_time ? $task->start_time->format('H:i') : null,
                                'end_time' => $task->end_time ? $task->end_time->format('H:i') : null,
                            ],
                        ]);
                        $sentCount++;

                        // Send task due reminder email if user has a valid email address
                        if (!empty($user->email)) {
                            try {
                                Mail::to($user->email)
                                    ->send(new TaskDueReminderMail($user, $task, $reminderType));
                                $emailSentCount++;
                            } catch (\Throwable $e) {
                                Log::error("Failed to send due reminder email ({$reminderType}) to {$user->email} for task {$task->id}: " . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }

        $this->info("Sent {$sentCount} due-date reminder notification(s) and {$emailSentCount} email(s).");
        return Command::SUCCESS;
    }

    /**
     * Get all users who should receive a reminder for this task.
     * Includes the task creator and all workspace members.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function getRecipients(Task $task)
    {
        $users = collect();
        if ($task->user) {
            $users->push($task->user);
        }

        foreach ($task->workspaces as $workspace) {
            foreach ($workspace->members as $member) {
                $users->push($member);
            }
        }

        return $users->unique('id')->values();
    }
}
