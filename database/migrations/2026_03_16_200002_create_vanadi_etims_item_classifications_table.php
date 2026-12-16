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

        Schema::create($p.'etims_item_classifications', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('item_cls_cd', 16);
            $table->string('item_cls_nm')->nullable();
            $table->unsignedTinyInteger('item_cls_lvl')->nullable();
            $table->string('tax_ty_cd', 8)->nullable();
            $table->boolean('use_yn')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'item_cls_cd']);
        });

        if (! Schema::hasColumn($p.'products', 'etims_synced_at')) {
            Schema::table($p.'products', function (Blueprint $table): void {
                $table->timestamp('etims_synced_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        if (Schema::hasColumn($p.'products', 'etims_synced_at')) {
            Schema::table($p.'products', function (Blueprint $table): void {
                $table->dropColumn('etims_synced_at');
            });
        }

        Schema::dropIfExists($p.'etims_item_classifications');
    }
};
