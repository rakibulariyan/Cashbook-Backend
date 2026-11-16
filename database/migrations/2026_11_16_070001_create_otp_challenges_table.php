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
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('destination')->index(); // email or phone
            $table->string('channel', 16)->default('email'); // 'email', 'sms'
            $table->string('purpose', 32)->default('auth');
            $table->string('hashed_otp'); // bcrypt / sha256 hash - never plaintext!
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('resend_after'); // cooldown (60 seconds)
            $table->timestamp('expires_at')->index(); // 5 minutes validity
            $table->timestamp('verified_at')->nullable()->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['destination', 'purpose', 'verified_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');
    }
};
