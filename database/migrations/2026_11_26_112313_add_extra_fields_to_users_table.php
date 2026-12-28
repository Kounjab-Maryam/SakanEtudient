
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'establishment')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('establishment')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'budget')) {
            Schema::table('users', function (Blueprint $table) {
                $table->integer('budget')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Ne pas supprimer les colonnes existantes.
    }
};
