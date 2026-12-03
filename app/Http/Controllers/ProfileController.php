<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user()->load('classroom.faculty');

        return $this->noCache(view('profile.show', compact('user')));
    }

    public function settings()
    {
        return $this->noCache(
            view('profile.settings', ['user' => Auth::user()])
        );
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',

            'phone' => [
                'required',
                'regex:/^(97|98)[0-9]{8}$/',
                Rule::unique('users', 'phone_number')->ignore($user->id),
            ],

            'profile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];

        // Only admins may change their own email.
        if ($user->role === 'admin') {
            $rules['email'] = [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ];
        }

        $request->validateWithBag('profile', $rules, [
            'phone.regex' => 'Enter a valid phone number (98XXXXXXXX or 97XXXXXXXX).',
        ]);

        $user->name = trim($request->name);
        $user->phone_number = trim($request->phone);

        if ($user->role === 'admin') {
            $user->email = trim($request->email);
        }

        // Upload profile image to public/uploads/profile.
        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');

            $filename = time() . '_' . Str::uuid() . '.' .
                $file->getClientOriginalExtension();

            $directory = public_path('uploads/profile');

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $file->move($directory, $filename);

            // Delete the old photo after the new photo is uploaded.
            if (
                $user->photo &&
                file_exists($directory . '/' . basename($user->photo))
            ) {
                unlink($directory . '/' . basename($user->photo));
            }

            $user->photo = $filename;
        }

        $user->save();

        return redirect()->route('profile.show')
            ->with('profile_success', 'Your profile has been updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
            ],
        ], [
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.different' => 'The new password must be different from your current password.',
            'password.confirmed' => 'The new passwords do not match.',
        ]);

        // The User model hashes the password automatically.
        $user->password = $request->password;

        // Sign out remembered sessions on other devices.
        $user->setRememberToken(Str::random(60));

        $user->save();

        $request->session()->regenerate();

        return redirect()->route('account.settings')
            ->with('password_success', 'Your password has been changed.');
    }

    private function noCache($view)
    {
        return response($view)->withHeaders([
            'Cache-Control' => 'no-cache, no-store, max-age=0, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
