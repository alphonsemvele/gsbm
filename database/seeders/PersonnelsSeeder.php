<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Importe les 31 personnels du GSBLM à partir du recensement officiel.
 *
 *  - 7 Administratifs (Directeurs, Économe, Assistante, CELCOM, Médecin, Sécurité)
 *  - 16 Enseignants titulaires (un par classe)
 *  - 7 Vacataires (Anglais, ACLN, French, EPS, Chinois, Russe, Informatique)
 *  - 1 Personnel d'appoint
 *
 * Email auto-généré : <slug>@gsblm.cm
 * Contact : 0000000000 (placeholder à remplir manuellement)
 *
 * Idempotent : updateOrCreate sur la base de l'email.
 */
class PersonnelsSeeder extends Seeder
{
    public function run(): void
    {
        $franco = Section::where('code', 'SECF')->first();
        $anglo  = Section::where('code', 'SECA')->first();

        // Index des classes par code pour résolution rapide
        $classesByCode = Classe::all()->keyBy('code');

        $personnels = $this->getPersonnels($franco, $anglo, $classesByCode);

        $imported = 0;
        $skipped = 0;

        foreach ($personnels as $p) {
            $email = $this->generateEmail($p['name']);

            // Évite les doublons d'email auto-générés
            $existing = User::where('email', $email)->first();
            if ($existing && $existing->role !== 'student') {
                $skipped++;
                continue;
            }

            $matricule = 'PERS-' . str_pad((string) (1000 + $imported), 4, '0', STR_PAD_LEFT)
                . '-' . strtoupper(Str::random(4));

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name'       => $p['name'],
                    'role'       => $p['role'],
                    'qualite'    => $p['qualite']     ?? null,
                    'subject'    => $p['subject']     ?? null,
                    'section_id' => $p['section_id']  ?? null,
                    'cycle_id'   => $p['cycle_id']    ?? null,
                    'classe_id'  => $p['classe_id']   ?? null,
                    'matricule'  => $matricule,
                    'contact'    => '0000000000',
                    'status'     => 'Success',
                    'password'   => bcrypt('password'),
                ]
            );
            $imported++;
        }

        $this->command->info("✓ {$imported} personnels importés ({$skipped} ignorés).");
    }

    /**
     * Slug + suffixe domaine.
     * "NSOE Désiré Célestin" -> "nsoe.desire.celestin@gsblm.cm"
     */
    private function generateEmail(string $fullName): string
    {
        $slug = Str::slug($fullName, '.');
        return $slug . '@gsblm.cm';
    }

    /**
     * Récupère un classe_id depuis l'index par code, avec son cycle et sa section.
     */
    private function resolveClass($classesByCode, string $code): array
    {
        $classe = $classesByCode[$code] ?? null;
        if (! $classe) {
            return [];
        }
        return [
            'classe_id'  => $classe->id,
            'cycle_id'   => $classe->cycle_id,
            'section_id' => $classe->section_id,
        ];
    }

    /**
     * Liste exhaustive du personnel — strictement issue du PDF "Recensement".
     */
    private function getPersonnels($franco, $anglo, $classesByCode): array
    {
        $personnels = [];

        // ============================================================
        // A. PERSONNEL ADMINISTRATIF (7)
        // ============================================================
        $personnels[] = [
            'name'       => 'NSOE Désiré Célestin',
            'role'       => 'directeur',
            'qualite'    => 'Directeur Section Francophone',
            'section_id' => $franco?->id,
        ];
        $personnels[] = [
            'name'       => 'EKOUNDA Marie Claire',
            'role'       => 'directeur',
            'qualite'    => 'Directeur Section Anglophone',
            'section_id' => $anglo?->id,
        ];
        $personnels[] = [
            'name'    => 'AMOUGOU NANG Audrey Murielle',
            'role'    => 'econome',
            'qualite' => 'Économe',
        ];
        $personnels[] = [
            'name'    => 'LWANGA BOUH Dora',
            'role'    => 'assistante_direction',
            'qualite' => 'Assistante de direction',
        ];
        $personnels[] = [
            'name'    => 'NTSAMA Grégoire',
            'role'    => 'celcom',
            'qualite' => 'CELCOM',
        ];
        $personnels[] = [
            'name'    => 'EFFA Michel',
            'role'    => 'medecin',
            'qualite' => 'Médecin de la structure',
        ];
        $personnels[] = [
            'name'    => 'EYENGA Emile',
            'role'    => 'securite',
            'qualite' => 'Coordonnateur de la sécurité',
        ];

        // ============================================================
        // B. PERSONNEL ENSEIGNANT TITULAIRE (16)
        // ============================================================
        // Mapping : nom -> classe attitrée
        $enseignants = [
            'ANGAYENE MINGZEME Marie Louise'  => 'CE1',
            'ANYE MAMBO ALVINE'               => 'N1',
            'ANYOUZO\'O EKONO Doriane'        => 'MS',
            'EYOUNG VANILLI EGBE TINSON'      => 'C4',
            'ATEDZOE BITOGO Marie Mathilde'   => 'CE2',
            'EWAH Jacqueline MBUOPA'          => 'N2',
            'MANGA ODETTE ROSINE'             => 'SIL',
            'MASSAGA Lissa Muriel'            => 'C2',
            'MBEATEM ATABONG Livinus'         => 'C5',
            'MOMOUT MONDE Aicha'              => 'PS',
            'MUNYAH EKU Eveltine'             => 'PN',
            'NGO BALEMA Pauline'              => 'CM1',
            'NOUBISSI NJAMENY Judith'         => 'CP',
            'NSOSEVECINI PISHERINE Sarim'     => 'C3',
            'OKONO EKOTTO GUETONNE'           => 'GS',
            'TOSI Vera NANGE'                 => 'C1',
        ];

        foreach ($enseignants as $name => $classeCode) {
            $personnels[] = array_merge(
                [
                    'name'    => $name,
                    'role'    => 'enseignant',
                    'qualite' => 'Enseignant titulaire',
                ],
                $this->resolveClass($classesByCode, $classeCode)
            );
        }

        // ============================================================
        // C. PERSONNEL ENSEIGNANT VACATAIRE (7)
        // ============================================================
        $vacataires = [
            ['name' => 'ALEGUE BIDJANG Rita Alexandra', 'subject' => 'Anglais'],
            ['name' => 'ESSOMBA MBALA Nicolas',         'subject' => 'ACLN'],
            ['name' => 'MENYE AURELIE SOLANGE',         'subject' => 'French'],
            ['name' => 'TABI ASSE Chanel',              'subject' => 'EPS'],
            ['name' => 'DONG OYONO Philippe',           'subject' => 'Chinois'],
            ['name' => 'MENGUE Agathe',                 'subject' => 'Russe'],
            ['name' => 'NGUINI Antoine',                'subject' => 'Informatique'],
        ];

        foreach ($vacataires as $v) {
            $personnels[] = [
                'name'    => $v['name'],
                'role'    => 'vacataire',
                'subject' => $v['subject'],
                'qualite' => "Vacataire — {$v['subject']}",
            ];
        }

        // ============================================================
        // D. PERSONNEL D'APPOINT (1)
        // ============================================================
        $personnels[] = [
            'name'    => 'MVONDO Jean Gaël',
            'role'    => 'appoint',
            'qualite' => 'Personnel d\'appoint',
        ];

        return $personnels;
    }
}
