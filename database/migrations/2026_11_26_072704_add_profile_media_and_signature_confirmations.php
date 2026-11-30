<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable()->after('email');
            $table->string('signature_path')->nullable()->after('avatar_path');
        });

        Schema::table('approvals', function (Blueprint $table): void {
            $table->string('signature_status', 30)->default('signed')->after('catatan');
            $table->foreignId('expected_signer_id')
                ->nullable()
                ->after('signature_status')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('signature_confirmed_at')->nullable()->after('expected_signer_id');

            $table->index(['signature_status', 'expected_signer_id'], 'approvals_sig_status_expected_idx');
        });
    }

    public function down(): void
    {
        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropIndex('approvals_sig_status_expected_idx');
            $table->dropConstrainedForeignId('expected_signer_id');
            $table->dropColumn(['signature_status', 'signature_confirmed_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['avatar_path', 'signature_path']);
        });
    }
};
