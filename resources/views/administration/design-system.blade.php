<x-app-layout title="UI design reference" :full-width="true">
<main class="mx-auto max-w-7xl pb-12">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm">
        <a href="{{ route('admin.users.index') }}" class="font-semibold text-slate-600 hover:text-[#8b2f24]">Administration <span aria-hidden="true">/</span> Design reference</a>
    </nav>
    <header class="mb-8 border-b border-slate-200 pb-6">
        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#8b2f24]">UI design reference</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#172b38] sm:text-4xl">School ERP theme &amp; components</h1>
        <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-600">A live reference for the colors, typography, form controls, feedback, and interaction patterns used across the application. Check <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">docs/DESIGN.md</code> before changing shared UI.</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="palette-heading">
            <div class="mb-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">01 · Foundation</p><h2 id="palette-heading" class="mt-1 text-xl font-bold text-[#172b38]">Color palette</h2><p class="mt-1 text-sm text-slate-600">Semantic colors used by shared navigation, forms, and feedback.</p></div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach([
                    ['Primary maroon','#8b2f24','Actions and active states'],['Deep maroon','#692018','Hover and emphasis'],['Heading','#172b38','Page headings'],['Body text','#334155','Labels and content'],['Secondary text','#64748b','Help and metadata'],['App background','#f1f5f9','Workspace'],['Surface','#ffffff','Cards and controls'],['Border','#e2e8f0','Outlines and dividers'],['Subtle surface','#f8fafc','Quiet panels'],['Accent tint','#fcf4f1','Selected states'],['Error','#b91c1c','Invalid input'],['Error surface','#fef2f2','Error message'],['Success','#166534','Saved state'],['Success surface','#f0fdf4','Success message'],['Warning','#92400e','Caution'],['Warning surface','#fffbeb','Warning message']
                ] as [$name,$hex,$use])
                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <div class="h-12 border-b border-slate-200" style="background-color: {{ $hex }}"></div>
                        <div class="p-3"><p class="text-sm font-semibold text-slate-800">{{ $name }}</p><p class="mt-0.5 font-mono text-xs text-slate-500">{{ $hex }}</p><p class="mt-1 text-xs leading-5 text-slate-500">{{ $use }}</p></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600"><span class="font-semibold text-slate-800">Typography:</span> Instrument Sans · Page heading 30–36px · Card heading 18–20px · Body 14px · Helper text 12px</div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="controls-heading">
            <div class="mb-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">02 · Inputs</p><h2 id="controls-heading" class="mt-1 text-xl font-bold text-[#172b38]">Form controls</h2><p class="mt-1 text-sm text-slate-600">44px minimum control height, clear labels, slate borders, maroon focus.</p></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="demo-name" class="mb-2 block text-sm font-semibold text-slate-800">Full name <span class="text-[#8b2f24]">*</span></label><input id="demo-name" type="text" value="Aarav Sharma" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 shadow-sm outline-none focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10"></div>
                <div><label for="demo-email" class="mb-2 block text-sm font-semibold text-slate-800">Email address</label><input id="demo-email" type="email" placeholder="name@school.edu" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 shadow-sm outline-none placeholder:text-slate-400 focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10"></div>
                <div><label for="demo-select" class="mb-2 block text-sm font-semibold text-slate-800">Account status</label><select id="demo-select" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 shadow-sm outline-none focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10"><option>Active — can sign in</option><option>Disabled — sign-in blocked</option></select></div>
                <div><label for="demo-disabled" class="mb-2 block text-sm font-semibold text-slate-800">Disabled field</label><input id="demo-disabled" value="Read only" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-3 text-sm text-slate-500"></div>
                <div class="sm:col-span-2"><label for="demo-notes" class="mb-2 block text-sm font-semibold text-slate-800">Notes</label><textarea id="demo-notes" rows="3" placeholder="Optional supporting information" class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm text-slate-800 shadow-sm outline-none placeholder:text-slate-400 focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10"></textarea><p class="mt-2 text-xs leading-5 text-slate-500">Helper text sits directly below its control.</p></div>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#ba7868] bg-[#fdf5f2] p-4 sm:col-span-2"><input type="checkbox" checked class="mt-0.5 h-4 w-4 accent-[#8b2f24]"><span><span class="block text-sm font-semibold text-slate-900">Selected option</span><span class="mt-1 block text-xs text-slate-600">Selected cards use a pale maroon tint and border.</span></span></label>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="feedback-heading">
            <div class="mb-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">03 · Feedback</p><h2 id="feedback-heading" class="mt-1 text-xl font-bold text-[#172b38]">Validation and status messages</h2><p class="mt-1 text-sm text-slate-600">Use text and semantics as well as color to communicate state.</p></div>
            <div class="space-y-4">
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"><p class="font-semibold">Please review your changes.</p><ul class="mt-2 list-inside list-disc"><li>Enter a valid email address.</li><li>This field is required.</li></ul></div>
                <div><label for="demo-invalid" class="mb-2 block text-sm font-semibold text-slate-800">Email address</label><input id="demo-invalid" type="email" value="not-an-email" aria-invalid="true" aria-describedby="demo-invalid-error" class="w-full rounded-lg border border-red-400 bg-white px-3 py-3 text-sm text-slate-800 outline-none focus:ring-4 focus:ring-red-100"><p id="demo-invalid-error" class="mt-2 text-sm leading-5 text-red-700">Enter a valid email address.</p></div>
                <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"><span class="font-semibold">Saved successfully.</span> The account details are up to date.</div>
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><span class="font-semibold">Review required.</span> Existing records will be retained for history.</div>
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900"><span class="font-semibold">Information.</span> This is a neutral instructional message.</div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="actions-heading">
            <div class="mb-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">04 · Actions</p><h2 id="actions-heading" class="mt-1 text-xl font-bold text-[#172b38]">Buttons and status badges</h2><p class="mt-1 text-sm text-slate-600">Primary actions stand out; secondary actions remain clear but quiet.</p></div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#8b2f24] px-5 text-sm font-semibold text-white shadow-sm hover:bg-[#74271e] focus:outline-none focus:ring-4 focus:ring-[#8b2f24]/20">Save changes</button>
                <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-200">Cancel</button>
                <button type="button" disabled class="inline-flex min-h-11 items-center justify-center rounded-lg bg-slate-200 px-5 text-sm font-semibold text-slate-500">Unavailable</button>
            </div>
            <div class="mt-6 flex flex-wrap gap-2">
                <span class="rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-800">Active</span>
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">Inactive</span>
                <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-900">Pending</span>
                <span class="rounded-full bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-800">Error</span>
            </div>
            <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Keyboard focus</p><button type="button" class="mt-3 rounded-lg border border-[#8b2f24] bg-white px-4 py-2 text-sm font-semibold text-[#8b2f24] outline outline-2 outline-offset-2 outline-[#b4533d]">Focused control</button></div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2" aria-labelledby="layout-heading">
            <div class="mb-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">05 · Surfaces</p><h2 id="layout-heading" class="mt-1 text-xl font-bold text-[#172b38]">Cards and data tables</h2><p class="mt-1 text-sm text-slate-600">White surfaces, quiet borders, and a clear hierarchy for records.</p></div>
            <div class="grid gap-5 lg:grid-cols-2">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Student profile</p><h3 class="mt-2 text-lg font-bold text-[#172b38]">Aarav Sharma</h3><p class="mt-1 text-sm text-slate-600">Admission number · ADM-1024</p><div class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-700"><span class="font-semibold">Class 5</span><span class="mx-2 text-slate-300">/</span>Section A</div></article>
                <div class="overflow-hidden rounded-xl border border-slate-200"><div class="border-b border-slate-200 bg-slate-50 px-4 py-3"><h3 class="text-sm font-semibold text-slate-800">Recent accounts</h3></div><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3 font-semibold">Name</th><th class="px-4 py-3 font-semibold">Role</th><th class="px-4 py-3 font-semibold">Status</th></tr></thead><tbody class="divide-y divide-slate-100"><tr><td class="px-4 py-3 font-semibold text-slate-800">Aarav Sharma</td><td class="px-4 py-3 text-slate-600">Teacher</td><td class="px-4 py-3"><span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Active</span></td></tr><tr><td class="px-4 py-3 font-semibold text-slate-800">Anita Rawat</td><td class="px-4 py-3 text-slate-600">Administrator</td><td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Disabled</span></td></tr></tbody></table></div></div>
            </div>
        </section>
    </div>

    <footer class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-600">
        <span class="font-semibold text-slate-800">Responsive check:</span> this page stacks to one column on phones and uses two columns on wide screens. Verify controls, errors, focus, selected states, and action spacing at narrow and desktop widths when changing shared UI.
    </footer>
</main>
</x-app-layout>
