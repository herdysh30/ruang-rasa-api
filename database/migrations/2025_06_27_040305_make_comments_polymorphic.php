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
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['journal_id']);
            $table->dropColumn('journal_id');

            $table->unsignedBigInteger('commentable_id')->after('id');
            $table->string('commentable_type')->after('commentable_id');

            $table->index(['commentable_id', 'commentable_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['commentable_id', 'commentable_type']);

            $table->dropColumn('commentable_type');
            $table->dropColumn('commentable_id');

            $table->foreignId('journal_id')->after('id')->constrained('journals')->onDelete('cascade');
        });
    }
};
