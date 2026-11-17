<x-app-layout title="Generate Results">
<a href="{{ route('results.index') }}" class="text-sm font-semibold text-[#8b2f24]">← Result Approval</a>
<h1 class="mt-4 mb-6 font-bold">Generate result batch</h1>
<section class="max-w-3xl rounded-xl border border-slate-200 bg-white">@include('results.generation-form')</section>
</x-app-layout>
