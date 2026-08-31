<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aligns timetable_slots with the period-driven scheduling model:
 * slots reference a Period (which carries the time window) and store a
 * free-form room. Legacy period_number/room_number/time columns are kept
 * nullable for backward compatibility.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_slots', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->after('teacher_id')
                ->constrained('periods')->nullOnDelete();
            $table->string('room')->nullable()->after('room_number');
            $table->integer('period_number')->nullable()->change();
            $table->time('start_time')->nullable()->change();
            $table->time('end_time')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('timetable_slots', function (Blueprint $table) {
            $table->dropConstrainedForeignId('period_id');
            $table->dropColumn('room');
        });
    }
};
