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
        Schema::table('admin_users', function (Blueprint $table) {
            $table->string('display_name')->nullable()->after('name');
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('job_title', 128)->nullable()->after('role');
            $table->string('department', 128)->nullable()->after('job_title');
            $table->text('bio')->nullable()->after('department');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->string('pending_email')->nullable()->after('avatar_path');
        });

        Schema::table('otp_challenges', function (Blueprint $table) {
            $table->timestamp('consumed_at')->nullable()->after('verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropColumn([
                'display_name',
                'phone',
                'job_title',
                'department',
                'bio',
                'avatar_path',
                'pending_email',
            ]);
        });

        Schema::table('otp_challenges', function (Blueprint $table) {
            $table->dropColumn('consumed_at');
        });
    }
};
