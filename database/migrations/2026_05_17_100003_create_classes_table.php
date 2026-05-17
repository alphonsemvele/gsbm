<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `classes` : représente la classe concrète d'un élève
 * (PS, MS, GS, SIL, CP, CE1, CE2, CM1, Pre-Nursery, Nursery 1/2,
 *  Class 1/2/3/4/5).
 *
 * Hiérarchie : Section -> Cycle -> Classe
 *
 * Note : pas de contraintes FK strictes pour éviter les soucis de
 * compatibilité avec les types de colonnes existants (Blueprint legacy).
 * Les relations Eloquent (belongsTo / hasMany) suffisent côté applicatif.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nettoie une éventuelle création partielle d'un précédent essai
        Schema::dropIfExists('classes');

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedBigInteger('cycle_id');
            $table->unsignedBigInteger('section_id');
            $table->enum('status', ['pending', 'Success', 'failed'])->default('Success');
            $table->timestamps();

            $table->index('cycle_id');
            $table->index('section_id');
            $table->index(['cycle_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
