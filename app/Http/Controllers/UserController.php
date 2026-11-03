<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\UserImport;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();
        
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->with('anggota')->paginate(10)->withQueryString();
        $totalOperatorUsers = User::where('role', 'like', 'admin%')->count();
        $totalMemberUsers = User::whereIn('role', ['guru', 'siswa'])->count();
        $adminSummary = Anggota::getAdminOperatorSummary();

        return view('users.index', compact('users', 'totalOperatorUsers', 'totalMemberUsers', 'adminSummary'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|in:admin,guru,siswa,admin_ksp,admin_kopmart,admin_tabsis,admin_psas',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'password_plain' => $request->password,
        ]);

        $msg = 'Pengguna berhasil ditambahkan.';
        if ($user->isOperatorAccount()) {
            $msg = 'Akun Operator (' . $user->role_label . ') berhasil ditambahkan. Akun ini hanya berfungsi sebagai penginput data dan otomatis dikecualikan dari jumlah anggota & perhitungan akuntansi.';
        }

        return redirect()->route('users.index')->with('success', $msg);
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => 'required|in:admin,guru,siswa,admin_ksp,admin_kopmart,admin_tabsis,admin_psas',
        ];

        if ($request->filled('password')) {
            $rules['password'] = 'string|min:6|confirmed';
        }

        $request->validate($rules);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
            $data['password_plain'] = $request->password;
        }

        $user->update($data);

        $msg = 'Pengguna berhasil diperbarui.';
        if ($user->isOperatorAccount()) {
            $msg = 'Akun "' . $user->name . '" diperbarui sebagai Operator Sistem (' . $user->role_label . '). Akun ini otomatis dikecualikan dari perhitungan jumlah anggota dan laporan akuntansi.';
        }

        return redirect()->route('users.index')->with('success', $msg);
    }

    public function destroy(User $user)
    {
        if (auth()->id() == $user->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();
        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048'
        ]);

        try {
            Excel::import(new UserImport, $request->file('file'));
            return redirect()->route('users.index')->with('success', 'Data Pengguna berhasil diimpor!');
        } catch (\Exception $e) {
            return redirect()->route('users.index')->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_pengguna.csv"',
        ];

        $columns = ['name', 'email', 'role', 'password'];

        $callback = function() use($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Ahmad Guru', 'ahmad@smancir.sch.id', 'guru', 'budiutama123']);
            fputcsv($file, ['Ida Rosyidah', 'ida@smancir.sch.id', 'admin_ksp', 'budiutama123']);
            fputcsv($file, ['Budi Siswa', 'budi@smancir.sch.id', 'siswa', 'budiutama123']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
