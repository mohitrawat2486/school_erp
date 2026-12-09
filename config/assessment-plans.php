<?php

return [
    'junior' => [
        'code' => 'JUNIOR_1_8',
        'name' => 'Classes 1–8 assessment',
        'rounds' => [
            'ut1' => ['name' => 'Unit Test I', 'weight' => '50.00'],
            'half_yearly' => ['name' => 'Half Yearly', 'weight' => '100.00'],
            'ut2' => ['name' => 'Unit Test II', 'weight' => '50.00', 'notebook_weight' => '5.00', 'oral_weight' => '10.00', 'written_weight' => '35.00'],
            'session_ending' => ['name' => 'Final Exam', 'weight' => '100.00'],
        ],
        'unit_test_maximum' => '50.00',
        'maximum_total_marks' => '300.00',
    ],
    'subject_fields' => [
        'ut1_max_marks' => 'Unit Test I',
        'half_yearly_max_marks' => 'Half Yearly theory',
        'ut2_max_marks' => 'Unit Test II',
        'session_theory_max_marks' => 'Session Ending theory',
        'session_practical_max_marks' => 'Project / practical',
        'final_theory_max_marks' => 'Final theory maximum',
        'passing_marks' => 'Overall pass mark',
    ],
    'maximum_total_theory_marks' => '300.00',
];
