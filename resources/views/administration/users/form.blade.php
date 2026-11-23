<x-app-layout :title="$account->exists ? 'User Account' : 'Add User'">
@php($canManage = auth()->user()->can('rbac.manage'))
<main class="mx-auto max-w-6xl pb-12">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm">
        <a href="{{ route('admin.users.index') }}" class="font-semibold text-slate-600 transition hover:text-[#8b2f24]">Administration <span aria-hidden="true">/</span> Users</a>
        <span class="mx-2 text-slate-400" aria-hidden="true">/</span>
        <span class="text-slate-500">{{ $account->exists ? 'Account details' : 'New account' }}</span>
    </nav>

    <header class="mb-8 flex flex-col gap-5 border-b border-slate-200 pb-7 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#8b2f24]">User administration</p>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">{{ $account->exists ? 'Manage account' : 'Create a user account' }}</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-slate-600">{{ $account->exists ? 'Update account details, access and sign-in credentials.' : 'Set up a staff account and choose the access it needs.' }}</p>
        </div>
        @if($account->exists)
            <span class="inline-flex w-fit items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-semibold {{ $account->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                <span class="h-2 w-2 rounded-full {{ $account->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $account->is_active ? 'Active account' : 'Disabled account' }}
            </span>
        @endif
    </header>

    <x-admin-feedback />

    <form method="POST" action="{{ $account->exists ? route('admin.users.update',$account) : route('admin.users.store') }}" class="user-account-form space-y-6">
        @csrf
        @if($account->exists)
            @method('PUT')
        @endif

        <fieldset @disabled(!$canManage) class="m-0 min-w-0 space-y-6 border-0 p-0">
            <section aria-labelledby="account-details-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">01 <span class="mx-1 text-slate-300">/</span> Profile</p>
                    <h2 id="account-details-heading" class="mt-1 text-xl font-bold tracking-tight text-slate-900">Account details</h2>
                    <p class="mt-1 text-sm text-slate-600">Use the person’s name and work email address.</p>
                </div>
                <div class="grid gap-5 px-6 pb-7 pt-2 sm:grid-cols-2 sm:px-8">
                    <x-school-field name="name" label="Full name" :value="$account->name" required />
                    <x-school-field name="email" label="Email address" type="email" :value="$account->email" required />
                    <div class="sm:col-span-2">
                        <label for="is_active" class="mb-2 block text-sm font-semibold text-slate-800">Account status</label>
                        @if($account->id === auth()->id())
                            <input type="hidden" name="is_active" value="1">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"><span class="font-semibold">Active</span><span class="ml-2 text-emerald-800">You can’t disable your own account.</span></div>
                        @else
                            <select id="is_active" name="is_active" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10">
                                <option value="1" @selected(old('is_active',$account->is_active))>Active — can sign in</option>
                                <option value="0" @selected(!old('is_active',$account->is_active))>Disabled — sign-in blocked</option>
                            </select>
                            @error('is_active')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                        @endif
                    </div>
                </div>
            </section>

            @if($canManage)
                <section aria-labelledby="password-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="px-6 py-5 sm:px-8">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">02 <span class="mx-1 text-slate-300">/</span> Sign-in</p>
                        <h2 id="password-heading" class="mt-1 text-xl font-bold tracking-tight text-slate-900">{{ $account->exists ? 'Password' : 'Set an initial password' }}</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">At least 12 characters. {{ $account->exists ? 'Leave both fields empty to keep the current password.' : 'Give the initial password to the account holder securely.' }}</p>
                    </div>
                    <div class="grid gap-5 px-6 pb-7 pt-2 sm:grid-cols-2 sm:px-8">
                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-slate-800">{{ $account->exists ? 'New password' : 'Password' }}{{ !$account->exists ? ' *' : '' }}</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="255" @required(!$account->exists) aria-describedby="password-help" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10">
                            @error('password')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-800">Confirm password{{ !$account->exists ? ' *' : '' }}</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(!$account->exists) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm shadow-sm outline-none transition placeholder:text-slate-400 focus:border-[#8b2f24] focus:ring-4 focus:ring-[#8b2f24]/10">
                        </div>
                        <p id="password-help" class="-mt-2 text-xs text-slate-500 sm:col-span-2">Use a unique password that’s at least 12 characters long.</p>
                    </div>
                </section>
            @endif

            <section aria-labelledby="roles-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="px-6 py-5 sm:px-8">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">03 <span class="mx-1 text-slate-300">/</span> Access</p>
                    <h2 id="roles-heading" class="mt-1 text-xl font-bold tracking-tight text-slate-900">Assign roles</h2>
                    <p id="roles-help" class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Selected roles combine to determine what this account can see and do. Choose only the access required for this person’s work.</p>
                </div>
                <div class="grid gap-3 p-6 sm:grid-cols-2 sm:p-8" aria-describedby="roles-help">
                    @forelse($roles as $role)
                        <label class="group flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-[#8b2f24]/40 hover:bg-rose-50/30 has-[:checked]:border-[#8b2f24] has-[:checked]:bg-rose-50/60 has-[:checked]:ring-1 has-[:checked]:ring-[#8b2f24]/20">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id,(array)old('roles',$selectedRoles))) class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-[#8b2f24] focus:ring-[#8b2f24]">
                            <span class="min-w-0"><span class="block text-sm font-semibold text-slate-900">{{ $role->name }}</span><span class="mt-1 block text-xs leading-5 text-slate-500">{{ $role->permissions_count ?? $role->permissions()->count() }} permissions</span></span>
                        </label>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-600 sm:col-span-2">No roles are available yet. Create a role before assigning account access.</p>
                    @endforelse
                </div>
                @error('roles')<p class="px-6 pb-6 text-sm font-medium text-red-700 sm:px-8">{{ $message }}</p>@enderror
            </section>
        </fieldset>

        <div class="sticky bottom-0 z-10 -mx-4 border-t border-slate-200 bg-white/95 px-4 py-4 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:px-0 sm:py-0 sm:backdrop-blur-none">
            @if($canManage)
                <div class="mt-4 flex flex-col items-end gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</a>
                    <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#8b2f24] px-6 text-sm font-bold text-white shadow-sm transition hover:bg-[#74271e] focus:outline-none focus:ring-4 focus:ring-[#8b2f24]/20">{{ $account->exists ? 'Save account changes' : 'Create user account' }}</button>
                </div>
            @else
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Your account has read-only access to administration.</p>
            @endif
        </div>
    </form>

    @if($account->exists && $canManage)
        <div class="mt-8 border-t border-slate-200 pt-6">
            <a href="{{ route('admin.users.employee',$account) }}" class="text-sm font-semibold text-[#8b2f24] underline decoration-[#8b2f24]/40 underline-offset-4 transition hover:decoration-[#8b2f24]">Link employee account</a>
        </div>
    @endif
</main>
</x-app-layout>
