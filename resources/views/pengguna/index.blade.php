@extends('layouts.app', ['title' => 'Manajemen Pengguna'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="userManager()">
    
    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-base">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" stroke-width="2"/>
                    <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/>
                    <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 text-base">&times;</button>
        </div>
    @endif

    <!-- Header Title & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Pengguna</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola akun dan hak akses operator SIMPEG PPSDMAP</p>
        </div>

        <button 
            @click="openCreateModal()" 
            type="button" 
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Pengguna</span>
        </button>
    </div>

    <!-- Table Pengguna -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Akun Pengguna</h2>
            <span class="text-xs text-slate-500">Total: {{ count($users) }} akun terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama Lengkap</th>
                        <th class="py-3 px-4">Email / Akun</th>
                        <th class="py-3 px-4 text-center">Peran (Role)</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4">Terakhir Masuk</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($users as $idx => $user)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium">{{ $idx + 1 }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-900">{{ $user->name }}</td>
                            <td class="py-3.5 px-4 text-slate-500 font-mono">{{ $user->email }}</td>
                            <td class="py-3.5 px-4 text-center">
                                @if($user->role === 'superadmin')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Super Admin
                                    </span>
                                @elseif($user->role === 'admin')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                        Admin
                                    </span>
                                @elseif($user->role === 'operator')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Operator
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        Viewer
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($user->status === 'aktif')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Belum pernah' }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <button 
                                        @click="openEditModal({{ json_encode($user) }})" 
                                        type="button" 
                                        class="text-[#0c6396] hover:underline font-semibold text-xs cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    @if($user->id !== auth()->id())
                                        <button 
                                            @click="confirmDelete('{{ $user->id }}', '{{ addslashes($user->name) }}')" 
                                            type="button" 
                                            class="text-rose-500 hover:underline font-semibold text-xs cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">Belum ada akun pengguna terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Tambah/Edit Pengguna -->
    <div 
        x-show="modalUser" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.away="modalUser = false" class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-100 overflow-hidden">
            <form :action="formAction" method="POST">
                @csrf
                <input type="hidden" name="_method" :value="formMethod">

                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                    <h3 class="text-sm font-bold text-slate-900" x-text="formTitle"></h3>
                    <button type="button" @click="modalUser = false" class="p-1 text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs text-slate-700">
                    <div>
                        <label class="block font-semibold mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" x-model="formData.name" required placeholder="Nama Lengkap Operator" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Email Resmi *</label>
                        <input type="email" name="email" x-model="formData.email" required placeholder="nama@kemenhub.go.id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Hak Akses (Role) *</label>
                        <select name="role" x-model="formData.role" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
                            <option value="superadmin">Super Admin (Akses Penuh)</option>
                            <option value="admin">Admin Kepegawaian</option>
                            <option value="operator">Operator Data</option>
                            <option value="viewer">Viewer Eksekutif (Read Only)</option>
                        </select>
                    </div>
                    <div x-show="formMethod === 'PUT'">
                        <label class="block font-semibold mb-1">Status Akun</label>
                        <select name="status" x-model="formData.status" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">
                            <span x-text="formMethod === 'PUT' ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password *'"></span>
                        </label>
                        <input type="password" name="password" :required="formMethod === 'POST'" placeholder="Minimal 6 karakter" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                    </div>
                </div>

                <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                    <button @click="modalUser = false" type="button" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0c6396] text-white text-xs font-semibold hover:bg-[#084c74] cursor-pointer">
                        Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Form for Delete User -->
    <form id="deleteUserForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

</div>
@endsection

@push('scripts')
<script>
function userManager() {
    return {
        modalUser: false,
        formTitle: 'Tambah Pengguna Baru',
        formAction: '{{ route('pengguna.store') }}',
        formMethod: 'POST',
        formData: {
            name: '',
            email: '',
            role: 'operator',
            status: 'aktif'
        },

        openCreateModal() {
            this.formTitle = 'Tambah Pengguna Baru';
            this.formAction = '{{ route('pengguna.store') }}';
            this.formMethod = 'POST';
            this.formData = {
                name: '',
                email: '',
                role: 'operator',
                status: 'aktif'
            };
            this.modalUser = true;
        },

        openEditModal(item) {
            this.formTitle = 'Edit Akun: ' + item.name;
            this.formAction = '/pengguna/' + item.id;
            this.formMethod = 'PUT';
            this.formData = {
                name: item.name,
                email: item.email,
                role: item.role,
                status: item.status
            };
            this.modalUser = true;
        },

        confirmDelete(id, name) {
            if (confirm('Apakah Anda yakin ingin menghapus akun pengguna: ' + name + '?')) {
                const form = document.getElementById('deleteUserForm');
                form.action = '/pengguna/' + id;
                form.submit();
            }
        }
    };
}
</script>
@endpush
