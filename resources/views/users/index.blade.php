@extends('layouts.pos', ['title' => 'Manajemen User'])

@section('content')
<div x-data="userManager()" class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Manajemen User</h1>
            <p class="mt-0.5 text-sm text-slate-500">Kelola akun admin, kasir, dan dapur.</p>
        </div>
        <button @click="openCreate()"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-500/20 hover:bg-blue-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah User
        </button>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Total User</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $users->count() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Admin</p>
            <p class="mt-1 text-2xl font-extrabold text-violet-600">{{ $users->where('role', 'admin')->count() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Kasir</p>
            <p class="mt-1 text-2xl font-extrabold text-blue-600">{{ $users->where('role', 'kasir')->count() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Dapur</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-600">{{ $users->where('role', 'dapur')->count() }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aktivitas</th>
                        <th class="px-4 py-3">Dibuat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        @php
                            $roleClass = match($u->role) {
                                'admin' => 'bg-violet-50 text-violet-700 ring-violet-200',
                                'kasir' => 'bg-blue-50 text-blue-700 ring-blue-200',
                                'dapur' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                default => 'bg-slate-100 text-slate-700 ring-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">
                                        {{ strtoupper(substr($u->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900">{{ $u->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $u->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $roleClass }}">{{ ucfirst($u->role) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if($u->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600 ring-1 ring-slate-200">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>{{ $u->transactions_count }} transaksi</div>
                                <div>{{ $u->shifts_count }} shift</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $u->created_at?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    <button @click="openEdit(@js(['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'role'=>$u->role,'is_active'=>(bool)$u->is_active]))"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-600">Edit</button>
                                    @if(auth()->id() !== $u->id)
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus user {{ addslashes($u->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/40" @click="open=false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl" @click.stop>
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900" x-text="mode === 'create' ? 'Tambah User' : 'Edit User'"></h2>
                    <p class="text-xs text-slate-500">Admin bisa atur role dan reset password user.</p>
                </div>
                <button @click="open=false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form :action="mode === 'create' ? '{{ route('users.store') }}' : '/users/' + form.id" method="POST" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'"><input type="hidden" name="_method" value="PUT"></template>

                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700">Nama</label>
                    <input name="name" x-model="form.name" required maxlength="100" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-700">Email</label>
                    <input name="email" type="email" x-model="form.email" required maxlength="255" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Role</label>
                        <select name="role" x-model="form.role" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="admin">Admin</option>
                            <option value="kasir">Kasir</option>
                            <option value="dapur">Dapur</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Status Akun</label>
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="font-medium text-slate-700">Aktif</span>
                        </label>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Password <span class="font-normal text-slate-400" x-text="mode==='edit' ? '(kosongkan jika tidak diubah)' : ''"></span>
                        </label>
                        <input name="password" type="password" :required="mode==='create'" minlength="8" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Konfirmasi Password</label>
                        <input name="password_confirmation" type="password" :required="mode==='create'" minlength="8" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open=false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700" x-text="mode==='create' ? 'Simpan User' : 'Update User'"></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function userManager() {
    return {
        open: false,
        mode: 'create',
        form: { id: null, name: '', email: '', role: 'kasir', is_active: true },
        openCreate() {
            this.mode = 'create';
            this.form = { id: null, name: '', email: '', role: 'kasir', is_active: true };
            this.open = true;
        },
        openEdit(user) {
            this.mode = 'edit';
            this.form = { id: user.id, name: user.name, email: user.email, role: user.role, is_active: !!user.is_active };
            this.open = true;
        }
    }
}
</script>
@endsection
