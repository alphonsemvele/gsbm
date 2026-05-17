<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Importe les ~67 élèves du GSBLM (Francophones + Anglophones) à partir
 * des PDFs officiels des effectifs.
 *
 * Pour chaque élève :
 *   - role        : 'student'
 *   - email auto  : <slug>@eleve.gsblm.cm
 *   - matricule   : <code_classe>-XXXXXXXX
 *   - statut      : Success (actif)
 *
 * Idempotent (updateOrCreate sur email).
 */
class ElevesSeeder extends Seeder
{
    public function run(): void
    {
        // Index des classes par code pour résolution rapide
        $classesByCode = Classe::all()->keyBy('code');

        $eleves = $this->getEleves();

        $imported = 0;
        $skipped  = 0;
        $missing  = [];

        foreach ($eleves as $e) {
            $classe = $classesByCode[$e['classe_code']] ?? null;
            if (! $classe) {
                $missing[] = "{$e['name']} (classe {$e['classe_code']})";
                continue;
            }

            $email = $this->generateEmail($e['name']);

            // Skip si email déjà pris par un non-élève
            $existing = User::where('email', $email)->first();
            if ($existing && $existing->role !== 'student') {
                $skipped++;
                continue;
            }

            $matricule = $classe->code . '-' . str_pad((string) (10000 + $imported), 5, '0', STR_PAD_LEFT)
                . '-' . strtoupper(Str::random(3));

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name'       => $e['name'],
                    'role'       => 'student',
                    'section_id' => $classe->section_id,
                    'cycle_id'   => $classe->cycle_id,
                    'classe_id'  => $classe->id,
                    'matricule'  => $matricule,
                    'contact'    => '0000000000',
                    'status'     => 'Success',
                    'password'   => bcrypt('password'),
                ]
            );
            $imported++;
        }

        $this->command->info("✓ {$imported} élèves importés ({$skipped} ignorés).");
        if (! empty($missing)) {
            $this->command->warn('Élèves non importés (classe introuvable) :');
            foreach ($missing as $m) {
                $this->command->warn("  - {$m}");
            }
        }
    }

    private function generateEmail(string $fullName): string
    {
        return Str::slug($fullName, '.') . '@eleve.gsblm.cm';
    }

    /**
     * Liste exhaustive des élèves — strictement issue des PDFs SECTION_FRANCO et SECTION_ANGLO.
     */
    private function getEleves(): array
    {
        return [
            // =====================================================
            // SECTION FRANCOPHONE — Maternelle
            // =====================================================

            // Petite Section (PS)
            ['classe_code' => 'PS', 'name' => 'BIBI NTSAMA Anastasie Elvira'],
            ['classe_code' => 'PS', 'name' => 'NGANAMA Marguerite'],
            ['classe_code' => 'PS', 'name' => 'KOUONANG NGUIPDOM Ange Divine'],
            ['classe_code' => 'PS', 'name' => 'TIONANG KWENOU Samuel Curtis'],
            ['classe_code' => 'PS', 'name' => 'KOUNOU Catherine Josiane'],

            // Moyenne Section (MS)
            ['classe_code' => 'MS', 'name' => 'NSIA ATANGANA Appolonie Kendra'],
            ['classe_code' => 'MS', 'name' => 'MBOMO MEKA Alexandre'],
            ['classe_code' => 'MS', 'name' => 'DOUBOUM NDOKOTO Prince'],
            ['classe_code' => 'MS', 'name' => 'KUNU EBENDA Catherine'],

            // Grande Section (GS)
            ['classe_code' => 'GS', 'name' => 'NGOGELAN ESALA Jean M.'],
            ['classe_code' => 'GS', 'name' => 'LINGOK NGUENE Israella'],
            ['classe_code' => 'GS', 'name' => 'OWONA Océane Annette F.'],
            ['classe_code' => 'GS', 'name' => 'FOUDA FOUDA Céline Laurrène'],

            // =====================================================
            // SECTION FRANCOPHONE — Primaire
            // =====================================================

            // SIL
            ['classe_code' => 'SIL', 'name' => 'ANAMBA ONANA Thérèse Charonne'],
            ['classe_code' => 'SIL', 'name' => 'MANGA Marie Justin G.'],
            ['classe_code' => 'SIL', 'name' => 'ONAMBELE ELOUNDOU Danielle'],

            // CP
            ['classe_code' => 'CP', 'name' => 'MENGUE BELINGA Eloisa'],
            ['classe_code' => 'CP', 'name' => 'ONOMO ENYEGUE Paulin'],

            // CE1
            ['classe_code' => 'CE1', 'name' => 'NGA ONANA ATANGANA Cécile'],
            ['classe_code' => 'CE1', 'name' => 'ODOU Franck Darel'],
            ['classe_code' => 'CE1', 'name' => 'ETOGO BELLA Alain Dorel'],

            // CE2
            ['classe_code' => 'CE2', 'name' => 'EKANI MINTSA Sébastien'],
            ['classe_code' => 'CE2', 'name' => 'MBOMO ATEBA Marlyse Samuelle'],
            ['classe_code' => 'CE2', 'name' => 'ETOGA BENE Alain'],
            ['classe_code' => 'CE2', 'name' => 'EKANGA Dieudonné BIWOLE St Claire'],
            ['classe_code' => 'CE2', 'name' => 'NSENE OWONA Rosalie'],

            // CM1
            ['classe_code' => 'CM1', 'name' => 'NGUL NTI OWONO S.P'],
            ['classe_code' => 'CM1', 'name' => 'ETOGA Alain Wilfrid'],
            ['classe_code' => 'CM1', 'name' => 'MENDOUGA BIWOLE Suzanne Orchelle'],
            ['classe_code' => 'CM1', 'name' => 'MBARGA OKALA Christy'],
            ['classe_code' => 'CM1', 'name' => 'FOUDA EBOZOA Michel Nelson'],

            // =====================================================
            // SECTION ANGLOPHONE — Nursery
            // =====================================================

            // Pre-Nursery (PN)
            ['classe_code' => 'PN', 'name' => 'BILOA MELINGUI Huguette Alexandre'],
            ['classe_code' => 'PN', 'name' => 'NKOMO Anais'],
            ['classe_code' => 'PN', 'name' => 'MENGUE Kendrick'],

            // Nursery 1 (N1)
            ['classe_code' => 'N1', 'name' => 'AHANDA ESSOMBA Léon Adriel'],
            ['classe_code' => 'N1', 'name' => 'FAMA Michelle Olivia'],
            ['classe_code' => 'N1', 'name' => 'MANGUELE Abigaëlle'],
            ['classe_code' => 'N1', 'name' => 'MENGUE ELOUNDOU Audrey'],
            ['classe_code' => 'N1', 'name' => 'NGO MANDONG Angèle'],
            ['classe_code' => 'N1', 'name' => 'NYUIZESI Wesley Rannyuy'],
            ['classe_code' => 'N1', 'name' => 'ONANA MBO Nicaise Ashley'],

            // Nursery 2 (N2)
            ['classe_code' => 'N2', 'name' => 'EDOA WEFUAN Eva Majella'],
            ['classe_code' => 'N2', 'name' => 'EKAMBI AMOUGOU Ruth Anna Eva'],
            ['classe_code' => 'N2', 'name' => 'EKONGOLO ELOUNDOU Joseph'],
            ['classe_code' => 'N2', 'name' => 'FOINTAMA ABIDA Tyson'],
            ['classe_code' => 'N2', 'name' => 'MINTOUME ATANGANA Martin'],
            ['classe_code' => 'N2', 'name' => 'NGONO KOUNOU Nicole Eliora'],
            ['classe_code' => 'N2', 'name' => 'NTSANGA NNOMO Simon'],

            // =====================================================
            // SECTION ANGLOPHONE — Primary
            // =====================================================

            // Class 1 (C1)
            ['classe_code' => 'C1', 'name' => 'AVONG MAYOR Marie'],
            ['classe_code' => 'C1', 'name' => 'MADJIVBAI Daniel'],
            ['classe_code' => 'C1', 'name' => 'NGOBA NGANDJOUM'],

            // Class 2 (C2)
            ['classe_code' => 'C2', 'name' => 'FOUDA ONANA Josépha'],
            ['classe_code' => 'C2', 'name' => 'HOUBOUROU TCHOUAKAM Jean David Prince'],
            ['classe_code' => 'C2', 'name' => 'KOA ATANGANA Joanna'],
            ['classe_code' => 'C2', 'name' => 'NDJIKI BANACK Rose'],

            // Class 3 (C3)
            ['classe_code' => 'C3', 'name' => 'AFOUBOU OKALA Suzane Daina'],
            ['classe_code' => 'C3', 'name' => 'BAYIHA Marceline Sarah-Michelle'],
            ['classe_code' => 'C3', 'name' => 'ELOUNDOU Etienne Dacquin'],
            ['classe_code' => 'C3', 'name' => 'EMMA OKONO Josepha'],
            ['classe_code' => 'C3', 'name' => 'NKE ATANGANA Ruphine'],

            // Class 4 (C4)
            ['classe_code' => 'C4', 'name' => 'BETHSHEBA Bright Metem'],
            ['classe_code' => 'C4', 'name' => 'EKANI ELOUNDOU Franck Martin'],
            ['classe_code' => 'C4', 'name' => 'Joseph-Gabriel MASSAGA'],
            ['classe_code' => 'C4', 'name' => 'NANCY OMGBA Patricia'],
            ['classe_code' => 'C4', 'name' => 'NKOA Ferdinand Daniel'],

            // Class 5 (C5)
            ['classe_code' => 'C5', 'name' => 'EMANA ETOGA Josué P.M'],
            ['classe_code' => 'C5', 'name' => 'ONANA Amandine Faustine'],
        ];
    }
}
