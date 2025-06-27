<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('related', function (Blueprint $table) {
            $table->dropForeign(['journal_id']);
            $table->dropColumn('journal_id');

            $table->unsignedBigInteger('likable_id')->nullable()->after('id');
            $table->string('likable_type')->nullable()->after('likable_id');

            $table->index(['likable_id', 'likable_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('related', function (Blueprint $table) {
            $table->dropIndex(['likable_id', 'likable_type']);
            $table->dropColumn('likable_type');
            $table->dropColumn('likable_id');

            $table->foreignId('journal_id')->after('id')->constrained('journals')->onDelete('cascade');
        });
    }
};
