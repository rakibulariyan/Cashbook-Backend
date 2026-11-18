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
        Schema::create('parties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name');
            $table->string('mobile', 20)->nullable();
            $table->string('normalized_mobile', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('type', 20)->default('CUSTOMER'); // CUSTOMER, SUPPLIER, BOTH
            $table->text('address')->nullable();
            $table->string('gstin', 30)->nullable();
            $table->text('notes')->nullable();
            $table->string('tags')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0.00);
            $table->string('opening_balance_type', 20)->default('SETTLED'); // GET, GAVE, SETTLED
            $table->timestamp('opening_balance_date')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'is_archived']);
            $table->index(['business_id', 'normalized_mobile']);
            $table->index(['business_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parties');
    }
};
