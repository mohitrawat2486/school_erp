<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPlan;
use App\Models\AssessmentPlanExam;
use App\Models\Exam;
use App\Models\ExamTerm;
use App\Services\AssessmentPlanGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssessmentPlanSetupController extends Controller
{
    public function create(AssessmentPlan $assessment_plan, AssessmentPlanGenerationService $service): View|RedirectResponse
    {
        Gate::authorize('generate', $assessment_plan);
        if ($assessment_plan->status === 'GENERATED') {
            return redirect()->route('assessment-plans.show', $assessment_plan);
        }
        $assessment_plan->load(['rounds', 'subjects', 'academicYear', 'schoolClass']);

        return view('assessment-plans.setup', ['plan' => $assessment_plan, 'issues' => $service->issues($assessment_plan),
            'terms' => ExamTerm::where('academic_year_id', $assessment_plan->academic_year_id)->where('status', 'ACTIVE')->orderBy('name')->get(),
            'exams' => Exam::with('examTerm')->where('academic_year_id', $assessment_plan->academic_year_id)->where('class_id', $assessment_plan->class_id)->where('status', 'DRAFT')
                ->whereNotIn('id', AssessmentPlanExam::select('exam_id'))->whereDoesntHave('studentMarks')->whereDoesntHave('resultBatches')->orderBy('name')->get()]);
    }

    public function preview(Request $request, AssessmentPlan $assessment_plan, AssessmentPlanGenerationService $service): View|RedirectResponse
    {
        Gate::authorize('generate', $assessment_plan);
        try {
            $preview = $service->preview($request->user(), $assessment_plan, $request->all());
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->route('assessment-plans.setup', $assessment_plan)->withErrors($exception->errors())->withInput($request->only(['mappings', 'passing_marks']));
        }
        $request->flashOnly(['mappings', 'passing_marks']);

        return view('assessment-plans.setup-preview', ['plan' => $assessment_plan, 'preview' => $preview]);
    }

    public function store(Request $request, AssessmentPlan $assessment_plan, AssessmentPlanGenerationService $service): RedirectResponse
    {
        Gate::authorize('generate', $assessment_plan);
        try {
            $data = $request->validate(['token' => ['required', 'string', 'max:100000'], 'confirm' => ['accepted']]);
            $plan = $service->generate($request->user(), $assessment_plan, $data['token']);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            $route = $assessment_plan->fresh()->status === 'GENERATED' ? 'assessment-plans.show' : 'assessment-plans.setup';

            return redirect()->route($route, $assessment_plan)->withErrors($exception->errors())
                ->withInput(['mappings' => $request->old('mappings', []), 'passing_marks' => $request->old('passing_marks', [])]);
        }

        return redirect()->route('assessment-plans.show', $plan)->with('status', 'Exam setup is ready. The four linked exams are drafts; open each exam when you are ready for marks entry.');
    }
}
