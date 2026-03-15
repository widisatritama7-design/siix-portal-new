<?php

namespace App\Models\DCC;

use Carbon\Carbon;
use App\Models\User;
use App\Models\DCC\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Storage;

class Submission extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'description', 
        'revision', 
        'documentation', 
        'remarks', 
        'received_by',
        'status',
        'dept',  // Make sure this is the correct foreign key
        'pic',
        'status_distribute',
        'due_date',
        'category_document',
        'created_by', 
        'updated_by',
        'deleted_at',
        'emails',
        'reason',
    ];

    protected $casts = [
        'due_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'emails' => 'array',
    ];

    public function setDocumentationAttribute($value)
    {
        // Kalau bukan file upload, langsung simpan nilainya
        if (!is_file($value)) {
            $this->attributes['documentation'] = $value;
            return;
        }

        // Buat nama file unik
        $filename = 'compressed_' . uniqid() . '.jpg';

        // Kompres gambar
        $image = Image::make($value)
            ->orientate()
            ->resize(1920, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })
            ->encode('jpg', 80); // compress ke 80%

        // Kalau masih > 1MB, compress lagi
        if (strlen((string) $image) > 1024 * 1024) {
            $image = $image->encode('jpg', 60);
        }

        // Simpan di storage/public/documentations
        Storage::disk('public')->put("documentations/{$filename}", (string) $image);

        // Simpan path ke database
        $this->attributes['documentation'] = "documentations/{$filename}";
    }

    public function department()
    {
        // Corrected relation to reference the correct foreign key
        return $this->belongsTo(Department::class, 'dept');
    }

    public static function getSubmissionsByYear()
    {
        return self::selectRaw('YEAR(created_at) as year, COUNT(*) as submissions')
            ->groupBy(DB::raw('YEAR(created_at)'))
            ->orderBy(DB::raw('YEAR(created_at)'))
            ->get();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Check if the submission is overdue
     */
    public function isOverdue(): bool
    {
        if (!$this->due_date || $this->status_distribute !== 'Waiting Distribute') {
            return false;
        }
        
        return $this->due_date->isPast() 
            && $this->status === 'Waiting Received';
    }

    /**
     * Get overdue submissions count
     */
    public static function getOverdueCount(): int
    {
        return self::where('due_date', '<', now())
            ->where('status', 'Waiting Received')
            ->count();
    }

    /**
     * Get submissions that are due today
     */
    public static function getDueToday()
    {
        return self::whereDate('due_date', today())
            ->where('status', 'Waiting Received')
            ->get();
    }

    /**
     * Get submissions that are due in the next 7 days
     */
    public static function getDueNextWeek()
    {
        return self::whereBetween('due_date', [today(), today()->addDays(7)])
            ->where('status', 'Waiting Received')
            ->get();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_by = Auth::id();
            // Set default status jika tidak ada
            if (!$model->status) {
                $model->status = 'Waiting Received';
            }
        });

        static::updating(function ($model) {
            $model->updated_by = Auth::id();
        });
    }
}