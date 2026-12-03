<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Draft only. This directory is deliberately outside Laravel's automatic migration path.
// It depends on the approved Fase 2 schema having added password_hash and status_akun.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumns('pengguna', ['password_hash', 'status_akun'])) {
            throw new \RuntimeException('Apply and verify the approved pengguna authentication schema before this draft.');
        }

        if (Schema::hasColumn('pengguna', 'activation_token_hash')
            || Schema::hasColumn('pengguna', 'activation_expires_at')) {
            throw new \RuntimeException('Activation columns are partially or fully present; inspect schema before proceeding.');
        }

        Schema::table('pengguna', function (Blueprint $table): void {
            $table->string('activation_token_hash', 64)->nullable()->unique();
            $table->dateTime('activation_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengguna', 'activation_token_hash')
            && Schema::hasColumn('pengguna', 'activation_expires_at')) {
            Schema::table('pengguna', function (Blueprint $table): void {
                $table->dropUnique(['activation_token_hash']);
                $table->dropColumn(['activation_token_hash', 'activation_expires_at']);
            });
        }
    }
};
