<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    /**
     * Only return notices visible to the given user.
     */
    public function scopeVisibleTo($query, $user)
    {
        if (!$user || $user->role === 'admin') {
            return $query;
        }

        return $query->where(function ($q) use ($user) {

            // Users can always see notices they personally authored.
            $q->where('user_id', $user->id);

            // University-wide notices are visible only if published
            // on or after the user's account creation date.
            if ($user->created_at) {
                $q->orWhere(function ($allNotices) use ($user) {
                    $allNotices->where('audience', 'all')
                        ->where('created_at', '>=', $user->created_at);
                });
            }

            if ($user->role === 'teacher') {

                // Teachers can see notices specifically for teachers.
                $q->orWhere('audience', 'teachers');

                // Teachers can see notices for classes they teach.
                $classIds = DB::table('subject')
                    ->where('teacher_id', $user->id)
                    ->pluck('class_id');

                $q->orWhere(function ($q2) use ($classIds) {
                    $q2->where('audience', 'class')
                        ->whereIn('class_id', $classIds);
                });

            } elseif ($user->role === 'student') {

                // General student notices remain visible to all students.
                $q->orWhere('audience', 'students');

                // Class notices must match:
                // 1. The student's current class.
                // 2. The student's enrollment batch.
                // 3. The student's registration date.
                if (
                    $user->class_id &&
                    $user->enrolled_year &&
                    $user->created_at
                ) {
                    $q->orWhere(function ($q2) use ($user) {
                        $q2->where('audience', 'class')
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
            ? asset('storage/' . $this->image)
            : null;
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment
            ? asset('storage/' . $this->attachment)
            : null;
    }
}
