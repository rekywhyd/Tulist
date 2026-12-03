<?php

namespace App\Mail;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaskDueReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $task;
    public $reminderType;
    public $dueFormatted;
    public $taskUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, Task $task, string $reminderType)
    {
        $this->user = $user;
        $this->task = $task;
        $this->reminderType = $reminderType; // 'start_1_day', 'start_1_hour', 'end_1_hour'

        $startTimeStr = $task->start_time ? $task->start_time->format('H:i') : null;
        $endTimeStr = $task->end_time ? $task->end_time->format('H:i') : null;
        $dateStr = $task->due_date ? $task->due_date->format('M d, Y') : '';

        if ($startTimeStr && $endTimeStr) {
            $this->dueFormatted = "{$dateStr} ({$startTimeStr} - {$endTimeStr})";
        } elseif ($startTimeStr) {
            $this->dueFormatted = "{$dateStr} at {$startTimeStr}";
        } elseif ($endTimeStr) {
            $this->dueFormatted = "{$dateStr} at {$endTimeStr}";
        } else {
            $this->dueFormatted = $dateStr;
        }

        $this->taskUrl = url('/home?open_task=' . $task->id);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = match ($this->reminderType) {
            'start_1_day', '1_day' => "📅 [Reminder Tomorrow] Task: \"{$this->task->title}\" starts tomorrow",
            'start_1_hour' => "⏰ [Reminder 1 Hour] Task: \"{$this->task->title}\" starts in 1 hour",
            'end_1_hour', '1_hour' => "⏰ [Reminder 1 Hour] Task: \"{$this->task->title}\" is due in 1 hour",
            default => "⏰ Task Reminder: \"{$this->task->title}\"",
        };

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.task-reminder',
        );
    }
}
