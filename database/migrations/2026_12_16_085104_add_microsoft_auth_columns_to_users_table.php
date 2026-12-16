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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
            $table->string('microsoft_id')->nullable()->unique()->after('email');
            $table->string('microsoft_tenant_id')->nullable()->after('microsoft_id');
            $table->boolean('is_active')->default(true)->after('microsoft_tenant_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['microsoft_id']);
            $table->dropColumn([
                'microsoft_id',
                'microsoft_tenant_id',
                'is_active',
                'last_login_at',
            ]);
        });
    }
};
