<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
public function up()
{
    Schema::create('emails', function (Blueprint $table) {
        $table->id();
        $table->foreignId('email_account_id')->constrained()->onDelete('cascade');
        $table->string('message_id')->nullable();
        $table->string('subject')->nullable();
        $table->string('from')->nullable();
        $table->text('to')->nullable();
        $table->text('cc')->nullable();
        $table->text('bcc')->nullable();
        $table->text('body')->nullable();
        $table->boolean('has_attachments')->default(false);
        $table->timestamp('sent_at')->nullable();
        $table->boolean('is_read')->default(false);
        $table->string('folder')->default('inbox');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emails');
    }
};
