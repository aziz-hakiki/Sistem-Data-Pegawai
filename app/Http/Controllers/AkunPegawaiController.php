<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Pegawai;
use App\Models\User;
use App\Models\MasterData;

class AkunPegawaiController extends Controller
{
    /**
     * Tampilkan daftar akun pegawai
     */
    public function index(Request $request)
    {
        if (Auth::check() && Auth::user()->isPegawai()) {
            return redirect()->route('portal.dashboard')->with('error', 'Akses terbatas untuk administrator.');
        }

        $query = Pegawai::with('user');

        // Pencarian Nama, NIP (dengan/tanpa spasi), Unit Kerja, atau Jabatan
        if ($request->filled('q')) {
            $q = trim($request->q);
            $cleanQ = str_replace([' ', '-', '.'], '', $q);
            $query->where(function ($w) use ($q, $cleanQ) {
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('nip', 'like', "%{$q}%")
                  ->orWhereRaw("REPLACE(REPLACE(nip, ' ', ''), '-', '') LIKE ?", ["%{$cleanQ}%"])
                  ->orWhere('unit_kerja', 'like', "%{$q}%")
                  ->orWhere('jabatan', 'like', "%{$q}%");
            });
        }

        // Filter status akun
        if ($request->filled('status_akun')) {
            $statusAkun = $request->status_akun;
            if ($statusAkun === 'ada') {
                $query->has('user');
            } elseif ($statusAkun === 'belum') {
                $query->doesntHave('user');
            } elseif ($statusAkun === 'aktif') {
                $query->whereHas('user', fn($u) => $u->where('status', 'aktif'));
            } elseif ($statusAkun === 'nonaktif') {
                $query->whereHas('user', fn($u) => $u->where('status', 'nonaktif'));
            }
        }

        $perPage = in_array((int)$request->per_page, [10, 25, 50, 100]) ? (int)$request->per_page : 25;
        $pegawais = $query->orderBy('nama', 'asc')->paginate($perPage)->withQueryString();

        // Ambil password terakhir yang diinputkan (default 12345678 jika belum pernah diset)
        $lastPassword = MasterData::where('kategori', 'setting')
            ->where('kode', 'default_pegawai_password')
            ->value('nama') ?? '12345678';

        return view('akun-pegawai.index', compact('pegawais', 'lastPassword'));
    }

    /**
     * Buat / Sinkronkan Akun Pegawai Secara Massal dengan Password Default
     */
    public function generateAll(Request $request)
    {
        $request->validate([
            'default_password' => 'required|string|min:6',
            'mode' => 'required|in:new_only,all',
        ], [
            'default_password.required' => 'Password default wajib diisi.',
            'default_password.min' => 'Password default minimal 6 karakter.',
        ]);

        $defaultPassword = $request->default_password;
        $hashedPassword = Hash::make($defaultPassword);
        $mode = $request->mode;

        // Simpan password default terakhir yang diinputkan agar diingat oleh sistem
        MasterData::updateOrCreate(
            ['kategori' => 'setting', 'kode' => 'default_pegawai_password'],
            ['nama' => $defaultPassword, 'keterangan' => 'Password default pegawai terakhir']
        );

        $countCreated = 0;
        $countUpdated = 0;

        DB::transaction(function () use ($defaultPassword, $hashedPassword, $mode, &$countCreated, &$countUpdated) {
            $pegawais = Pegawai::with('user')->get();

            foreach ($pegawais as $pegawai) {
                if ($pegawai->user) {
                    if ($mode === 'all') {
                        $pegawai->user->update([
                            'password' => $hashedPassword,
                            'name' => $pegawai->nama,
                            'nip' => $pegawai->nip,
                            'status' => 'aktif',
                        ]);
                        $countUpdated++;
                    }
                } else {
                    $email = $pegawai->email;
                    if (empty($email) || User::where('email', $email)->exists()) {
                        $email = $pegawai->nip . '@pegawai.local';
                    }

                    User::create([
                        'name' => $pegawai->nama,
                        'nip' => $pegawai->nip,
                        'email' => $email,
                        'pegawai_id' => $pegawai->id,
                        'password' => $hashedPassword,
                        'role' => 'pegawai',
                        'status' => 'aktif',
                    ]);
                    $countCreated++;
                }
            }
        });

        if ($mode === 'all') {
            $pesan = "Berhasil menyinkronkan seluruh akun pegawai! {$countCreated} akun baru dibuat dan {$countUpdated} password akun yang ada diset ke '{$defaultPassword}'.";
        } else {
            $pesan = "Berhasil membuat {$countCreated} akun pegawai baru dengan password default '{$defaultPassword}'.";
        }

        return redirect()->route('akun-pegawai.index')->with('success', $pesan);
    }

    /**
     * Buat akun untuk satu pegawai tertentu
     */
    public function createAccount(Request $request, $pegawaiId)
    {
        $pegawai = Pegawai::findOrFail($pegawaiId);

        if ($pegawai->user) {
            return back()->with('error', 'Pegawai ini sudah memiliki akun.');
        }

        $request->validate([
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $password = $request->filled('password') ? $request->password : '12345678';
        
        // Simpan password terakhir yang diinputkan
        if ($request->filled('password')) {
            MasterData::updateOrCreate(
                ['kategori' => 'setting', 'kode' => 'default_pegawai_password'],
                ['nama' => $password, 'keterangan' => 'Password default pegawai terakhir']
            );
        }

        $email = $pegawai->email;
        if (empty($email) || User::where('email', $email)->exists()) {
            $email = $pegawai->nip . '@pegawai.local';
        }

        User::create([
            'name' => $pegawai->nama,
            'nip' => $pegawai->nip,
            'email' => $email,
            'pegawai_id' => $pegawai->id,
            'password' => Hash::make($password),
            'role' => 'pegawai',
            'status' => $request->status,
        ]);

        return back()->with('success', "Akun untuk {$pegawai->nama} (NIP: {$pegawai->nip}) berhasil dibuat dengan password: {$password}");
    }

    /**
     * Update akun pegawai (status & password opsional)
     */
    public function updateAccount(Request $request, $userId)
    {
        $user = User::where('role', 'pegawai')->findOrFail($userId);

        $request->validate([
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $data = ['status' => $request->status];
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return back()->with('success', "Akun pegawai {$user->name} berhasil diperbarui.");
    }

    /**
     * Reset password akun pegawai tertentu
     */
    public function resetPassword(Request $request, $userId)
    {
        $user = User::where('role', 'pegawai')->findOrFail($userId);

        $request->validate([
            'password' => 'required|string|min:6',
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Simpan password terakhir yang diinputkan agar diingat oleh sistem
        MasterData::updateOrCreate(
            ['kategori' => 'setting', 'kode' => 'default_pegawai_password'],
            ['nama' => $request->password, 'keterangan' => 'Password default pegawai terakhir']
        );

        return back()->with('success', "Password akun {$user->name} (NIP: {$user->nip}) berhasil diubah.");
    }

    /**
     * Hapus akun user pegawai (data pegawai tetap aman di database)
     */
    public function destroy($userId)
    {
        $user = User::where('role', 'pegawai')->findOrFail($userId);
        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun login untuk {$name} berhasil dihapus. Data kepegawaian tetap tersimpan.");
    }
}
