<x-app-layout title="Employee record unavailable">
    <section class="employee-profile-card">
        <p class="student-form-eyebrow">Employees</p>
        <h1 class="mt-2 text-2xl font-bold">Employee record unavailable</h1>
        <p class="mt-2 mb-6 text-slate-600">This link doesn’t match an employee at your school. Search the employee list by name or employee number.</p>
        <a class="classes-add-button button-primary" href="{{ route('employees.index', [], false) }}">
            <x-icon name="chevron-left" />Back to employee list
        </a>
    </section>
</x-app-layout>
