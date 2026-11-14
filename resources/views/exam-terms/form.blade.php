<x-app-layout :title="$record->exists ? 'Edit Exam Term' : 'Add Exam Term'">
<a href="{{ route('exam-terms.index') }}" class="text-sm font-semibold text-[#8b2f24]">← Exam Terms</a><h1 class="mt-4 mb-6 font-bold">{{ $record->exists ? 'Edit Exam Term' : 'Add Exam Term' }}</h1><x-admin-feedback />
<form method="POST" action="{{ $record->exists ? route('exam-terms.update', $record) : route('exam-terms.store') }}" class="space-y-6">@csrf
@if($record->exists)@method('PUT')@endif
<section class="employee-profile-card term-page-form">
    @if($record->exists)<div class="term-fixed-year"><span>Academic year</span><strong>{{ $record->academicYear->name }}</strong><p>The academic year stays fixed after creation.</p></div>
    @else<div class="student-field"><label for="academic_year_id">Academic year <span aria-hidden="true">*</span></label><select name="academic_year_id" id="academic_year_id" required><option value="">Choose an academic year</option>@foreach($years as $year)<option value="{{ $year->id }}" @selected((string)old('academic_year_id', $defaultYear?->id) === (string)$year->id)>{{ $year->name }}</option>@endforeach</select></div>@if($years->isEmpty())<p class="term-notice">Ask your school administrator to set up a draft or active academic year before creating a term.</p>@endif
    @endif
    <x-form-field name="name" label="Exam Term name" :value="$record->name" maxlength="100" required />
    <p class="student-field-help">For example, Term 1, Half Yearly or Annual. Create a term once and reuse it for every class in that academic year.</p>
</section>
<div class="flex flex-wrap gap-3"><button class="button-primary rounded-lg bg-[#8b2f24] px-5 py-3 text-white" @disabled(!$record->exists && $years->isEmpty())>{{ $record->exists ? 'Save Exam Term' : 'Create Exam Term' }}</button><a href="{{ route('exam-terms.index') }}" class="rounded-lg border border-slate-300 bg-white px-5 py-3">Cancel</a></div></form></x-app-layout>
