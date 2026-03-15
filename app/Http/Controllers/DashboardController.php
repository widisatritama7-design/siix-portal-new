<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function index()
    {
        // Cek permission menggunakan Gate atau langsung di controller
        // Jika menggunakan Gate, pastikan sudah didefinisikan di AuthServiceProvider
        if (!auth()->user()->can('view dashboard')) {
            abort(403, 'Unauthorized access to dashboard');
        }

        // Data statistik untuk dashboard
        $stats = $this->getDashboardStats();
        
        // Aktivitas terbaru
        $recentActivities = $this->getRecentActivities();
        
        // Data untuk chart (opsional)
        $chartData = $this->getChartData();

        return Inertia::render('dashboard', [
            'stats' => $stats,
            'recentActivities' => $recentActivities,
            'chartData' => $chartData,
        ]);
    }

    /**
     * Get dashboard statistics based on user permissions.
     */
    private function getDashboardStats()
    {
        $user = auth()->user();
        $stats = [];

        // Hanya tampilkan statistik yang user punya akses
        if ($user->can('view users')) {
            $stats['totalUsers'] = User::count();
            $stats['activeUsers'] = User::where('is_active', true)->count();
            $stats['newUsersToday'] = User::whereDate('created_at', today())->count();
        }

        if ($user->can('view roles')) {
            $stats['totalRoles'] = Role::count();
        }

        if ($user->can('view permissions')) {
            $stats['totalPermissions'] = Permission::count();
        }

        // Statistik umum yang bisa dilihat semua user (sesuaikan dengan kebutuhan)
        $stats['lastLogin'] = $user->last_login_at;
        $stats['lastLoginIp'] = $user->last_login_ip;

        return $stats;
    }

    /**
     * Get recent activities based on user permissions.
     */
    private function getRecentActivities()
    {
        $user = auth()->user();
        $activities = [];

        // Logika untuk mendapatkan aktivitas terbaru
        // Ini bisa diambil dari tabel activities jika menggunakan package seperti spatie/laravel-activitylog
        
        // Contoh sederhana:
        if ($user->can('view users')) {
            $recentUsers = User::latest()
                ->take(5)
                ->get()
                ->map(function ($user) {
                    return [
                        'type' => 'user_created',
                        'description' => "User {$user->name} was created",
                        'created_at' => $user->created_at,
                        'user' => $user->name,
                    ];
                });
            $activities = array_merge($activities, $recentUsers->toArray());
        }

        if ($user->can('view roles')) {
            $recentRoles = Role::latest()
                ->take(5)
                ->get()
                ->map(function ($role) {
                    return [
                        'type' => 'role_created',
                        'description' => "Role {$role->name} was created",
                        'created_at' => $role->created_at,
                        'user' => 'System', // Atau bisa diambil dari user yang membuat
                    ];
                });
            $activities = array_merge($activities, $recentRoles->toArray());
        }

        if ($user->can('view permissions')) {
            $recentPermissions = Permission::latest()
                ->take(5)
                ->get()
                ->map(function ($permission) {
                    return [
                        'type' => 'permission_created',
                        'description' => "Permission {$permission->name} was created",
                        'created_at' => $permission->created_at,
                        'user' => 'System',
                    ];
                });
            $activities = array_merge($activities, $recentPermissions->toArray());
        }

        // Urutkan berdasarkan created_at descending
        usort($activities, function ($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        // Ambil 10 aktivitas terbaru
        return array_slice($activities, 0, 10);
    }

    /**
     * Get chart data for dashboard visualizations.
     */
    private function getChartData()
    {
        $user = auth()->user();
        $chartData = [];

        // Data untuk user registration chart (hanya jika punya akses view users)
        if ($user->can('view users')) {
            $userRegistrations = User::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count')
            )
                ->where('created_at', '>=', now()->subDays(7))
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $chartData['userRegistrations'] = [
                'labels' => $userRegistrations->pluck('date')->map(function ($date) {
                    return date('d M', strtotime($date));
                }),
                'data' => $userRegistrations->pluck('count'),
            ];
        }

        return $chartData;
    }

    /**
     * Get quick actions based on user permissions.
     */
    public function getQuickActions()
    {
        $user = auth()->user();
        $actions = [];

        if ($user->can('create users')) {
            $actions[] = [
                'label' => 'Add New User',
                'icon' => 'user-plus',
                'route' => 'users.create',
                'color' => 'blue',
            ];
        }

        if ($user->can('create roles')) {
            $actions[] = [
                'label' => 'Create Role',
                'icon' => 'shield',
                'route' => 'roles.create',
                'color' => 'green',
            ];
        }

        if ($user->can('create permissions')) {
            $actions[] = [
                'label' => 'New Permission',
                'icon' => 'key',
                'route' => 'permissions.create',
                'color' => 'purple',
            ];
        }

        return response()->json($actions);
    }

    /**
     * Refresh dashboard data (for AJAX requests).
     */
    public function refresh()
    {
        $stats = $this->getDashboardStats();
        $recentActivities = $this->getRecentActivities();

        return response()->json([
            'stats' => $stats,
            'recentActivities' => $recentActivities,
        ]);
    }
}