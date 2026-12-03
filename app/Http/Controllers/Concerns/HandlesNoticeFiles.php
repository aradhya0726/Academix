<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait HandlesNoticeFiles
{
    protected function fileRules(): array
    {
        return [
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240',
            'link' => 'nullable|url|max:500',
        ];
    }

    protected function applyFiles(Request $request, ?Notice $notice = null): array
    {
        $out = [
            'link' => $request->filled('link')
                ? trim($request->input('link'))
                : null,
        ];

        // Store notice images on public disk.
        if ($request->hasFile('image')) {
            $out['image'] = $request->file('image')->store(
                'notices/images',
                'public'
            );
        } elseif ($notice && $request->boolean('remove_image')) {
            $out['image'] = null;
        }

        // Store notice attachments on private local disk.
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            $out['attachment'] = $file->store(
                'notices/files',
                'local'
            );

            $out['attachment_name'] = $file->getClientOriginalName();

        } elseif ($notice && $request->boolean('remove_attachment')) {
            $out['attachment'] = null;
            $out['attachment_name'] = null;
        }

        return $out;
    }

   protected function deleteFiles(Notice $notice): void
{
    if ($notice->image) {
        Storage::disk('public')->delete($notice->image);
    }

    if ($notice->attachment) {
        Storage::disk('local')->delete($notice->attachment);
    }
}

    protected function deletePrivateFiles(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            Storage::disk('public')->delete($path);
            Storage::disk('local')->delete($path);
        }
    }
}
