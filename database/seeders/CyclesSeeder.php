<?php

namespace Database\Seeders;

use App\Models\Cycle;
use App\Models\Section;
use Illuminate\Database\Seeder;

/**
 * Crée (ou met à jour) les 4 cycles du GSBLM :
 *   - Maternelle Francophone / Primaire Francophone
 *   - Nursery Anglophone     / Primary Anglophone
 *
 * Idempotent : utilise updateOrCreate, donc peut être relancé sans dégât.
 */
class CyclesSeeder extends Seeder
{
    public function run(): void
    {
        $franco = Section::where('code', 'SECF')->first();
        $anglo  = Section::where('code', 'SECA')->first();

        if (! $franco || ! $anglo) {
            $this->command->error('Sections SECF et/ou SECA introuvables. Lance d\'abord le seeder des sections.');
            return;
        }

        // Nettoyage du vestige "MATERNELLE" tout en majuscules
        Cycle::where('name', 'MATERNELLE')
            ->where('section_id', $anglo->id)
            ->update(['name' => 'Nursery']);

        $cycles = [
            ['name' => 'Maternelle', 'section_id' => $franco->id],
            ['name' => 'Primaire',   'section_id' => $franco->id],
            ['name' => 'Nursery',    'section_id' => $anglo->id],
            ['name' => 'Primary',    'section_id' => $anglo->id],
        ];

        foreach ($cycles as $data) {
            Cycle::updateOrCreate(
                ['name' => $data['name'], 'section_id' => $data['section_id']],
                ['status' => 'Success']
            );
        }

        $this->command->info('✓ 4 cycles synchronisés.');
    }
}
