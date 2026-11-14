@props(['action', 'name', 'code', 'active' => true, 'context' => null, 'values' => []])
<details class="relative">
    <summary class="table-action action-link action-link--icon-only cursor-pointer" title="{{ $active ? 'Deactivate' : 'Activate' }} {{ $name }}" aria-label="{{ $active ? 'Deactivate' : 'Activate' }} {{ $name }}">
        <x-icon :name="$active ? 'trash' : 'check'" /><span class="sr-only">{{ $active ? 'Deactivate' : 'Activate' }}</span>
    </summary>
    <div class="mt-2 min-w-64 max-w-sm whitespace-normal rounded-lg border border-slate-200 bg-white p-4 text-left text-sm shadow-lg" role="alert">
        <p class="font-semibold">{{ $active ? 'Deactivate' : 'Activate' }} {{ $name }} ({{ $code }})?</p>
        @if($context)
            <p class="mt-2">Exam: {{ $context }}.</p>
            <p class="mt-2">{{ $active ? 'This subject will be excluded from this exam while inactive. The school subject catalog is unchanged.' : 'This subject will be included in this exam again. Its curriculum and subject must be active.' }}</p>
        @else
            <p class="mt-2">{{ $active ? 'This changes availability across the school. New teaching assignments and exam setup cannot use this subject while it is inactive.' : 'This makes the subject available again for active class assignments and exam setup.' }}</p>
        @endif
        <p class="mt-2">Subject records, marks settings, existing results and audit logs are retained. This change is recorded in the audit log.</p>
        <p class="mt-2 text-slate-500">Close this confirmation to cancel.</p>
        <form method="POST" action="{{ $action }}" class="mt-3">
            @csrf
            <x-context-fields :values="$values" />
            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold">Confirm {{ $active ? 'deactivation' : 'activation' }}</button>
        </form>
    </div>
</details>
