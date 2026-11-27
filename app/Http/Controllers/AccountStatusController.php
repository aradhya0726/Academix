<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountStatusController extends Controller
{
    public function update(Request $request, string $role, int $id)
    {
        abort_unless(
            in_array($role, ['student', 'teacher', 'admin'], true),
            404
        );

        $allowedStatuses = $role === 'student'
            ? ['active', 'inactive', 'graduated']
            : ['active', 'inactive'];

        $data = $request->validate([
            'status' => ['required', Rule::in($allowedStatuses)],
        ]);

        DB::transaction(function () use ($role, $id, $data) {
            $target = User::where('role', $role)
                ->lockForUpdate()
                ->findOrFail($id);

            $newStatus = $data['status'];

            if ($role === 'admin' && $newStatus !== 'active') {
                if ((int) auth()->id() === (int) $target->id) {
                    throw ValidationException::withMessages([
                        'status' => 'You cannot deactivate your own administrator account.',
                    ]);
                }

                $activeAdminIds = User::where('role', 'admin')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->pluck('id');

                if (
                    $activeAdminIds->count() <= 1 &&
                    $target->status === 'active'
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'The last active administrator cannot be deactivated.',
                    ]);
                }
            }

            $target->status = $newStatus;
            $target->save();
        });

        $label = ucfirst($data['status']);

        return back()->with(
            'success',
            $role === 'student'
                ? "Student account status updated to {$label}."
                : ucfirst($role) . " account status updated to {$label}."
        );
    }
}
