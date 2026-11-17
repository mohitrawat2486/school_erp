<form method="POST" action="{{ route('results.store') }}" data-result-generation-form>
    @csrf
    <input type="hidden" name="generation_form" value="1">
    <div class="student-modal-content space-y-5">
        <x-admin-feedback :show-errors="!($inModal ?? false) || (bool) old('generation_form') || (bool) old('exam_id')" :show-status="false" />
        <label class="block"><span class="mb-2 block text-sm font-semibold">Exam · Academic year · Class</span>
            <select name="exam_id" required class="w-full rounded-lg border border-slate-300 bg-white p-3">
                <option value="">Choose exam</option>
                @foreach($generationExams as $option)
                    <option value="{{ $option->id }}" @selected((string) old('exam_id', $exam->id ?? '') === (string) $option->id)>{{ $option->name }} · {{ $option->academicYear->name }} · {{ $option->schoolClass->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block"><span class="mb-2 block text-sm font-semibold">Grading scheme</span>
            <select name="grading_scheme_id" required class="w-full rounded-lg border border-slate-300 bg-white p-3">
                <option value="">Choose grading scheme</option>
                @foreach($generationSchemes as $option)
                    <option value="{{ $option->id }}" @selected((string) old('grading_scheme_id', $scheme->id ?? ($generationSchemes->count() === 1 ? $generationSchemes->first()->id : '')) === (string) $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        @if($generationExams->isEmpty())<p role="status" class="text-sm text-amber-800">No eligible exams. An exam must be in Marks Entry with no current result batch. Return an existing batch for correction before regenerating.</p>@endif
        @if($generationSchemes->isEmpty())<p role="status" class="text-sm text-amber-800">Activate a grading scheme before generating results.</p>@endif
        <div class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600"><p>Generation requires locked marks for every active student and subject. Class-wide ranks use the full roster.</p><p class="mt-2">This saves a versioned calculation for review and freezes marks. Approval and publication remain separate. Return the batch for correction before changing locked marks. Generation is recorded in the audit log.</p></div>
    </div>
    <div class="student-modal-footer">
        @if($inModal ?? false)<button type="button" class="class-help-trigger" data-result-generation-close>Cancel</button>@else<a href="{{ route('results.index') }}" class="class-help-trigger">Cancel</a>@endif
        <button type="submit" class="button-primary" @disabled($generationExams->isEmpty() || $generationSchemes->isEmpty())>Confirm generation</button>
    </div>
</form>
