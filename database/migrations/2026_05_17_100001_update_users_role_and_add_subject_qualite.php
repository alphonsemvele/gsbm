<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Élargit l'enum 'role' pour couvrir tous les rôles du GSBLM :
 *   student, admin, enseignant, directeur, secretaire, econome,
 *   medecin, celcom, securite, assistante_direction, vacataire,
 *   appoint, concierge, bibliothecaire
 *
 * Ajoute :
 *   - subject  : matière enseignée (utile pour les vacataires : Anglais, EPS, etc.)
 *   - qualite  : libellé libre pour préciser la fonction
 *                (ex: "Directeur Section Francophone", "Coordonnateur sécurité")
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nouveau enum role
        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role ENUM(
                'student',
                'admin',
                'enseignant',
                'directeur',
                'secretaire',
                'econome',
                'medecin',
                'celcom',
                'securite',
                'assistante_direction',
                'vacataire',
                'appoint',
                'concierge',
                'bibliothecaire'
            ) NOT NULL
        ");

        // Champs additionnels
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'subject')) {
                $table->string('subject')->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'qualite')) {
                $table->string('qualite')->nullable()->after('subject');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'qualite')) {
                $table->dropColumn('qualite');
            }
            if (Schema::hasColumn('users', 'subject')) {
                $table->dropColumn('subject');
            }
        });

        DB::statement("
            ALTER TABLE users
            MODIFY COLUMN role ENUM(
                'student','filiere','specialite','admin',
                'enseignant','concierge','bibliothecaire'
            ) NOT NULL
        ");
    }
};
