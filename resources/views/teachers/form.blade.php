<x-app-layout :title="$profile->exists ? 'Edit Teacher Profile' : 'Add Teacher Profile'">
<a href="{{ $profile->exists ? route('teachers.show',['teacher_profile'=>$profile->id,...$workspace]) : route('teachers.index',$workspace['directory'] ?? []) }}" class="text-sm font-semibold text-[#8b2f24]">← Teachers</a><h1 class="mt-4 mb-6 text-3xl font-bold">{{ $profile->exists ? 'Edit Teacher Profile' : 'Add Teacher Profile' }}</h1><x-admin-feedback />
<section class="mb-6 max-w-4xl rounded-xl border border-slate-200 bg-white p-6"><h2 class="text-lg font-semibold">{{ $employee->fullName() }}</h2><p class="mt-2 text-sm text-slate-500">{{ $employee->employee_number }} · {{ $employee->employee_type->label() }}</p><div class="mt-3 text-sm"><p><strong>Phone:</strong> {{ $employee->phone ?: 'Not provided' }}</p><p><strong>Email:</strong> {{ $employee->email ?: 'Not provided' }}</p>@if(!$employee->phone)<p class="mt-2 text-red-700" role="alert">Contact phone is required. Add it to the employee record before creating this teacher profile.</p>@endif</div><a href="{{ route('employees.edit', $employee) }}" class="mt-3 inline-block text-sm font-semibold text-[#8b2f24] underline">Update employee contact details</a>
@if(!$profile->exists)
<a href="{{ route('teachers.create',$workspace) }}" class="mt-3 inline-block text-sm font-semibold text-[#8b2f24] underline">Choose another employee</a>
@endif
</section>
<form method="POST" enctype="multipart/form-data" action="{{ $profile->exists ? route('teachers.update',$profile) : route('teachers.store') }}" class="max-w-4xl space-y-5 rounded-xl border border-slate-200 bg-white p-6">
@csrf
<x-context-fields :values="$workspace" />
@if($profile->exists)
@method('PUT')
@else
<input type="hidden" name="employee_id" value="{{ $employee->id }}">
@endif
<section data-teacher-photo class="teacher-photo-upload">
    <div class="teacher-photo-preview">
        <x-teacher-avatar :profile="$profile" :employee="$employee" :large="true" data-photo-current />
        <img data-photo-preview hidden alt="Selected photo of {{ $employee->fullName() }}" width="96" height="96" class="teacher-photo-selected">
    </div>
    <div class="min-w-0 flex-1">
        <label for="photo" class="mb-2 block text-sm font-semibold">Teacher photo <span class="font-normal text-slate-500">(optional)</span></label>
        <input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="photo-help" @if($errors->has('photo')) aria-invalid="true" @endif class="w-full min-w-0 rounded-lg border border-slate-300 bg-white p-3 text-sm">
        <p id="photo-help" class="mt-2 text-xs leading-5 text-slate-500">JPEG, PNG or WebP, up to 2 MB and 2000 × 2000 pixels. Leave empty to keep the current photo. This photo is shared with the employee record.</p>
        @error('photo')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    </div>
</section>
<div><label for="qualification" class="mb-2 block text-sm font-semibold">Qualifications <span class="text-[#8b2f24]" aria-hidden="true">*</span></label><textarea id="qualification" name="qualification" required maxlength="1000" rows="4" aria-describedby="qualification-feedback" @if($errors->has('qualification')) aria-invalid="true" @endif class="w-full rounded-lg border border-slate-300 p-3">{{ old('qualification',$profile->qualification) }}</textarea><div id="qualification-feedback">@error('qualification')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror</div></div>
<x-employee-field name="specialization" label="Specialization" :value="$profile->specialization" required />
<div><label for="experience" class="mb-2 block text-sm font-semibold">Experience (years) <span class="text-[#8b2f24]" aria-hidden="true">*</span></label><input id="experience" name="experience" type="number" inputmode="decimal" step="0.01" min="0" max="99.99" value="{{ old('experience',$profile->experience) }}" required aria-describedby="experience-feedback" @if($errors->has('experience')) aria-invalid="true" @endif class="w-full rounded-lg border border-slate-300 p-3"><div id="experience-feedback">@error('experience')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror</div></div>
<div class="flex flex-wrap gap-3"><button class="rounded-lg bg-[#8b2f24] px-6 py-3 font-semibold text-white">{{ $profile->exists ? 'Save teacher profile' : 'Create teacher profile' }}</button><a href="{{ $profile->exists ? route('teachers.show',['teacher_profile'=>$profile->id,...$workspace]) : route('teachers.index',$workspace['directory'] ?? []) }}" class="rounded-lg border border-slate-300 px-6 py-3 font-semibold">Cancel</a></div>
</form></x-app-layout>
