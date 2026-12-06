<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('super', 'basic', 'editor', 'reader') NOT NULL DEFAULT 'editor'");
        DB::table('users')->where('role', 'basic')->update(['role' => 'editor']);
        DB::statement("ALTER TABLE users MODIFY role ENUM('super', 'editor', 'reader') NOT NULL DEFAULT 'editor'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('super', 'basic', 'editor', 'reader') NOT NULL DEFAULT 'basic'");
        DB::table('users')->where('role', 'editor')->update(['role' => 'basic']);
        DB::statement("ALTER TABLE users MODIFY role ENUM('super', 'basic', 'reader') NOT NULL DEFAULT 'basic'");
    }
};
