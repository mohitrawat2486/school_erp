<x-app-layout :title="$employee->fullName()">
<a href="{{ route('employees.index') }}" class="text-sm font-semibold text-[#8b2f24]">← Employees</a>
<div class="mt-4 mb-6 flex flex-wrap items-center justify-between gap-4"><div><h1 class="text-3xl font-bold">{{ $employee->fullName() }}</h1><p class="mt-2 text-slate-500">{{ $employee->employee_number }} · {{ $employee->employee_type->label() }} · {{ $employee->status->value }}</p></div>
@can('update',$employee)
<a href="{{ route('employees.edit',$employee) }}" class="rounded-lg bg-[#8b2f24] px-5 py-3 font-semibold text-white">Edit employee</a>
@endcan
</div><x-admin-feedback />
@include('employees.partials.details')
@include('employees.partials.management')
</x-app-layout>
