<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->rebuildSqliteTable();

            return;
        }

        Schema::table('class_learners', function (Blueprint $table): void {
            if (! Schema::hasColumn('class_learners', 'semester_id')) {
                return;
            }

            $table->dropForeign(['semester_id']);
            $table->dropColumn('semester_id');
        });

        $indexes = collect(Schema::getIndexes('class_learners'));

        Schema::table('class_learners', function (Blueprint $table) use ($indexes): void {
            if (! $indexes->contains('name', 'class_learners_learner_id_index')) {
                $table->index('learner_id');
            }

            if ($indexes->contains('name', 'class_learners_learner_id_class_id_academic_year_id_unique')) {
                $table->dropUnique(['learner_id', 'class_id', 'academic_year_id']);
            }

            if (! $indexes->contains('name', 'class_learners_academic_year_id_learner_id_unique')) {
                $table->unique(['academic_year_id', 'learner_id']);
            }
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->restoreSqliteTable();

            return;
        }

        $indexes = collect(Schema::getIndexes('class_learners'));

        Schema::table('class_learners', function (Blueprint $table) use ($indexes): void {
            if ($indexes->contains('name', 'class_learners_academic_year_id_learner_id_unique')) {
                $table->dropUnique(['academic_year_id', 'learner_id']);
            }

            if (! $indexes->contains('name', 'class_learners_learner_id_class_id_academic_year_id_unique')) {
                $table->unique(['learner_id', 'class_id', 'academic_year_id']);
            }

            if (! Schema::hasColumn('class_learners', 'semester_id')) {
                $table->foreignId('semester_id')
                    ->nullable()
                    ->constrained()
                    ->cascadeOnDelete()
                    ->after('academic_year_id');
            }

            if ($indexes->contains('name', 'class_learners_learner_id_index')) {
                $table->dropIndex(['learner_id']);
            }
        });
    }

    protected function rebuildSqliteTable(): void
    {
        Schema::create('class_learners_rebuilt', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->index('learner_id', 'class_learners_learner_id_index');
            $table->unique(['academic_year_id', 'learner_id'], 'class_learners_academic_year_id_learner_id_unique');
            $table->timestamps();
        });

        DB::statement(
            'INSERT INTO class_learners_rebuilt (id, learner_id, class_id, academic_year_id, created_at, updated_at) '.
            'SELECT id, learner_id, class_id, academic_year_id, created_at, updated_at FROM class_learners'
        );

        Schema::drop('class_learners');
        Schema::rename('class_learners_rebuilt', 'class_learners');
    }

    protected function restoreSqliteTable(): void
    {
        Schema::create('class_learners_rebuilt', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unique(['learner_id', 'class_id', 'academic_year_id']);
            $table->timestamps();
        });

        DB::statement(
            'INSERT INTO class_learners_rebuilt (id, learner_id, class_id, academic_year_id, semester_id, created_at, updated_at) '.
            'SELECT id, learner_id, class_id, academic_year_id, NULL, created_at, updated_at FROM class_learners'
        );

        Schema::drop('class_learners');
        Schema::rename('class_learners_rebuilt', 'class_learners');
    }
};
