<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Inertia\Inertia;

class RoleController extends Controller
{
    /**
     * Display a listing of roles.
     */
    public function index()
    {
        // Cek permission
        if (!auth()->user()->can('view roles')) {
            abort(403, 'Unauthorized');
        }
        
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all();

        return Inertia::render('settings/Roles/Index', [
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request)
    {
        // Cek permission
        if (!auth()->user()->can('create roles')) {
            abort(403, 'Unauthorized');
        }
        
        // Validasi
        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'array',
        ]);

        // Debug: lihat data yang masuk
        \Log::info('Store role request:', $request->all());

        // Create role
        $role = Role::create(['name' => $request->name]);
        
        // Sync permissions jika ada
        if ($request->has('permissions') && !empty($request->permissions)) {
            $permissions = Permission::whereIn('name', $request->permissions)->get();
            $role->syncPermissions($permissions);
            
            // Debug
            \Log::info('Permissions synced:', $request->permissions);
        }

        return redirect()->back()->with('success', 'Role created successfully');
    }

    /**
     * Update the specified role.
     */
    public function update(Request $request, Role $role)
    {
        // Cek permission
        if (!auth()->user()->can('edit roles')) {
            abort(403, 'Unauthorized');
        }
        
        // Validasi
        $request->validate([
            'name' => 'required|string|unique:roles,name,' . $role->id,
            'permissions' => 'array',
        ]);
    
        \Log::info('Update role request:', $request->all());
        \Log::info('Permissions received:', $request->permissions ?? []);
    
        // Update role name
        $role->update(['name' => $request->name]);
        
        // Sync permissions
        if ($request->has('permissions')) {
            $permissionNames = $request->permissions;
            
            if (!empty($permissionNames)) {
                // Ambil permission objects berdasarkan nama
                $permissions = Permission::whereIn('name', $permissionNames)->get();
                $role->syncPermissions($permissions);
                \Log::info('Permissions synced:', $permissionNames);
            } else {
                // Jika kosong, hapus semua permissions
                $role->syncPermissions([]);
                \Log::info('All permissions removed');
            }
        }
    
        return redirect()->back()->with('success', 'Role updated successfully');
    }
    
    /**
     * Remove the specified role.
     */
    public function destroy(Role $role)
    {
        // Cek permission
        if (!auth()->user()->can('delete roles')) {
            abort(403, 'Unauthorized');
        }
        
        if ($role->name === 'super_admin') {
            return redirect()->back()->with('error', 'Cannot delete super admin role');
        }

        $role->delete();
        return redirect()->back()->with('success', 'Role deleted successfully');
    }
}