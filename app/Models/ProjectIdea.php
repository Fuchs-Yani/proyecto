<?php

namespace App\Models;

use App\Models\ProjectDeliverySetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectIdea extends Model
{
    use HasFactory;

    /**
     * Cantidad máxima de archivos adjuntos permitidos por idea.
     */
    public const MAX_ATTACHMENTS = 2;

    /**
     * Cantidad máxima de etiquetas permitidas por idea.
     */
    public const MAX_TAGS = 3;

    /**
     * Cantidad mínima de alumnos que puede tener un proyecto.
     */
    public const MIN_STUDENTS = 1;

    /**
     * Cantidad máxima de alumnos que puede tener un proyecto.
     */
    public const MAX_STUDENTS = 4;

    protected $table = 'project_ideas';

    protected $fillable = [
        'organizer_id',
        'title',
        'description',
        'repository_url',
        'requirements_pdf_path',
        'tests_pdf_path',
        'final_image_path',
        'completed_at',
        'completed_by',
        'status',
        'max_students',
        'started_early',
        'cancellation_reason',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'max_students' => 'integer',
            'started_early' => 'boolean',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Indica si el profesor todavía no definió el cupo de alumnos.
     */
    public function isPendingReview(): bool
    {
        return $this->status === 'available' && $this->max_students === null;
    }

    /**
     * Indica si la idea todavía acepta postulaciones.
     * Hasta que el profesor no define el cupo, la idea no se puede postular.
     */
    public function isOpenForApplications(): bool
    {
        return $this->status === 'available' && $this->max_students !== null;
    }

    /**
     * Pasa la idea a "en desarrollo" cuando el cupo está completo y todos
     * los postulantes fueron aceptados. No modifica ideas ya cerradas.
     */
    public function markAsInDevelopment(): void
    {
        if ($this->status === 'available') {
            $this->update([
                'status' => 'in_development',
                'started_early' => false,
            ]);
        }
    }

    /**
     * Inicia el proyecto con los postulantes que ya fueron aceptados, aunque
     * el cupo máximo no esté completo. Las postulaciones pendientes se
     * rechazan para cerrar la convocatoria.
     *
     * Devuelve false si el proyecto no está disponible, no tiene al menos un
     * integrante aceptado o los requerimientos todavía no fueron aprobados por
     * el beneficiario y el profesor.
     */
    public function startDevelopment(): bool
    {
        return DB::transaction(function (): bool {
            $idea = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($idea->status !== 'available'
                || $idea->acceptedAssignmentsCount() < 1
                || ! $idea->requirementsApproved()) {
                return false;
            }

            $idea->assignments()
                ->where('status', Assignment::STATUS_APPLIED)
                ->update(['status' => Assignment::STATUS_REJECTED]);

            $idea->update([
                'status' => 'in_development',
                'started_early' => true,
            ]);

            return true;
        });
    }

    /**
     * Indica si la idea ya recibió al menos una postulación. Mientras no tenga
     * ninguna, el beneficiario todavía puede eliminarla.
     */
    public function hasApplications(): bool
    {
        return $this->assignments()->exists();
    }

    /**
     * Una idea puede cancelarse mientras no esté terminada ni ya cancelada.
     */
    public function canBeCancelled(): bool
    {
        return ! in_array($this->status, ['cancelled', 'completed'], true);
    }

    /**
     * Cancela la idea conservando el historial de postulaciones y avances.
     * El motivo queda registrado como auditoría y las postulaciones pendientes
     * se rechazan para cerrar la convocatoria.
     */
    public function cancel(string $reason): bool
    {
        return DB::transaction(function () use ($reason): bool {
            $idea = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if (! $idea->canBeCancelled()) {
                return false;
            }

            $idea->assignments()
                ->where('status', Assignment::STATUS_APPLIED)
                ->update(['status' => Assignment::STATUS_REJECTED]);

            $idea->update([
                'status' => 'cancelled',
                'cancellation_reason' => trim($reason),
                'cancelled_at' => now(),
            ]);

            return true;
        });
    }

    /**
     * Indica si el proyecto ya fue cerrado y entregado.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Indica si la etapa de Pruebas tiene al menos un avance aprobado.
     */
    public function testingStageApproved(): bool
    {
        if ($this->relationLoaded('updates')) {
            return $this->updates->contains(
                fn (ProjectUpdate $update): bool => $update->stage === ProjectUpdate::STAGE_TESTING
                    && $update->isApproved(),
            );
        }

        return $this->updates()
            ->where('stage', ProjectUpdate::STAGE_TESTING)
            ->where('status', ProjectUpdate::STATUS_APPROVED)
            ->exists();
    }

    /**
     * Requisitos que debe cumplir el equipo para cerrar la entrega.
     *
     * @param  array<int, string>  $incomingFiles  Archivos que se están subiendo en este cierre.
     * @return array<int, array{key: string, setting: string, label: string, completed: bool, required: bool, hint: string}>
     */
    public function completionChecklist(array $incomingFiles = []): array
    {
        $hasFile = fn (string $key, ?string $path): bool => in_array($key, $incomingFiles, true)
            || (filled($path) && Storage::disk('public')->exists($path));
        $settings = ProjectDeliverySetting::current();

        return [
            [
                'key' => 'testing',
                'setting' => 'testing_stage',
                'label' => ProjectDeliverySetting::REQUIREMENTS['testing_stage']['label'],
                'completed' => $this->testingStageApproved(),
                'required' => $settings->testing_stage,
                'hint' => ProjectDeliverySetting::REQUIREMENTS['testing_stage']['hint'],
            ],
            [
                'key' => 'repository',
                'setting' => 'repository',
                'label' => ProjectDeliverySetting::REQUIREMENTS['repository']['label'],
                'completed' => filled($this->repository_url),
                'required' => $settings->repository,
                'hint' => ProjectDeliverySetting::REQUIREMENTS['repository']['hint'],
            ],
            [
                'key' => 'requirements_pdf',
                'setting' => 'requirements_pdf',
                'label' => ProjectDeliverySetting::REQUIREMENTS['requirements_pdf']['label'],
                'completed' => $hasFile('requirements_pdf', $this->requirements_pdf_path),
                'required' => $settings->requirements_pdf,
                'hint' => ProjectDeliverySetting::REQUIREMENTS['requirements_pdf']['hint'],
            ],
            [
                'key' => 'tests_pdf',
                'setting' => 'tests_pdf',
                'label' => ProjectDeliverySetting::REQUIREMENTS['tests_pdf']['label'],
                'completed' => $hasFile('tests_pdf', $this->tests_pdf_path),
                'required' => $settings->tests_pdf,
                'hint' => ProjectDeliverySetting::REQUIREMENTS['tests_pdf']['hint'],
            ],
            [
                'key' => 'final_image',
                'setting' => 'final_image',
                'label' => ProjectDeliverySetting::REQUIREMENTS['final_image']['label'],
                'completed' => $hasFile('final_image', $this->final_image_path),
                'required' => $settings->final_image,
                'hint' => ProjectDeliverySetting::REQUIREMENTS['final_image']['hint'],
            ],
        ];
    }

    /**
     * Lista de requisitos pendientes para cerrar el proyecto.
     *
     * @param  array<int, string>  $incomingFiles
     * @return array<int, string>
     */
    public function completionBlockers(array $incomingFiles = []): array
    {
        if ($this->status !== 'in_development') {
            return ['El proyecto debe estar en desarrollo para poder finalizarse.'];
        }

        return collect($this->completionChecklist($incomingFiles))
            ->where('required', true)
            ->where('completed', false)
            ->pluck('hint')
            ->values()
            ->all();
    }

    /**
     * URLs públicas de los entregables cargados.
     *
     * @return array{requirements_pdf: ?string, tests_pdf: ?string, final_image: ?string}
     */
    public function deliverableUrls(): array
    {
        $url = fn (?string $path): ?string => filled($path) && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;

        return [
            'requirements_pdf' => $url($this->requirements_pdf_path),
            'tests_pdf' => $url($this->tests_pdf_path),
            'final_image' => $url($this->final_image_path),
        ];
    }

    /**
     * Revisa si ya se cumplieron las condiciones para pasar a desarrollo:
     * cupo definido, cupo completo de postulantes, todos aceptados y
     * requerimientos aprobados por el beneficiario y el profesor.
     */
    public function syncDevelopmentStatus(): void
    {
        if ($this->max_students === null || ! in_array($this->status, ['available', 'in_development'], true)) {
            return;
        }

        $active = $this->assignments()
            ->whereNotIn('status', Assignment::INACTIVE_STATUSES)
            ->count();

        $accepted = $this->assignments()
            ->whereIn('status', Assignment::ACCEPTED_STATUSES)
            ->count();

        if ($active >= $this->max_students
            && $accepted >= $this->max_students
            && $this->requirementsApproved()) {
            $this->markAsInDevelopment();

            return;
        }

        // Un proyecto iniciado con el cupo completo vuelve a estar disponible
        // si se libera un lugar. Uno iniciado a mano con menos integrantes se
        // mantiene en desarrollo mientras conserve el mínimo requerido.
        $minimum = $this->started_early ? self::MIN_STUDENTS : $this->max_students;

        if ($this->status === 'in_development' && $accepted < $minimum) {
            $this->update([
                'status' => 'available',
                'started_early' => false,
            ]);
        }
    }

    /**
     * Postulaciones vigentes de la idea (las rechazadas no ocupan cupo).
     */
    public function activeAssignmentsCount(): int
    {
        if (array_key_exists('active_assignments_count', $this->attributes)) {
            return (int) $this->attributes['active_assignments_count'];
        }

        return $this->assignments()->whereNotIn('status', Assignment::INACTIVE_STATUSES)->count();
    }

    /**
     * Indica si la idea todavía tiene cupo para nuevas postulaciones.
     * Sin cupo definido por el profesor no se aceptan postulaciones.
     */
    public function hasAvailableSlots(): bool
    {
        return $this->max_students !== null
            && $this->activeAssignmentsCount() < $this->max_students;
    }

    /**
     * Cantidad de postulaciones aceptadas (incluye las que ya están en progreso).
     */
    public function acceptedAssignmentsCount(): int
    {
        if (array_key_exists('accepted_assignments_count', $this->attributes)) {
            return (int) $this->attributes['accepted_assignments_count'];
        }

        return $this->assignments()
            ->whereIn('status', Assignment::ACCEPTED_STATUSES)
            ->count();
    }

    /**
     * Cantidad de postulaciones que todavía esperan la decisión del profesor.
     * Al iniciar el proyecto se rechazan automáticamente.
     */
    public function pendingAssignmentsCount(): int
    {
        if (array_key_exists('pending_assignments_count', $this->attributes)) {
            return (int) $this->attributes['pending_assignments_count'];
        }

        if ($this->relationLoaded('assignments')) {
            return $this->assignments
                ->where('status', Assignment::STATUS_APPLIED)
                ->count();
        }

        return $this->assignments()
            ->where('status', Assignment::STATUS_APPLIED)
            ->count();
    }

    /**
     * Indica si la idea ya alcanzó el máximo de archivos adjuntos permitidos.
     */
    public function hasReachedAttachmentLimit(): bool
    {
        return $this->attachments()->count() >= self::MAX_ATTACHMENTS;
    }

    /**
     * Indica si el usuario forma parte del equipo aceptado del proyecto.
     * Las postulaciones pendientes todavía no participan del análisis.
     */
    public function isTeamMember(User $user): bool
    {
        return $this->assignments()
            ->where('student_id', $user->id)
            ->whereIn('status', Assignment::TEAM_STATUSES)
            ->exists();
    }

    /**
     * Alumnos que forman parte del equipo aceptado del proyecto.
     *
     * @return Collection<int, User>
     */
    public function teamMembers(): Collection
    {
        return $this->assignments()
            ->whereIn('status', Assignment::TEAM_STATUSES)
            ->with('student')
            ->get()
            ->pluck('student')
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Indica si el beneficiario y el profesor ya aprobaron la lista de
     * requerimientos. Sin esta doble aprobación el proyecto no puede iniciar.
     */
    public function requirementsApproved(): bool
    {
        $requirement = $this->relationLoaded('requirement')
            ? $this->getRelation('requirement')
            : $this->requirement()->first();

        return $requirement?->isApproved() ?? false;
    }

    /**
     * Cantidad de preguntas que el equipo realizó al beneficiario.
     */
    public function questionsCount(): int
    {
        if (array_key_exists('questions_count', $this->attributes)) {
            return (int) $this->attributes['questions_count'];
        }

        return $this->questions()->count();
    }

    /**
     * Cantidad de preguntas que todavía esperan respuesta del beneficiario.
     */
    public function unansweredQuestionsCount(): int
    {
        if (array_key_exists('unanswered_questions_count', $this->attributes)) {
            return (int) $this->attributes['unanswered_questions_count'];
        }

        return $this->questions()->whereNull('answered_at')->count();
    }

    /**
     * Filtra ideas por etiqueta exacta, nombre de la idea o de quien la publicó.
     *
     * Si el texto coincide con una etiqueta existente, se muestran únicamente
     * las ideas que tienen esa etiqueta.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $tag = Tag::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($term)])
            ->first();

        if ($tag !== null) {
            return $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey($tag->id));
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', '%'.$term.'%')
                ->orWhereHas(
                    'organizer',
                    fn (Builder $organizer) => $organizer->where('name', 'like', '%'.$term.'%'),
                );
        });
    }

    /**
     * Al eliminar la idea, elimina sus adjuntos mediante Eloquent para que el
     * modelo Attachment borre cada archivo físico del disco. Las filas que
     * queden se eliminan por la FK en cascada.
     */
    protected static function booted(): void
    {
        static::deleting(function (ProjectIdea $idea): void {
            $idea->updates()->get()->each(function (ProjectUpdate $update): void {
                $update->delete();
            });

            $idea->attachments()->get()->each(function (Attachment $attachment): void {
                $attachment->delete();
            });

            $files = array_filter([
                $idea->requirements_pdf_path,
                $idea->tests_pdf_path,
                $idea->final_image_path,
            ]);

            if ($files !== []) {
                Storage::disk('public')->delete($files);
            }
        });
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'project_idea_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'project_idea_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class, 'project_idea_id');
    }

    /**
     * Preguntas del equipo aceptado al beneficiario.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ProjectQuestion::class, 'project_idea_id')->latest();
    }

    /**
     * Lista de requerimientos del sistema (una por proyecto).
     */
    public function requirement(): HasOne
    {
        return $this->hasOne(ProjectRequirement::class, 'project_idea_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'project_idea_tag')->withTimestamps();
    }
}
