<?php

return [
    'junior' => [
        'code' => 'JUNIOR_1_8',
        'name' => 'Classes 1–8 assessment',
        'rounds' => [
            'ut1' => ['name' => 'Unit Test I', 'weight' => '10.00'],
            'half_yearly' => ['name' => 'Half Yearly', 'weight' => '30.00'],
            'ut2' => ['name' => 'Unit Test II', 'weight' => '10.00'],
            'session_ending' => ['name' => 'Session Ending', 'weight' => '50.00'],
        ],
        'unit_test_maximum' => '40.00',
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
