<?php

namespace App\Policies;

use App\Models\AssessmentPlan;
use App\Models\User;
use App\Support\ExamSetup;

class AssessmentPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('exam.view');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can('exam.create');
    }

    public function view(User $user, AssessmentPlan $plan): bool
    {
        return (int) $user->school_id === (int) $plan->school_id && $this->viewAny($user);
    }

    public function update(User $user, AssessmentPlan $plan): bool
    {
        return $this->view($user, $plan) && $user->can('exam.update') && $plan->status === 'DRAFT'
            && ExamSetup::writable($plan->academicYear) && $plan->schoolClass->status->value === 'ACTIVE';
    }

    public function generate(User $user, AssessmentPlan $plan): bool
    {
        return $this->view($user, $plan) && $user->can('exam.create') && $user->can('exam.update')
            && in_array($plan->preset, ['JUNIOR_1_8', 'SENIOR_9_12'], true) && ExamSetup::writable($plan->academicYear)
            && $plan->schoolClass->status->value === 'ACTIVE';
    }
}
