<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role; // <-- Tambahkan ini
use Spatie\Permission\Models\Permission; // <-- Tambahkan ini

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(Request $request)
    {
        // Cek permission
        if (!auth()->user()->can('view users')) {
            abort(403, 'Unauthorized');
        }
        
        $search = $request->input('search');
        
        $users = User::with('roles', 'permissions')
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();
    
        // Debug: cek nilai permission
        \Log::info('=== USER PERMISSIONS CHECK ===');
        \Log::info('Create permission:', ['value' => auth()->user()->can('create users')]);
        \Log::info('Edit permission:', ['value' => auth()->user()->can('edit users')]);
        \Log::info('Delete permission:', ['value' => auth()->user()->can('delete users')]);
    
        $canData = [
            'create' => auth()->user()->can('create users'),
            'edit' => auth()->user()->can('edit users'),
            'delete' => auth()->user()->can('delete users'),
        ];
    
        \Log::info('Can data being sent:', $canData);
    
        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
            ],
            'title' => 'Manajemen Users',
            'can' => $canData, // <-- Pastikan ini terkirim
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        // Cek permission
        if (!auth()->user()->can('create users')) {
            abort(403, 'Unauthorized');
        }
        
        // Ambil semua roles untuk dropdown
        $roles = Role::all();
        
        return Inertia::render('Users/Create', [
            'title' => 'Tambah User Baru',
            'roles' => $roles, // <-- Kirim roles ke frontend
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        // Cek permission
        if (!auth()->user()->can('create users')) {
            abort(403, 'Unauthorized');
        }
        
        // Validasi data
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_active' => 'boolean',
            'role' => 'required|string|exists:roles,name', // <-- Tambahkan validasi role
        ]);

        // Buat user baru
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Assign role ke user
        $user->assignRole($validated['role']);

        // Redirect dengan pesan sukses
        return redirect()->route('users.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        // Cek permission
        if (!auth()->user()->can('view users')) {
            abort(403, 'Unauthorized');
        }
        
        // Load roles dan permissions
        $user->load('roles', 'permissions');
        
        return Inertia::render('Users/Show', [
            'user' => $user,
            'title' => 'Detail User: ' . $user->name
        ]);
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user)
    {
        // Cek permission
        if (!auth()->user()->can('edit users')) {
            abort(403, 'Unauthorized');
        }
        
        // Ambil semua roles
        $roles = Role::all();
        
        // Load roles user
        $user->load('roles');
        
        return Inertia::render('Users/Edit', [
            'user' => $user,
            'roles' => $roles, // <-- Kirim roles ke frontend
            'title' => 'Edit User: ' . $user->name
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user)
    {
        // Cek permission
        if (!auth()->user()->can('edit users')) {
            abort(403, 'Unauthorized');
        }
        
        // Validasi dasar
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'is_active' => 'boolean',
            'role' => 'sometimes|string|exists:roles,name', // <-- Tambahkan validasi role
        ];

        // Validasi password hanya jika diisi
        if ($request->filled('password')) {
            $rules['password'] = ['confirmed', Password::defaults()];
        }

        $validated = $request->validate($rules);

        // Siapkan data untuk update
        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $validated['is_active'] ?? $user->is_active,
        ];

        // Update password jika diisi
        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        // Update user
        $user->update($updateData);

        // Update role jika ada
        if ($request->has('role')) {
            $user->syncRoles([$validated['role']]); // <-- Ganti role
        }

        return redirect()->route('users.index')
            ->with('success', 'User berhasil diupdate.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user)
    {
        // Cek permission
        if (!auth()->user()->can('delete users')) {
            abort(403, 'Unauthorized');
        }
        
        // Cegah penghapusan diri sendiri
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Cegah penghapusan super admin terakhir
        if ($user->hasRole('super_admin') && User::role('super_admin')->count() === 1) {
            return redirect()->route('users.index')
                ->with('error', 'Tidak dapat menghapus satu-satunya Super Admin.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'User berhasil dihapus.');
    }

    /**
     * Bulk delete users
     */
    public function bulkDestroy(Request $request)
    {
        // Cek permission
        if (!auth()->user()->can('delete users')) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:users,id'
        ]);

        // Cegah penghapusan diri sendiri
        if (in_array(auth()->id(), $request->ids)) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.'
            ], 400);
        }

        // Cegah penghapusan semua super admin
        $superAdminIds = User::role('super_admin')
            ->whereIn('id', $request->ids)
            ->pluck('id');

        if ($superAdminIds->count() > 0) {
            $totalSuperAdmins = User::role('super_admin')->count();
            if ($totalSuperAdmins <= $superAdminIds->count()) {
                return response()->json([
                    'message' => 'Tidak dapat menghapus semua Super Admin.'
                ], 400);
            }
        }

        User::whereIn('id', $request->ids)->delete();

        return response()->json([
            'message' => 'User berhasil dihapus.'
        ]);
    }

    /**
     * Assign permissions to user (optional)
     */
    public function assignPermissions(Request $request, User $user)
    {
        // Cek permission
        if (!auth()->user()->can('edit users')) {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name'
        ]);

        $user->syncPermissions($request->permissions);

        return redirect()->back()
            ->with('success', 'Permissions berhasil diassign.');
    }
}