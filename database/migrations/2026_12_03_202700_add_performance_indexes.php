<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_years', function (Blueprint $table): void {
            $table->index(['is_archived', 'is_active'], 'academic_years_archived_active_idx');
        });

        Schema::table('semesters', function (Blueprint $table): void {
            $table->index('is_active', 'semesters_is_active_idx');
        });

        Schema::table('learners', function (Blueprint $table): void {
            $table->index('status', 'learners_status_idx');
            $table->index('nisn', 'learners_nisn_idx');
            $table->index('name', 'learners_name_idx');
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'semester_id', 'status'], 'grades_year_sem_status_idx');
            $table->index(['learner_id', 'subject_id', 'academic_year_id', 'semester_id'], 'grades_lookup_idx');
        });

        Schema::table('homeroom_notes', function (Blueprint $table): void {
            $table->index(['learner_id', 'academic_year_id', 'semester_id'], 'homeroom_notes_lookup_idx');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->index('created_at', 'audit_logs_created_at_idx');
            $table->index(['model_type', 'model_id'], 'audit_logs_model_idx');
        });

        Schema::table('import_histories', function (Blueprint $table): void {
            $table->index(['type', 'created_at'], 'import_histories_type_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('academic_years', function (Blueprint $table): void {
            $table->dropIndex('academic_years_archived_active_idx');
        });

        Schema::table('semesters', function (Blueprint $table): void {
            $table->dropIndex('semesters_is_active_idx');
        });

        Schema::table('learners', function (Blueprint $table): void {
            $table->dropIndex('learners_status_idx');
            $table->dropIndex('learners_nisn_idx');
            $table->dropIndex('learners_name_idx');
        });

        Schema::table('grades', function (Blueprint $table): void {
            $table->dropIndex('grades_year_sem_status_idx');
            $table->dropIndex('grades_lookup_idx');
        });

        Schema::table('homeroom_notes', function (Blueprint $table): void {
            $table->dropIndex('homeroom_notes_lookup_idx');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('audit_logs_created_at_idx');
            $table->dropIndex('audit_logs_model_idx');
        });

        Schema::table('import_histories', function (Blueprint $table): void {
            $table->dropIndex('import_histories_type_created_idx');
        });
    }
};
