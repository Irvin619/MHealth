<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients') && ! Schema::hasTable('patients')) {
            Schema::table('emotion_maps', function (Blueprint $table): void {
                $table->dropForeign(['client_id']);
            });
            Schema::table('narrative_prompts', function (Blueprint $table): void {
                $table->dropForeign(['client_id']);
            });

            Schema::rename('clients', 'patients');
        }

        if (Schema::hasColumn('patients', 'client_id')) {
            Schema::table('patients', function (Blueprint $table): void {
                $table->renameColumn('client_id', 'patient_id');
            });
        }

        foreach (['emotion_maps', 'narrative_prompts'] as $tableName) {
            if (Schema::hasColumn($tableName, 'client_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->renameColumn('client_id', 'patient_id');
                });
            }

            if (Schema::hasColumn($tableName, 'patient_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->foreign('patient_id', "{$tableName}_patient_id_foreign")
                        ->references('patient_id')
                        ->on('patients')
                        ->cascadeOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['emotion_maps', 'narrative_prompts'] as $tableName) {
            if (Schema::hasColumn($tableName, 'patient_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->dropForeign("{$tableName}_patient_id_foreign");
                    $table->renameColumn('patient_id', 'client_id');
                });
            }
        }

        if (Schema::hasTable('patients') && ! Schema::hasTable('clients')) {
            if (Schema::hasColumn('patients', 'patient_id')) {
                Schema::table('patients', function (Blueprint $table): void {
                    $table->renameColumn('patient_id', 'client_id');
                });
            }

            Schema::rename('patients', 'clients');
        }

        foreach (['emotion_maps', 'narrative_prompts'] as $tableName) {
            if (Schema::hasColumn($tableName, 'client_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->foreign('client_id', "{$tableName}_client_id_foreign")
                        ->references('client_id')
                        ->on('clients')
                        ->cascadeOnDelete();
                });
            }
        }
    }
};
