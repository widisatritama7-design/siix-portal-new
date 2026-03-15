<?php

namespace App\Http\Controllers\DCC;

use App\Models\DCC\Submission;
use App\Http\Requests\SubmissionRequest;
use App\Models\DCC\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class SubmissionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the submissions.
     */
    public function index(Request $request)
    {
        // Cek permission view submissions
        if (!auth()->user()->can('view submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to view submissions.');
        }

        $query = Submission::with(['department', 'creator', 'updater']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by department
        if ($request->filled('dept')) {
            $query->where('dept', $request->dept);
        }

        // Filter by status_distribute
        if ($request->filled('status_distribute')) {
            $query->where('status_distribute', $request->status_distribute);
        }

        // Search by description or remarks
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        // Filter overdue
        if ($request->boolean('overdue')) {
            $query->where('due_date', '<', now())
                  ->where('status', 'Waiting Received');
        }

        // Filter due today
        if ($request->boolean('due_today')) {
            $query->whereDate('due_date', today());
        }

        // Filter due this week
        if ($request->boolean('due_week')) {
            $query->whereBetween('due_date', [today(), today()->addDays(7)]);
        }

        // Sorting
        $sortField = $request->get('sort_field', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Get stats for dashboard
        $stats = [
            'total' => Submission::count(),
            'waiting_received' => Submission::where('status', 'Waiting Received')->count(),
            'received' => Submission::where('status', 'Received')->count(),
            'rejected' => Submission::where('status', 'Rejected')->count(),
            'completed' => Submission::where('status', 'Completed')->count(),
            'overdue' => Submission::where('due_date', '<', now())
                                    ->where('status', 'Waiting Received')
                                    ->count(),
            'waiting_distribute' => Submission::where('status_distribute', 'Waiting Distribute')->count(),
            'distributed' => Submission::where('status_distribute', 'Distributed')->count(),
        ];

        $submissions = $query->paginate($request->get('per_page', 15))
                            ->withQueryString();

        // Get departments for filter
        $departments = Department::all();

        // Get permissions for frontend
        $permissions = [
            'can_create' => auth()->user()->can('create submissions'),
            'can_edit' => auth()->user()->can('edit submissions'),
            'can_delete' => auth()->user()->can('delete submissions'),
            'can_view' => auth()->user()->can('view submissions'),
        ];

        return inertia('DCC/Submissions/Index', [
            'submissions' => $submissions,
            'stats' => $stats,
            'departments' => $departments,
            'filters' => $request->only(['status', 'dept', 'search', 'status_distribute']),
            'permissions' => $permissions,
        ]);
    }

    /**
     * Show form for creating new submission.
     */
    public function create()
    {
        // Cek permission create submissions
        if (!auth()->user()->can('create submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to create submissions.');
        }

        $departments = Department::all();

        return inertia('DCC/Submissions/Create', [
            'departments' => $departments,
        ]);
    }

    /**
     * Show form for editing submission.
     */
    public function edit(Submission $submission)
    {
        // Cek permission edit submissions
        if (!auth()->user()->can('edit submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to edit submissions.');
        }

        $departments = Department::all();

        return inertia('DCC/Submissions/Edit', [
            'submission' => $submission->load(['department', 'creator']),
            'departments' => $departments,
        ]);
    }

    /**
     * Display the specified submission.
     */
    public function show(Submission $submission)
    {
        // Cek permission view submissions
        if (!auth()->user()->can('view submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to view submissions.');
        }

        return inertia('DCC/Submissions/Show', [
            'submission' => $submission->load(['department', 'creator', 'updater']),
        ]);
    }

    /**
     * Store a newly created submission in storage.
     */
    public function store(SubmissionRequest $request)
    {
        // Cek permission create submissions
        if (!auth()->user()->can('create submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to create submissions.');
        }

        try {
            $data = $request->validated();
            
            // Handle documentation upload
            if ($request->hasFile('documentation')) {
                $path = $request->file('documentation')->store('submissions', 'public');
                $data['documentation'] = $path;
            }

            // Set default values
            $data['status'] = $data['status'] ?? 'Waiting Received';
            $data['status_distribute'] = $data['status_distribute'] ?? 'Waiting Distribute';
            $data['created_by'] = auth()->id();

            $submission = Submission::create($data);

            // Load relations for response
            $submission->load(['department', 'creator']);

            Log::info('Submission created', [
                'id' => $submission->id,
                'created_by' => auth()->id()
            ]);

            return redirect()
                ->route('dcc.submissions.index')
                ->with('success', 'Submission created successfully.');
                
        } catch (\Exception $e) {
            Log::error('Failed to create submission', [
                'error' => $e->getMessage(),
                'data' => $request->all()
            ]);

            return back()
                ->withInput()
                ->with('error', 'Failed to create submission. ' . $e->getMessage());
        }
    }

    /**
     * Update the specified submission in storage.
     */
    public function update(SubmissionRequest $request, Submission $submission)
    {
        // Cek permission edit submissions
        if (!auth()->user()->can('edit submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to edit submissions.');
        }

        try {
            $data = $request->validated();

            // Handle documentation upload
            if ($request->hasFile('documentation')) {
                // Delete old documentation if exists
                if ($submission->documentation) {
                    Storage::disk('public')->delete($submission->documentation);
                }
                $path = $request->file('documentation')->store('submissions', 'public');
                $data['documentation'] = $path;
            }

            $data['updated_by'] = auth()->id();
            $submission->update($data);

            Log::info('Submission updated', [
                'id' => $submission->id,
                'updated_by' => auth()->id()
            ]);

            return redirect()
                ->route('dcc.submissions.index')
                ->with('success', 'Submission updated successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to update submission', [
                'error' => $e->getMessage(),
                'id' => $submission->id
            ]);

            return back()
                ->withInput()
                ->with('error', 'Failed to update submission. ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified submission from storage.
     */
    public function destroy(Submission $submission)
    {
        // Cek permission delete submissions
        if (!auth()->user()->can('delete submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to delete submissions.');
        }

        try {
            // Delete documentation file if exists
            if ($submission->documentation) {
                Storage::disk('public')->delete($submission->documentation);
            }

            $submission->delete();

            Log::info('Submission deleted', [
                'id' => $submission->id,
                'deleted_by' => auth()->id()
            ]);

            return redirect()
                ->route('dcc.submissions.index')
                ->with('success', 'Submission deleted successfully.');

        } catch (\Exception $e) {
            Log::error('Failed to delete submission', [
                'error' => $e->getMessage(),
                'id' => $submission->id
            ]);

            return back()->with('error', 'Failed to delete submission. ' . $e->getMessage());
        }
    }

    /**
     * Update submission status.
     */
    public function updateStatus(Request $request, Submission $submission)
    {
        // Cek permission edit submissions untuk update status
        if (!auth()->user()->can('edit submissions')) {
            abort(403, 'Unauthorized access. You do not have permission to update status.');
        }

        $request->validate([
            'status' => 'required|string|in:Waiting Received,Received,Rejected,Completed',
            'reason' => 'required_if:status,Rejected|nullable|string',
        ]);

        try {
            $submission->status = $request->status;
            
            if ($request->status === 'Rejected') {
                $submission->reason = $request->reason;
            }
            
            // Untuk mark as distributed
            if ($request->has('status_distribute')) {
                $submission->status_distribute = $request->status_distribute;
            }

            $submission->updated_by = auth()->id();
            $submission->save();

            return redirect()->back()->with('success', 'Status updated successfully.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update status.');
        }
    }

    /**
     * Get submissions for dashboard/widgets.
     */
    public function getWidgetData()
    {
        // Cek permission view submissions
        if (!auth()->user()->can('view submissions')) {
            abort(403, 'Unauthorized access.');
        }

        $data = [
            'stats' => [
                'total' => Submission::count(),
                'waiting_received' => Submission::where('status', 'Waiting Received')->count(),
                'received' => Submission::where('status', 'Received')->count(),
                'rejected' => Submission::where('status', 'Rejected')->count(),
                'completed' => Submission::where('status', 'Completed')->count(),
                'overdue' => Submission::getOverdueCount(),
            ],
            'due_today' => Submission::getDueToday(),
            'due_next_week' => Submission::getDueNextWeek(),
            'by_year' => Submission::getSubmissionsByYear(),
        ];

        return response()->json($data);
    }

    public function bulkReceive(Request $request)
    {
        // Cek permission edit submissions untuk bulk action
        if (!auth()->user()->can('edit submissions')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to perform bulk actions.'
            ], 403);
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:submissions,id'
        ]);

        try {
            $user = auth()->user();
            
            Submission::whereIn('id', $request->ids)
                ->where('status', 'Waiting Received')
                ->update([
                    'status' => 'Received',
                    'received_by' => $user->name,
                    'updated_by' => $user->id,
                ]);

            Log::info('Bulk receive completed', [
                'ids' => $request->ids,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Selected submissions have been received.'
            ]);

        } catch (\Exception $e) {
            Log::error('Bulk receive failed', [
                'error' => $e->getMessage(),
                'ids' => $request->ids
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process bulk receive.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk mark as distributed.
     */
    public function bulkMarkDistributed(Request $request)
    {
        // Cek permission edit submissions untuk bulk action
        if (!auth()->user()->can('edit submissions')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to perform bulk actions.'
            ], 403);
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:submissions,id'
        ]);

        try {
            Submission::whereIn('id', $request->ids)
                ->where('status', 'Received')
                ->where('status_distribute', '!=', 'Distributed')
                ->update([
                    'status_distribute' => 'Distributed',
                    'updated_by' => auth()->id(),
                ]);

            Log::info('Bulk mark distributed completed', [
                'ids' => $request->ids,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Selected submissions have been marked as distributed.'
            ]);

        } catch (\Exception $e) {
            Log::error('Bulk mark distributed failed', [
                'error' => $e->getMessage(),
                'ids' => $request->ids
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process bulk distribute.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk delete submissions.
     */
    public function bulkDelete(Request $request)
    {
        // Cek permission delete submissions untuk bulk action
        if (!auth()->user()->can('delete submissions')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to perform bulk delete.'
            ], 403);
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:submissions,id'
        ]);

        try {
            // Get submissions to delete their documentation files
            $submissions = Submission::whereIn('id', $request->ids)->get();
            
            foreach ($submissions as $submission) {
                // Delete documentation file if exists
                if ($submission->documentation) {
                    Storage::disk('public')->delete($submission->documentation);
                }
            }

            // Delete the submissions
            Submission::whereIn('id', $request->ids)->delete();

            Log::info('Bulk delete completed', [
                'ids' => $request->ids,
                'deleted_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Selected submissions have been deleted.'
            ]);

        } catch (\Exception $e) {
            Log::error('Bulk delete failed', [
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