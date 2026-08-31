<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\FeePayment;
use App\Models\FeeType;
use App\Models\Grade;
use App\Models\GradeCategory;
use App\Models\Guardian;
use App\Models\Period;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Keep the fake data reproducible run-to-run.
        fake()->seed(20260831);

        $this->call(RolePermissionSeeder::class);

        DB::transaction(function () {
            // --- Core admin / principal accounts ----------------------------
            $superAdmin = User::factory()->create([
                'name' => 'Super Admin',
                'email' => 'superadmin@school.test',
                'password' => Hash::make('password'),
            ]);
            $superAdmin->assignRole('super-admin');

            $admin = User::factory()->create([
                'name' => 'School Admin',
                'email' => 'admin@school.test',
                'password' => Hash::make('password'),
            ]);
            $admin->assignRole('admin');

            $principal = User::factory()->create([
                'name' => 'Principal',
                'email' => 'principal@school.test',
                'password' => Hash::make('password'),
            ]);
            $principal->assignRole('principal');

            // --- Academic year ---------------------------------------------
            $academicYear = AcademicYear::factory()->current()->create();

            // --- Periods (7 teaching + 1 break) ----------------------------
            $periods = collect();
            $schedule = [
                ['Period 1', '08:00', '08:45', false],
                ['Period 2', '08:45', '09:30', false],
                ['Period 3', '09:30', '10:15', false],
                ['Break', '10:15', '10:35', true],
                ['Period 4', '10:35', '11:20', false],
                ['Period 5', '11:20', '12:05', false],
                ['Period 6', '12:05', '12:50', false],
                ['Period 7', '12:50', '13:35', false],
            ];
            foreach ($schedule as $i => [$name, $start, $end, $isBreak]) {
                $periods->push(Period::factory()->create([
                    'name' => $name,
                    'start_time' => $start,
                    'end_time' => $end,
                    'order' => $i + 1,
                    'is_break' => $isBreak,
                ]));
            }
            $teachingPeriods = $periods->where('is_break', false)->values();
            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

            // --- Teachers ---------------------------------------------------
            $teachers = collect();
            for ($i = 0; $i < 15; $i++) {
                $tUser = User::factory()->create();
                $tUser->assignRole('teacher');
                $teachers->push(Teacher::factory()->create(['user_id' => $tUser->id]));
            }

            // --- Fee types --------------------------------------------------
            $feeTypes = FeeType::factory()->count(5)->create();

            // --- Classrooms (grades) + sections + subjects ------------------
            $sections = collect();
            $rollCounter = 0;

            for ($grade = 1; $grade <= 6; $grade++) {
                $classRoom = ClassRoom::factory()->level($grade)->create();

                // 5-7 subjects per grade.
                $subjectNames = collect([
                    'Mathematics', 'English', 'Science', 'History',
                    'Geography', 'Computer Science', 'Art',
                ])->take(fake()->numberBetween(5, 7));

                $subjects = $subjectNames->map(function ($name, $idx) use ($classRoom) {
                    return Subject::factory()->create([
                        'class_room_id' => $classRoom->id,
                        'name' => $name,
                        'code' => strtoupper(substr($name, 0, 3)).'-'.$classRoom->level.$idx,
                        'type' => in_array($name, ['Art', 'Computer Science']) ? \App\Enums\SubjectType::Elective : \App\Enums\SubjectType::Core,
                        'max_marks' => 100,
                        'pass_marks' => 40,
                    ]);
                });

                // Grade categories (shared shape per subject).
                $categoryTemplates = [
                    ['Quiz', 10, 20],
                    ['Assignment', 20, 50],
                    ['Midterm', 30, 100],
                    ['Final', 40, 100],
                ];

                $sectionCount = fake()->numberBetween(2, 3);
                for ($s = 0; $s < $sectionCount; $s++) {
                    $section = Section::factory()->create([
                        'class_room_id' => $classRoom->id,
                        'academic_year_id' => $academicYear->id,
                        'class_teacher_id' => $teachers->random()->id,
                        'name' => chr(65 + $s), // A, B, C
                    ]);
                    $sections->push($section);

                    // Timetable + slots for this section.
                    $timetable = Timetable::factory()->create([
                        'section_id' => $section->id,
                        'academic_year_id' => $academicYear->id,
                    ]);

                    foreach ($days as $day) {
                        foreach ($teachingPeriods as $period) {
                            $subject = $subjects->random();
                            TimetableSlot::factory()->create([
                                'timetable_id' => $timetable->id,
                                'period_id' => $period->id,
                                'subject_id' => $subject->id,
                                'teacher_id' => $teachers->random()->id,
                                'day_of_week' => $day,
                                'room' => 'Room '.($classRoom->level).sprintf('%02d', $s + 1),
                            ]);
                        }
                    }

                    // ~25 students per section.
                    for ($n = 0; $n < 25; $n++) {
                        $guardianUser = User::factory()->create();
                        $guardianUser->assignRole('parent');
                        $guardian = Guardian::factory()->create(['user_id' => $guardianUser->id]);

                        $studentUser = User::factory()->create();
                        $studentUser->assignRole('student');
                        $student = Student::factory()->create([
                            'user_id' => $studentUser->id,
                            'guardian_id' => $guardian->id,
                        ]);

                        $rollCounter++;
                        Enrollment::factory()->create([
                            'student_id' => $student->id,
                            'section_id' => $section->id,
                            'academic_year_id' => $academicYear->id,
                            'roll_number' => $rollCounter,
                            'status' => EnrollmentStatus::Active,
                            'enrolled_at' => $academicYear->start_date,
                        ]);

                        // Attendance for the last 10 school days.
                        for ($d = 0; $d < 10; $d++) {
                            $date = Carbon::parse($academicYear->start_date)->addDays($d + 14);
                            if ($date->isWeekend()) {
                                continue;
                            }
                            Attendance::factory()->create([
                                'student_id' => $student->id,
                                'section_id' => $section->id,
                                'date' => $date->format('Y-m-d'),
                                'status' => fake()->randomElement([
                                    AttendanceStatus::Present, AttendanceStatus::Present,
                                    AttendanceStatus::Present, AttendanceStatus::Present,
                                    AttendanceStatus::Late, AttendanceStatus::Absent,
                                    AttendanceStatus::Excused,
                                ]),
                                'marked_by' => $section->class_teacher_id
                                    ? $teachers->firstWhere('id', $section->class_teacher_id)?->user_id ?? $admin->id
                                    : $admin->id,
                            ]);
                        }

                        // Grades: 2 subjects x 2 categories each (published).
                        foreach ($subjects->take(2) as $subject) {
                            foreach (array_slice($categoryTemplates, 0, 2) as [$catName, $weight, $maxMarks]) {
                                $category = GradeCategory::firstOrCreate(
                                    ['name' => $catName, 'weight' => $weight, 'max_marks' => $maxMarks]
                                );
                                $obtained = fake()->numberBetween((int) ($maxMarks * 0.4), $maxMarks);
                                Grade::factory()->create([
                                    'student_id' => $student->id,
                                    'subject_id' => $subject->id,
                                    'grade_category_id' => $category->id,
                                    'academic_year_id' => $academicYear->id,
                                    'marks_obtained' => $obtained,
                                    'max_marks' => $maxMarks,
                                    'is_published' => true,
                                    'recorded_by' => $admin->id,
                                ]);
                            }
                        }

                        // Fees: one per fee type, with mixed payment status.
                        $feeType = $feeTypes->random();
                        $fee = Fee::factory()->create([
                            'student_id' => $student->id,
                            'fee_type_id' => $feeType->id,
                            'academic_year_id' => $academicYear->id,
                            'amount' => $feeType->amount,
                            'amount_paid' => 0,
                        ]);

                        $roll = $n % 3;
                        if ($roll === 0) {
                            // Fully paid.
                            $fee->update([
                                'amount_paid' => $fee->amount,
                                'status' => \App\Enums\FeeStatus::Paid,
                            ]);
                            FeePayment::factory()->create([
                                'fee_id' => $fee->id,
                                'student_id' => $student->id,
                                'amount' => $fee->amount,
                                'received_by' => $admin->id,
                            ]);
                        } elseif ($roll === 1) {
                            // Partial.
                            $half = round($fee->amount / 2, 2);
                            $fee->update([
                                'amount_paid' => $half,
                                'status' => \App\Enums\FeeStatus::Partial,
                            ]);
                            FeePayment::factory()->create([
                                'fee_id' => $fee->id,
                                'student_id' => $student->id,
                                'amount' => $half,
                                'received_by' => $admin->id,
                            ]);
                        }
                        // roll === 2 stays Pending with no payment.
                    }
                }
            }

            $this->command?->info('Seeded '.$sections->count().' sections and '.$rollCounter.' students.');
        });
    }
}
