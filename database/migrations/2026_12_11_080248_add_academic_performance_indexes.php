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
        Schema::table('grades', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'semester_id', 'learner_id'], 'grades_year_sem_learner_idx');
            $table->index(['academic_year_id', 'semester_id', 'subject_id'], 'grades_year_sem_subject_idx');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'semester_id', 'learner_id'], 'attendances_year_sem_learner_idx');
        });

        Schema::table('learner_extracurriculars', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'semester_id', 'learner_id'], 'learner_extra_year_sem_learner_idx');
        });

        Schema::table('homeroom_notes', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'semester_id', 'learner_id'], 'homeroom_notes_year_sem_learner_idx');
        });

        Schema::table('class_learners', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'class_id', 'learner_id'], 'class_learners_year_class_learner_idx');
        });

        Schema::table('homeroom_teachers', function (Blueprint $table): void {
            $table->index(['academic_year_id', 'class_id', 'user_id'], 'homeroom_teachers_year_class_user_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table): void {
            $table->dropIndex('grades_year_sem_learner_idx');
            $table->dropIndex('grades_year_sem_subject_idx');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropIndex('attendances_year_sem_learner_idx');
        });

        Schema::table('learner_extracurriculars', function (Blueprint $table): void {
            $table->dropIndex('learner_extra_year_sem_learner_idx');
        });

        Schema::table('homeroom_notes', function (Blueprint $table): void {
            $table->dropIndex('homeroom_notes_year_sem_learner_idx');
        });

        Schema::table('class_learners', function (Blueprint $table): void {
            $table->dropIndex('class_learners_year_class_learner_idx');
        });

        Schema::table('homeroom_teachers', function (Blueprint $table): void {
            $table->dropIndex('homeroom_teachers_year_class_user_idx');
        });
    }
};
