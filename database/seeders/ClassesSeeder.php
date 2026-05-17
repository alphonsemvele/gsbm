<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\Cycle;
use App\Models\Section;
use Illuminate\Database\Seeder;

/**
 * Crée (ou met à jour) les 16 classes du GSBLM, regroupées par cycle.
 *
 *   Maternelle Francophone : PS, MS, GS
 *   Primaire   Francophone : SIL, CP, CE1, CE2, CM1
 *   Nursery    Anglophone  : Pre-Nursery, Nursery 1, Nursery 2
 *   Primary    Anglophone  : Class 1 -> Class 5
 *
 * Idempotent.
 */
class ClassesSeeder extends Seeder
{
    public function run(): void
    {
        $franco = Section::where('code', 'SECF')->first();
        $anglo  = Section::where('code', 'SECA')->first();

        if (! $franco || ! $anglo) {
            $this->command->error('Sections introuvables. Lance d\'abord le seeder des sections.');
            return;
        }

        $cyclesFrancoMat = Cycle::where('section_id', $franco->id)->where('name', 'Maternelle')->first();
        $cyclesFrancoPri = Cycle::where('section_id', $franco->id)->where('name', 'Primaire')->first();
        $cyclesAngloNur  = Cycle::where('section_id', $anglo->id)->where('name', 'Nursery')->first();
        $cyclesAngloPri  = Cycle::where('section_id', $anglo->id)->where('name', 'Primary')->first();

        if (! $cyclesFrancoMat || ! $cyclesFrancoPri || ! $cyclesAngloNur || ! $cyclesAngloPri) {
            $this->command->error('Cycles manquants. Lance d\'abord CyclesSeeder.');
            return;
        }

        $classes = [
            // Maternelle Francophone
            ['name' => 'Petite Section',  'code' => 'PS',  'cycle' => $cyclesFrancoMat, 'section' => $franco],
            ['name' => 'Moyenne Section', 'code' => 'MS',  'cycle' => $cyclesFrancoMat, 'section' => $franco],
            ['name' => 'Grande Section',  'code' => 'GS',  'cycle' => $cyclesFrancoMat, 'section' => $franco],

            // Primaire Francophone
            ['name' => 'SIL', 'code' => 'SIL', 'cycle' => $cyclesFrancoPri, 'section' => $franco],
            ['name' => 'CP',  'code' => 'CP',  'cycle' => $cyclesFrancoPri, 'section' => $franco],
            ['name' => 'CE1', 'code' => 'CE1', 'cycle' => $cyclesFrancoPri, 'section' => $franco],
            ['name' => 'CE2', 'code' => 'CE2', 'cycle' => $cyclesFrancoPri, 'section' => $franco],
            ['name' => 'CM1', 'code' => 'CM1', 'cycle' => $cyclesFrancoPri, 'section' => $franco],

            // Nursery Anglophone
            ['name' => 'Pre-Nursery', 'code' => 'PN', 'cycle' => $cyclesAngloNur, 'section' => $anglo],
            ['name' => 'Nursery 1',   'code' => 'N1', 'cycle' => $cyclesAngloNur, 'section' => $anglo],
            ['name' => 'Nursery 2',   'code' => 'N2', 'cycle' => $cyclesAngloNur, 'section' => $anglo],

            // Primary Anglophone
            ['name' => 'Class 1', 'code' => 'C1', 'cycle' => $cyclesAngloPri, 'section' => $anglo],
            ['name' => 'Class 2', 'code' => 'C2', 'cycle' => $cyclesAngloPri, 'section' => $anglo],
            ['name' => 'Class 3', 'code' => 'C3', 'cycle' => $cyclesAngloPri, 'section' => $anglo],
            ['name' => 'Class 4', 'code' => 'C4', 'cycle' => $cyclesAngloPri, 'section' => $anglo],
            ['name' => 'Class 5', 'code' => 'C5', 'cycle' => $cyclesAngloPri, 'section' => $anglo],
        ];

        foreach ($classes as $data) {
            Classe::updateOrCreate(
                ['code' => $data['code']],
                [
                    'name'       => $data['name'],
                    'cycle_id'   => $data['cycle']->id,
                    'section_id' => $data['section']->id,
                    'status'     => 'Success',
                ]
            );
        }

        $this->command->info('✓ 16 classes synchronisées.');
    }
}
