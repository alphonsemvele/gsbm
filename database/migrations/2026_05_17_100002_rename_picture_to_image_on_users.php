<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renomme la colonne `picture` en `image`.
 *
 * Le code Volt (eleve & personnel) utilise déjà `$user->image` et stocke dans
 * `image`, mais la BDD avait `picture`. Conséquence : les photos uploadées
 * n'étaient jamais persistées (Eloquent ignorait silencieusement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'picture') && ! Schema::hasColumn('users', 'image')) {
                $table->renameColumn('picture', 'image');
            } elseif (! Schema::hasColumn('users', 'image')) {
                $table->string('image')->nullable()->after('cycle_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'image') && ! Schema::hasColumn('users', 'picture')) {
                $table->renameColumn('image', 'picture');
            }
        });
    }
};
