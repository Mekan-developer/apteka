<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The key pharmacies when the mark was introduced, in lowercase. From then on admins keep the list themselves.
     */
    private const array INITIAL_KEY_PHARMACIES = ['mga', 'rysgally el', 'comuc', 'yewropa', 'erkin', 'm yol'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->boolean('is_key')->default(false);
        });

        DB::table('pharmacies')
            ->whereIn(DB::raw('lower(trim(name))'), self::INITIAL_KEY_PHARMACIES)
            ->update(['is_key' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropColumn('is_key');
        });
    }
};
