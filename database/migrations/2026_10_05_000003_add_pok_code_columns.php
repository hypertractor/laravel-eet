<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('pok_code', 64)->nullable()->after('fik_code');
        });

        DB::table('receipts')->whereNotNull('fik_code')->update([
            'pok_code' => DB::raw('fik_code'),
        ]);

        Schema::table('eet_submissions', function (Blueprint $table) {
            $table->string('pok_code', 64)->nullable()->after('fik_code');
        });

        DB::table('eet_submissions')->whereNotNull('fik_code')->update([
            'pok_code' => DB::raw('fik_code'),
        ]);
    }

    public function down(): void
    {
        Schema::table('eet_submissions', function (Blueprint $table) {
            $table->dropColumn('pok_code');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn('pok_code');
        });
    }
};
