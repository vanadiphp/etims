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

        Schema::table($p.'moves', function (Blueprint $table) use ($p): void {
            if (! Schema::hasColumn($p.'moves', 'etims_org_invc_no')) {
                $table->unsignedBigInteger('etims_org_invc_no')->nullable()->after('etims_invc_no');
            }
            if (! Schema::hasColumn($p.'moves', 'etims_refund_reason')) {
                $table->string('etims_refund_reason', 8)->nullable()->after('etims_org_invc_no');
            }
        });

        Schema::create($p.'etims_code_lists', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('cd_cls', 16);
            $table->string('cd', 16);
            $table->string('cd_nm')->nullable();
            $table->string('cd_desc')->nullable();
            $table->unsignedSmallInteger('srt_ord')->nullable();
            $table->boolean('use_yn')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'cd_cls', 'cd']);
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');
        Schema::dropIfExists($p.'etims_code_lists');

        Schema::table($p.'moves', function (Blueprint $table) use ($p): void {
            foreach (['etims_refund_reason', 'etims_org_invc_no'] as $col) {
                if (Schema::hasColumn($p.'moves', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
