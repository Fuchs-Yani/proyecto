<?php

namespace App\Notifications;

use App\Models\ProjectIdea;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProjectCompleted extends Notification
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
            'type' => 'project_completed',
            'title' => 'Proyecto finalizado',
            'message' => 'El proyecto «'.$this->projectIdea->title.'» fue finalizado y ya está publicado en la galería.',
            'url' => route('completed.show', $this->projectIdea),
            'project_idea_id' => $this->projectIdea->getKey(),
        ];
    }
}
