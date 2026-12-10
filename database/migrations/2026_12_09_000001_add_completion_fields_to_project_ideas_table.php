<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos de repositorio y entrega final del proyecto.
     */
    public function up(): void
    {
        Schema::table('project_ideas', function (Blueprint $table) {
            $table->string('repository_url', 2048)->nullable()->after('description');
            $table->string('requirements_pdf_path')->nullable()->after('repository_url');
            $table->string('tests_pdf_path')->nullable()->after('requirements_pdf_path');
            $table->string('final_image_path')->nullable()->after('tests_pdf_path');
            $table->timestamp('completed_at')->nullable()->after('final_image_path');
            $table->foreignId('completed_by')->nullable()->after('completed_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['status', 'completed_at']);
        });

        // Los proyectos que ya estaban terminados reciben una fecha de cierre
        // para que aparezcan ordenados en la nueva galería.
        DB::table('project_ideas')
            ->where('status', 'completed')
            ->whereNull('completed_at')
            ->update(['completed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('project_ideas', function (Blueprint $table) {
            $table->dropForeign(['completed_by']);
            $table->dropIndex(['status', 'completed_at']);
            $table->dropColumn([
                'repository_url',
                'requirements_pdf_path',
                'tests_pdf_path',
                'final_image_path',
                'completed_at',
                'completed_by',
            ]);
        });
    }
};
