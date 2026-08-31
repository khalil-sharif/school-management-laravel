<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Grading scale
    |--------------------------------------------------------------------------
    | Ordered from highest to lowest. The first entry whose "min" threshold is
    | met by the achieved percentage determines the letter grade and grade
    | points used for GPA calculations. Set "plus_minus" to true to enable
    | +/- letter modifiers.
    */
    'grading' => [
        'plus_minus' => true,
        'scale' => [
            ['letter' => 'A', 'min' => 90, 'points' => 4.0],
            ['letter' => 'B', 'min' => 80, 'points' => 3.0],
            ['letter' => 'C', 'min' => 70, 'points' => 2.0],
            ['letter' => 'D', 'min' => 60, 'points' => 1.0],
            ['letter' => 'F', 'min' => 0,  'points' => 0.0],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Attendance
    |--------------------------------------------------------------------------
    */
    'attendance' => [
        'absence_alert_streak' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Fees
    |--------------------------------------------------------------------------
    */
    'fees' => [
        'receipt_prefix' => 'RCP-',
        'receipt_padding' => 6,
        'reminder_days_before_due' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Timetable
    |--------------------------------------------------------------------------
    */
    'timetable' => [
        'max_consecutive_same_subject' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Promotion
    |--------------------------------------------------------------------------
    */
    'promotion' => [
        'min_overall_percentage' => 40.0,
        'core_subject_pass_percentage' => 40.0,
    ],

];
