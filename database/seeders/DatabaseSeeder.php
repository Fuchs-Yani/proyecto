<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Orquesta todos los seeders necesarios para cargar el escenario completo
     * de demostración con un solo comando, incluidos los datos base y ampliados.
     *
     * Uso:
     * php artisan migrate --seed (primera carga: crea tablas y carga datos)
     * php artisan db:seed        (base ya migrada)
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(DemoDataSeeder::class);
        $this->call(ExtendedDemoSeeder::class);

        $this->command?->info('Base de datos lista con el escenario demo completo.');
    }
}
