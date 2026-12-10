<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fusiona la etapa "Diseño" dentro de "Desarrollo" en los avances existentes.
     */
    public function up(): void
    {
        DB::table('project_updates')
            ->where('stage', 'diseno')
            ->update(['stage' => 'desarrollo']);
    }

    /**
     * No es posible distinguir qué avances pertenecían a "Diseño" antes de la fusión.
     */
    public function down(): void
    {
        //
    }
};
