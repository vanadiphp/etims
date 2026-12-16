<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::table($p.'moves', function (Blueprint $table): void {
            $table->string('etims_state', 16)->nullable()->after('state');
            $table->unsignedBigInteger('etims_invc_no')->nullable()->after('etims_state');
            $table->string('etims_cu_invoice_no')->nullable()->after('etims_invc_no');
            $table->string('etims_receipt_no')->nullable()->after('etims_cu_invoice_no');
            $table->string('etims_signature')->nullable()->after('etims_receipt_no');
            $table->string('etims_internal_data')->nullable()->after('etims_signature');
            $table->text('etims_qr')->nullable()->after('etims_internal_data');
            $table->text('etims_last_error')->nullable()->after('etims_qr');
        });

        Schema::create($p.'etims_sequences', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('branch_id', 8);
            $table->unsignedBigInteger('next_invc_no')->default(1);
            $table->timestamps();
            $table->unique(['company_id', 'branch_id']);
        });

        Schema::create($p.'etims_submissions', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->foreignId('move_id')->constrained($p.'moves')->cascadeOnDelete();
            $table->string('status', 16)->default('pending');
            $table->unsignedBigInteger('invc_no')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamps();
            $table->index(['status', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::dropIfExists($p.'etims_submissions');
        Schema::dropIfExists($p.'etims_sequences');

        Schema::table($p.'moves', function (Blueprint $table): void {
            $table->dropColumn([
                'etims_state',
                'etims_invc_no',
                'etims_cu_invoice_no',
                'etims_receipt_no',
                'etims_signature',
                'etims_internal_data',
                'etims_qr',
                'etims_last_error',
            ]);
        });
    }
};
