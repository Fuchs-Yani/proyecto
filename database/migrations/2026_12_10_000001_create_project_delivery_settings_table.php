<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_delivery_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('testing_stage')->default(true);
            $table->boolean('repository')->default(true);
            $table->boolean('requirements_pdf')->default(true);
            $table->boolean('tests_pdf')->default(true);
            $table->boolean('final_image')->default(true);
            $table->timestamps();
        });

        DB::table('project_delivery_settings')->insert([
            'id' => 1,
            'testing_stage' => true,
            'repository' => true,
            'requirements_pdf' => true,
            'tests_pdf' => true,
            'final_image' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('project_delivery_settings');
    }
};
