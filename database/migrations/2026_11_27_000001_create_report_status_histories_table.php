<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_status_histories', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('report_id')->index();
            $table->enum('status', ['menunggu', 'diproses', 'selesai', 'dibatalkan']);
            $table->integer('changed_by_id')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_status_histories');
    }
};
