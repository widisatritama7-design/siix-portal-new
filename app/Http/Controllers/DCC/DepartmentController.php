<?php

namespace App\Http\Controllers\DCC;

use App\Http\Controllers\Controller;
use App\Models\DCC\Department;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Cek permission view departments
        if (!auth()->user()->can('view departments')) {
            abort(403, 'Unauthorized access. You do not have permission to view departments.');
        }

        $search = $request->input('search');
        
        $departments = Department::with(['creator', 'updater'])
            ->when($search, function ($query, $search) {
                $query->where('dept_name', 'like', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Get permissions for frontend
        $permissions = [
            'can_create' => auth()->user()->can('create departments'),
            'can_edit' => auth()->user()->can('edit departments'),
            'can_delete' => auth()->user()->can('delete departments'),
            'can_view' => auth()->user()->can('view departments'),
        ];

        return Inertia::render('DCC/Departments/Index', [
            'departments' => $departments,
            'filters' => $request->only(['search']),
            'permissions' => $permissions,
        ]);
    }

    /**
     * Show form for creating new department.
     */
    public function create()
    {
        // Cek permission create departments
        if (!auth()->user()->can('create departments')) {
            abort(403, 'Unauthorized access. You do not have permission to create departments.');
        }

        return Inertia::render('DCC/Departments/Create');
    }

    /**
     * Show form for editing department.
     */
    public function edit(Department $department)
    {
        // Cek permission edit departments
        if (!auth()->user()->can('edit departments')) {
            abort(403, 'Unauthorized access. You do not have permission to edit departments.');
        }

        return Inertia::render('DCC/Departments/Edit', [
            'department' => $department->load(['creator', 'updater']),
        ]);
    }

    /**
     * Display the specified department.
     */
    public function show(Department $department)
    {
        // Cek permission view departments
        if (!auth()->user()->can('view departments')) {
            abort(403, 'Unauthorized access. You do not have permission to view departments.');
        }

        return Inertia::render('DCC/Departments/Show', [
            'department' => $department->load(['creator', 'updater', 'submissions']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Cek permission create departments
        if (!auth()->user()->can('create departments')) {
            abort(403, 'Unauthorized access. You do not have permission to create departments.');
        }

        $validated = $request->validate([
            'dept_name' => 'required|string|max:255|unique:departments,dept_name',
            'emails' => 'nullable|array',
            'emails.*' => 'email|distinct',
        ]);

        // Add created_by
        $validated['created_by'] = auth()->id();

        Department::create($validated);

        Log::info('Department created', [
            'dept_name' => $validated['dept_name'],
            'created_by' => auth()->id()
        ]);

        return redirect()
            ->route('dcc.departments.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Department $department)
    {
        // Cek permission edit departments
        if (!auth()->user()->can('edit departments')) {
            abort(403, 'Unauthorized access. You do not have permission to edit departments.');
        }

        $validated = $request->validate([
            'dept_name' => 'required|string|max:255|unique:departments,dept_name,' . $department->id,
            'emails' => 'nullable|array',
            'emails.*' => 'email|distinct',
        ]);

        // Add updated_by
        $validated['updated_by'] = auth()->id();

        $department->update($validated);

        Log::info('Department updated', [
            'id' => $department->id,
            'dept_name' => $validated['dept_name'],
            'updated_by' => auth()->id()
        ]);

        return redirect()
            ->route('dcc.departments.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Department $department)
    {
        // Cek permission delete departments
        if (!auth()->user()->can('delete departments')) {
            abort(403, 'Unauthorized access. You do not have permission to delete departments.');
        }

        // Check if department has submissions
        if ($department->submissions()->exists()) {
            return redirect()
                ->back()
                ->with('error', 'Cannot delete department because it has submissions.');
        }

        $department->delete();

        Log::info('Department deleted', [
            'id' => $department->id,
            'dept_name' => $department->dept_name,
            'deleted_by' => auth()->id()
        ]);

        return redirect()
            ->route('dcc.departments.index')
            ->with('success', 'Department deleted successfully.');
    }

    /**
     * Get all departments for dropdown/API.
     */
    public function getList()
    {
        // Cek permission view departments
        if (!auth()->user()->can('view departments')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        $departments = Department::select('id', 'dept_name', 'emails')
            ->orderBy('dept_name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $departments
        ]);
    }

    /**
     * Bulk delete departments.
     */
    public function bulkDelete(Request $request)
    {
        // Cek permission delete departments
        if (!auth()->user()->can('delete departments')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to perform bulk delete.'
            ], 403);
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:departments,id'
        ]);

        try {
            // Check if any department has submissions
            $departmentsWithSubmissions = Department::whereIn('id', $request->ids)
                ->has('submissions')
                ->pluck('dept_name');

            if ($departmentsWithSubmissions->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete departments: ' . $departmentsWithSubmissions->implode(', ') . ' because they have submissions.'
                ], 400);
            }

            // Delete departments
            Department::whereIn('id', $request->ids)->delete();

            Log::info('Bulk delete departments completed', [
                'ids' => $request->ids,
                'deleted_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Selected departments have been deleted.'
            ]);

        } catch (\Exception $e) {
            Log::error('Bulk delete departments failed', [
                'error' => $e->getMessage(),
                'ids' => $request->ids
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process bulk delete.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}