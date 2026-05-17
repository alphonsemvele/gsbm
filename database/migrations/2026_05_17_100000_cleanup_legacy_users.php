<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nettoie les utilisateurs avec des rôles obsolètes ('filiere', 'specialite')
 * AVANT de modifier l'enum 'role', sinon MySQL refuse l'ALTER TABLE.
 *
 * Vestiges identifiés : user id=8 avec role='filiere'.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Suppression des utilisateurs avec rôles obsolètes
        DB::table('users')
            ->whereIn('role', ['filiere', 'specialite'])
            ->delete();
    }

    public function down(): void
    {
        // Irréversible — les données supprimées étaient des vestiges sans valeur
    }
};
