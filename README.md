# School Management System (Laravel 11 + Filament 3 + Livewire 3)

A production-ready academic administration platform with four role-specific portals:
Admin, Teacher, Student, and Parent.

## Stack
- Laravel 11 / PHP 8.3+
- Filament 3 (multi-panel)
- Livewire 3
- Spatie Laravel Permission (roles: super-admin, admin, principal, teacher, student, parent)
- Stripe (parent fee payments)
- DomPDF (report cards)
- Pest (test scaffolding)

## Portals
| Path       | Audience | Highlights |
|------------|----------|------------|
| `/admin`   | Admins   | Full CRUD, academic-year rollover, enrollment workflow, fee structures, timetable, reports + dashboard widgets |
| `/teacher` | Teachers | Class roster, bulk attendance, spreadsheet grade entry, grading queue |
| `/student` | Students | Grades & GPA, attendance calendar, fees, assignments, timetable |
| `/parent`  | Parents  | Multi-child overview, absence alerts, grade reports, Stripe fee payment |

## Domain model
`User` (auth + roles) → `Student` / `Teacher` / `Guardian`.
`AcademicYear` → `ClassRoom` → `Section` → `Enrollment`.
`Subject` ↔ `ClassRoom` (pivot with assigned teacher).
Academic: `Attendance`, `Grade` / `GradeCategory`, `Exam` / `ExamResult`.
Finance: `FeeType` → `Fee` → `FeePayment`.
Scheduling: `Period`, `Timetable` → `TimetableSlot`.

## Service layer
`EnrollmentService`, `AttendanceService`, `GradeService`, `FeeService`,
`TimetableService`, `ReportCardService`, `PromotionService`.

## Events / Jobs
- `StudentEnrolled` → assign default fees, create portal access, notify parent
- `AttendanceMarked` → absence-streak check (3+ → parent alert)
- `GradePublished` → notify student/parent, recalculate class rankings
- `FeePaymentReceived` → receipt, status update, confirmation
- Jobs: `GenerateReportCards`, `SendFeeReminders`, `CalculateClassRanks`, `SendAbsenceAlert`

## Directory map
```
app/
  Enums/            backed enums (statuses, gender, frequency, …)
  Models/           Eloquent models + relationships
  Services/         domain services
  Events/ Jobs/ Listeners/
  Livewire/         AttendanceBulkMarker, GradeEntrySheet, TimetableBuilder,
                    FeePaymentForm, ReportCardViewer, ExamScheduleCalendar
  Filament/
    Admin/ Teacher/ Student/ Parent/   (Resources, Pages, Widgets)
  Providers/Filament/                  four PanelProviders
database/
  migrations/ factories/ seeders/
```
