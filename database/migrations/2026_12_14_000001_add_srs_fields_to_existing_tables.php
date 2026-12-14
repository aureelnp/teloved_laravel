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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('buyer')->after('email');
            $table->string('status')->default('active')->after('role');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_electronic')->default(false)->after('description');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('moderation_status')->default('pending')->after('is_active');
            $table->string('video_url')->nullable()->after('moderation_status');
            $table->string('serial_number')->nullable()->after('video_url');
            $table->text('rejection_reason')->nullable()->after('serial_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_electronic');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['moderation_status', 'video_url', 'serial_number', 'rejection_reason']);
        });
    }
};
