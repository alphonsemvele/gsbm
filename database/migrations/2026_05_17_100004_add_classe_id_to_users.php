<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute la colonne `classe_id` sur `users`.
 *
 * Note : pas de FK stricte (cohérent avec la création de la table classes).
 * La relation Eloquent User::classe() suffit côté applicatif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'classe_id')) {
                $table->unsignedBigInteger('classe_id')->nullable()->after('cycle_id');
                $table->index('classe_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'classe_id')) {
                $table->dropIndex(['classe_id']);
                $table->dropColumn('classe_id');
            }
        });
    }
};
