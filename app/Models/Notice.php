<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Notice extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'message',
        'audience',
        'class_id',
        'batch_year',
        'link',
        'image',
        'attachment',
        'attachment_name',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function classroom()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function scopeVisibleTo($query, $user)
    {
        if (!$user || $user->role === 'admin') {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id);

            if ($user->created_at) {
                $q->orWhere(function ($allNotices) use ($user) {
                    $allNotices->where('audience', 'all')
                        ->where('created_at', '>=', $user->created_at);
                });
            }

            if ($user->role === 'teacher') {
                $q->orWhere('audience', 'teachers');

                $classIds = DB::table('subject')
                    ->where('teacher_id', $user->id)
                    ->pluck('class_id');

                $q->orWhere(function ($classNotices) use ($classIds) {
                    $classNotices->where('audience', 'class')
                        ->whereIn('class_id', $classIds);
                });

            } elseif ($user->role === 'student') {
                $q->orWhere('audience', 'students');

                if (
                    $user->class_id &&
                    $user->enrolled_year &&
                    $user->created_at
                ) {
                    $q->orWhere(function ($classNotices) use ($user) {
                        $classNotices->where('audience', 'class')
                            ->where('class_id', $user->class_id)
                            ->where('batch_year', $user->enrolled_year)
                            ->where('created_at', '>=', $user->created_at);
                    });
                }
            }
        });
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? Storage::disk('public')->url($this->image)
            : null;
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment
            ? route('notice.file.attachment', $this->id)
            : null;
    }
}
