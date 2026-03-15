<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Inertia\Inertia;

class PermissionController extends Controller
{
    /**
     * Display a listing of permissions.
     */
    public function index()
    {
        // Cek permission
        if (!auth()->user()->can('view permissions')) {
            abort(403, 'Unauthorized');
        }
        
        $permissions = Permission::all();

        return Inertia::render('settings/Permissions/Index', [
            'permissions' => $permissions,
        ]);
    }

    /**
     * Store a newly created permission.
     */
    public function store(Request $request)
    {
        // Cek permission
        if (!auth()->user()->can('create permissions')) {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'name' => 'required|string|unique:permissions,name',
        ]);

        Permission::create(['name' => $request->name]);

        return redirect()->back()->with('success', 'Permission created successfully');
    }

    /**
     * Update the specified permission.
     */
    public function update(Request $request, Permission $permission)
    {
        // Cek permission
        if (!auth()->user()->can('edit permissions')) {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'name' => 'required|string|unique:permissions,name,' . $permission->id,
        ]);

        $permission->update(['name' => $request->name]);

        return redirect()->back()->with('success', 'Permission updated successfully');
    }

    /**
     * Remove the specified permission.
     */
    public function destroy(Permission $permission)
    {
        // Cek permission
        if (!auth()->user()->can('delete permissions')) {
            abort(403, 'Unauthorized');
        }
        
        $permission->delete();
        return redirect()->back()->with('success', 'Permission deleted successfully');
    }
}