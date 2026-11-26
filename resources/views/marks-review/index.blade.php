<x-app-layout title="Marks Verification" :full-width="true">
    <p class="eyebrow">EXAMINATIONS</p>
    <h1 class="font-bold">Marks Verification</h1>
    <p class="mt-2 mb-6 text-slate-500">Review submitted marks, verify completed entries and lock approved rows. Unlock requires a recorded reason and restarts submission.</p>
    <x-admin-feedback />

    <form method="GET" class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <label>
                <span class="mb-2 block text-sm font-semibold">Exam</span>
                <select name="exam_id" class="w-full rounded-lg border border-slate-300 p-3" onchange="this.form.submit()">
                    @forelse($exams as $exam)
                        <option value="{{ $exam->id }}" @selected($selectedExamId === $exam->id)>{{ $exam->name }} · {{ $exam->academicYear?->name }}</option>
                    @empty
                        <option value="">No exams available</option>
                    @endforelse
                </select>
            </label>
            <label>
                <span class="mb-2 block text-sm font-semibold">Class</span>
                <select name="class_id" class="w-full rounded-lg border border-slate-300 bg-slate-50 p-3" disabled>
                    @forelse($classes as $class)
                        <option value="{{ $class->id }}" selected>{{ $class->name }}</option>
                    @empty
                        <option>No class available</option>
                    @endforelse
                </select>
                <span class="mt-1 block text-xs text-slate-500">Class is set by the selected exam.</span>
            </label>
            <label>
                <span class="mb-2 block text-sm font-semibold">Subject</span>
                <select name="exam_subject_id" class="w-full rounded-lg border border-slate-300 p-3" onchange="this.form.submit()" @disabled($subjects->isEmpty())>
                    @forelse($subjects as $examSubject)
                        <option value="{{ $examSubject->id }}" @selected($selectedSubjectId === $examSubject->id)>{{ $examSubject->subject->name }}</option>
                    @empty
                        <option value="">No subjects configured</option>
                    @endforelse
                </select>
            </label>
            <label>
                <span class="mb-2 block text-sm font-semibold">Status</span>
                <select name="status" class="w-full rounded-lg border border-slate-300 p-3">
                    <option value="">All statuses</option>
                    @foreach(\App\Enums\StudentMarkStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-4 flex flex-wrap items-end gap-3">
            <label class="min-w-[16rem] flex-1">
                <span class="mb-2 block text-sm font-semibold">Search student</span>
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name or admission number" class="w-full rounded-lg border border-slate-300 p-3">
            </label>
            <button class="rounded-lg bg-[#8b2f24] px-5 py-3 font-semibold text-white">Apply filters</button>
            <a href="{{ route('marks-review.index') }}" class="rounded-lg border border-slate-300 px-4 py-3">Reset</a>
        </div>
    </form>

    @if($selectedExamId && $selectedSubjectId)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-4 py-3 text-sm">
            <p class="text-slate-700"><span class="font-semibold">Showing:</span> {{ $exams->firstWhere('id', $selectedExamId)?->name }} · {{ $classes->first()?->name }} · {{ $subjects->firstWhere('id', $selectedSubjectId)?->subject?->name }}</p>
            <p class="text-slate-500">One subject at a time</p>
        </div>
        <x-data-table :records="$marks" title="Marks review queue" icon="assignment">
            <table class="w-full text-left"><thead><tr><th>Student</th><th>Exam / Class / Section</th><th>Subject</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody>
                @forelse($marks as $mark)
                    <tr><td class="font-semibold">{{ $mark->student->fullName() }}<p class="text-xs text-slate-500">{{ $mark->student->admission_number }}</p></td><td>{{ $mark->exam->name }}<p class="text-xs text-slate-500">{{ $mark->exam->academicYear->name }} · {{ $mark->exam->schoolClass->name }} · {{ $mark->enrollment->section->name }}</p></td><td>{{ $mark->examSubject->subject->name }}</td><td>{{ $mark->is_absent ? 'Absent' : ($mark->total_marks ?? 'Incomplete') }}</td><td><x-status-badge :value="$mark->status->value" /></td><td><x-action-link :href="route('marks-review.show', ['student_mark' => $mark, 'return_to' => request()->fullUrl()])" label="Review" icon="eye" /></td></tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">No marks match these filters. Try another status or search term.</td></tr>
                @endforelse
            </tbody></table>
        </x-data-table>
    @else
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <h2 class="font-semibold text-slate-800">No subject is ready for review</h2>
            <p class="mt-2 text-sm text-slate-500">Choose an exam with configured subjects to see its marks review queue.</p>
        </div>
    @endif
</x-app-layout>
