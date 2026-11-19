<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        // Hanya tampilkan akun pengguna pengelola sistem (Super Admin, Admin, Operator, Viewer)
        // Akun pegawai dikelola secara terpusat di menu "Akun Pegawai"
        $users = User::where('role', '!=', 'pegawai')->orderBy('id', 'asc')->get();
        return view('pengguna.index', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => 'required|in:superadmin,admin,operator,viewer',
            'password' => 'required|string|min:6',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['status'] = 'aktif';

        User::create($validated);

        return redirect()->route('pengguna.index')
            ->with('success', 'Akun pengguna ' . $validated['name'] . ' berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'pegawai') {
            return back()->with('error', 'Akun pegawai hanya dapat diubah melalui menu Akun Pegawai.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:superadmin,admin,operator,viewer',
            'status' => 'required|in:aktif,nonaktif',
            'password' => 'nullable|string|min:6',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('pengguna.index')
            ->with('success', 'Data akun ' . $user->name . ' berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->role === 'pegawai') {
            return back()->with('error', 'Akun pegawai hanya dapat dikelola atau dihapus melalui menu Akun Pegawai.');
        }

        $nama = $user->name;
        $user->delete();

        return redirect()->route('pengguna.index')
            ->with('success', 'Akun ' . $nama . ' berhasil dihapus.');
    }
}
