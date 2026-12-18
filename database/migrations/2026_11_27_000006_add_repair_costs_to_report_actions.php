<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_actions', function (Blueprint $table): void {
            $table->decimal('biaya_perbaikan', 15, 2)->nullable()->after('foto');
            $table->string('sumber_dana', 150)->nullable()->after('biaya_perbaikan');
        });
    }

    public function down(): void
    {
        Schema::table('report_actions', function (Blueprint $table): void {
            $table->dropColumn(['biaya_perbaikan', 'sumber_dana']);
        });
    }
};
