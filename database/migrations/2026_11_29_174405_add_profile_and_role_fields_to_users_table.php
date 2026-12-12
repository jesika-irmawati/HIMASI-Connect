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
            $table->string('nim/nip', 20)->nullable()->unique();
            $table->string('no_hp', 20)->nullable();
            $table->string('prodi')->nullable();
            $table->string('foto')->nullable();
            $table->foreignId('role_id')->nullable()->constrained('roles')->restrictOnDelete();
            $table->string('position')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->dropForeign(['role_id']);
            }

            $table->dropUnique(['nim/nip']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nim/nip',
                'no_hp',
                'prodi',
                'foto',
                'role_id',
                'position',
                'is_active',
                'last_login_at',
            ]);
        });
    }
};
