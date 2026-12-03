<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class NoticeFileController extends Controller
{
    public function image($id)
    {
        $notice = Notice::visibleTo(Auth::user())->findOrFail($id);

        abort_unless(
            $notice->image &&
            Storage::disk('public')->exists($notice->image),
            404
        );

        return Storage::disk('public')->response(
            $notice->image,
            basename($notice->image),
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            'inline'
        );
    }

    public function attachment($id)
    {
        $notice = Notice::visibleTo(Auth::user())->findOrFail($id);

        abort_unless(
            $notice->attachment &&
            Storage::disk('local')->exists($notice->attachment),
            404
        );

        $fileName = $notice->attachment_name ?: basename($notice->attachment);

        return Storage::disk('local')->download(
            $notice->attachment,
            $fileName,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
