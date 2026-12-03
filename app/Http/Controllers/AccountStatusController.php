<?php

namespace App\Http\Controllers;

use App\Mail\AccountStatusMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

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

        // Update the account inside a transaction.
        [$target, $oldStatus, $newStatus] = DB::transaction(
            function () use ($role, $id, $data) {
                $target = User::where('role', $role)
                    ->lockForUpdate()
                    ->findOrFail($id);

                $oldStatus = $target->status;
                $newStatus = $data['status'];

                // Prevent administrators from deactivating themselves.
                if (
                    $role === 'admin' &&
                    $newStatus !== 'active'
                ) {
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
                        $oldStatus === 'active'
                    ) {
                        throw ValidationException::withMessages([
                            'status' => 'The last active administrator cannot be deactivated.',
                        ]);
                    }
                }

                // Do not save or send an email if nothing changed.
                if ($oldStatus === $newStatus) {
                    return [$target, $oldStatus, $newStatus];
                }

                $target->status = $newStatus;
                $target->save();

                return [$target, $oldStatus, $newStatus];
            }
        );

        // Send notification only after the database transaction commits.
        if (
            $oldStatus !== $newStatus &&
            filter_var($target->email, FILTER_VALIDATE_EMAIL)
        ) {
            try {
                Mail::to($target->email)->send(
                    new AccountStatusMail($target, $newStatus)
                );
            } catch (Throwable $exception) {
                Log::error('Account status notification email failed.', [
                    'user_id' => $target->id,
                    'email' => $target->email,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $label = ucfirst($newStatus);

        $successMessage = $role === 'student'
            ? "Student account status updated to {$label}."
            : ucfirst($role) . " account status updated to {$label}.";

        $route = match ($role) {
            'student' => 'student.list',
            'teacher' => 'teacher.list',
            'admin' => 'admin.list',
        };

        $parameters = in_array($role, ['student', 'teacher'], true)
            ? ['status' => $newStatus]
            : [];

        return redirect()
            ->route($route, $parameters)
            ->with('success', $successMessage);
    }
}
