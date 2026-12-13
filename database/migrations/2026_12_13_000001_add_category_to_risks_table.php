<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds a free-text category to the risks, so that each organisation
     * can classify its risks with its own taxonomy.
     */
    public function up(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->string('category')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('risks', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
