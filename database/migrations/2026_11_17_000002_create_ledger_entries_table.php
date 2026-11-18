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
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignUuid('party_id')->constrained('parties')->cascadeOnDelete();
            $table->string('direction', 10); // GAVE, GOT
            $table->decimal('amount', 15, 2);
            $table->timestamp('entry_date');
            $table->timestamp('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('payment_mode', 30)->nullable();
            $table->text('attachment_url')->nullable();
            $table->boolean('is_reversed')->default(false);
            $table->uuid('reversal_of_entry_id')->nullable()->index();
            $table->text('reversal_reason')->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['party_id', 'entry_date']);
            $table->index(['business_id', 'entry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
