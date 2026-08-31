<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Create the six application roles and a sensible permission set.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';

        // Resource permissions expressed as resource => [abilities].
        $resources = [
            'student' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'teacher' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'guardian' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'enrollment' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'attendance' => ['viewAny', 'view', 'mark', 'update'],
            'grade' => ['viewAny', 'view', 'create', 'update', 'publish'],
            'exam' => ['viewAny', 'view', 'create', 'update', 'delete', 'publishResults'],
            'fee' => ['viewAny', 'view', 'create', 'update', 'collect'],
            'timetable' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'reportcard' => ['viewAny', 'view', 'generate', 'export'],
            'academicyear' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'classroom' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'subject' => ['viewAny', 'view', 'create', 'update', 'delete'],
        ];

        $all = [];
        foreach ($resources as $resource => $abilities) {
            foreach ($abilities as $ability) {
                $name = "{$resource}.{$ability}";
                Permission::findOrCreate($name, $guard);
                $all[] = $name;
            }
        }

        // Roles ---------------------------------------------------------------
        $superAdmin = Role::findOrCreate('super-admin', $guard);
        $admin = Role::findOrCreate('admin', $guard);
        $principal = Role::findOrCreate('principal', $guard);
        $teacher = Role::findOrCreate('teacher', $guard);
        $student = Role::findOrCreate('student', $guard);
        $parent = Role::findOrCreate('parent', $guard);

        // super-admin gets everything (also handled via Gate::before typically).
        $superAdmin->syncPermissions($all);

        // admin: full operational control except nothing (near-super for data).
        $admin->syncPermissions($all);

        // principal: broad read + academic authority, no destructive deletes.
        $principal->syncPermissions(collect($all)->reject(
            fn ($p) => str_ends_with($p, '.delete')
        )->all());

        // teacher: classroom-facing abilities.
        $teacher->syncPermissions([
            'student.viewAny', 'student.view',
            'attendance.viewAny', 'attendance.view', 'attendance.mark', 'attendance.update',
            'grade.viewAny', 'grade.view', 'grade.create', 'grade.update', 'grade.publish',
            'exam.viewAny', 'exam.view',
            'timetable.viewAny', 'timetable.view',
            'reportcard.viewAny', 'reportcard.view', 'reportcard.generate', 'reportcard.export',
            'subject.viewAny', 'subject.view',
        ]);

        // student: self-service read access.
        $student->syncPermissions([
            'attendance.viewAny', 'attendance.view',
            'grade.viewAny', 'grade.view',
            'exam.viewAny', 'exam.view',
            'fee.viewAny', 'fee.view',
            'timetable.viewAny', 'timetable.view',
            'reportcard.viewAny', 'reportcard.view', 'reportcard.export',
        ]);

        // parent: read access to their children + fee payment.
        $parent->syncPermissions([
            'attendance.viewAny', 'attendance.view',
            'grade.viewAny', 'grade.view',
            'exam.viewAny', 'exam.view',
            'fee.viewAny', 'fee.view', 'fee.collect',
            'timetable.viewAny', 'timetable.view',
            'reportcard.viewAny', 'reportcard.view', 'reportcard.export',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
