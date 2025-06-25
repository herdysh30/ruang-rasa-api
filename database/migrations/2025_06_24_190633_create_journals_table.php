<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->text('content');
            $table->text('images')->nullable();
            $table->string('status')->default('published');
            $table->unsignedInteger('related_count')->default(0); 
            $table->unsignedInteger('comment_count')->default(0);
            $table->unsignedInteger('repost_count')->default(0);
            $table->unsignedInteger('share_count')->default(0); 
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
