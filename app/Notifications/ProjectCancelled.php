<?php

namespace App\Notifications;

use App\Models\ProjectIdea;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProjectCancelled extends Notification
{
    use Queueable;

    public function __construct(
        public ProjectIdea $projectIdea,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'project_cancelled',
            'title' => 'Proyecto cancelado',
            'message' => 'El proyecto «'.$this->projectIdea->title.'» fue cancelado. Motivo: '
                .$this->projectIdea->cancellation_reason,
            'url' => route('ideas.show', $this->projectIdea),
            'project_idea_id' => $this->projectIdea->getKey(),
        ];
    }
}
