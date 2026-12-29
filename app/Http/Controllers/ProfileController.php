<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use App\Support\HandlesUploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    use HandlesUploads;

    public function edit(Request $request)
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_image' => ['nullable', 'image_or_heic', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image_path) {
                $this->deleteUpload($user->profile_image_path);
            }
            $user->profile_image_path = $this->storeUpload($request->file('profile_image'), 'user-avatars');
        }

        $user->save();

        return back()->with('status', 'Profile updated successfully.');
    }

    private function storeUpload($file, string $folder): string
    {
        return Uploads::store($file, $folder);
    }
}
