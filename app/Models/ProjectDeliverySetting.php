<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectDeliverySetting extends Model
{
    /**
     * Las únicas condiciones disponibles para cerrar un proyecto.
     *
     * @var array<string, array{label: string, hint: string}>
     */
    public const REQUIREMENTS = [
        'testing_stage' => [
            'label' => 'Etapa de Pruebas aprobada',
            'hint' => 'El profesor debe aprobar al menos un avance de la etapa Pruebas.',
        ],
        'repository' => [
            'label' => 'Repositorio del proyecto',
            'hint' => 'Cargá el enlace del repositorio desde el inicio del proyecto.',
        ],
        'requirements_pdf' => [
            'label' => 'Documentación de requerimientos en PDF',
            'hint' => 'Adjuntá el documento final de requerimientos en formato PDF.',
        ],
        'tests_pdf' => [
            'label' => 'Documentación de pruebas en PDF',
            'hint' => 'Adjuntá el informe de pruebas realizadas en formato PDF.',
        ],
        'final_image' => [
            'label' => 'Imagen del sistema terminado',
            'hint' => 'Subí una captura o imagen del producto final para exhibirlo.',
        ],
    ];

    protected $fillable = [
        'testing_stage',
        'repository',
        'requirements_pdf',
        'tests_pdf',
        'final_image',
    ];

    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::REQUIREMENTS), 'boolean');
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            array_fill_keys(array_keys(self::REQUIREMENTS), true),
        );
    }
}
