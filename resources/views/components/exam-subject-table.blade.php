@props(['subjects'])
<x-data-table :records="$subjects" title="Exam subject configuration" icon="book"><table class="w-full text-left"><thead><tr><th>Subject</th><th>Exam / Context</th><th>Theory max</th><th>Practical max</th><th>Total max</th><th>Passing</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse($subjects as $item)<tr><td class="font-semibold">{{ $item->subject->name }}<p class="mt-1 text-xs font-normal text-slate-500">{{ $item->subject->code }}</p></td><td>{{ $item->exam->name }}<p class="mt-1 text-xs text-slate-500">{{ $item->exam->academicYear->name }} · {{ $item->exam->schoolClass->name }}</p></td><td>{{ $item->theory_max_marks ?? '—' }}</td><td>{{ $item->practical_max_marks ?? '—' }}</td><td>{{ $item->maximumMarks() }}</td><td>{{ $item->passing_marks }}</td><td><x-status-badge :value="$item->status->value" /></td><td><div class="table-actions flex flex-wrap items-start gap-2"><x-action-link :href="route('exam-subjects.show',$item)" label="View" icon="eye" :icon-only="true" :aria-label="'View '.$item->subject->name" />
@can('update', $item->subject)
<x-action-link :href="route('subjects.edit', $item->subject)" label="Edit subject" icon="pencil" :icon-only="true" :aria-label="'Edit subject '.$item->subject->name" />
@endcan
@can('update', $item)
<x-action-link :href="route('exam-subjects.edit', $item)" label="Edit marks" icon="pencil" :icon-only="true" :aria-label="'Edit marks for '.$item->subject->name" />
<x-subject-status-action :action="route($item->status->value === 'ACTIVE' ? 'exam-subjects.deactivate' : 'exam-subjects.activate', $item)" :name="$item->subject->name" :code="$item->subject->code" :active="$item->status->value === 'ACTIVE'" :context="$item->exam->name.' · '.$item->exam->academicYear->name.' · '.$item->exam->schoolClass->name" />
@endcan
</div></td></tr>@empty<tr><td colspan="8">No exam subjects match this selection.</td></tr>@endforelse</tbody></table></x-data-table>
