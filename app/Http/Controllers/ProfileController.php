<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Disk and directory used to store profile photos.
     */
    private const PHOTO_DISK = 'public';

    private const PHOTO_DIRECTORY = 'profiles';

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Display the authenticated user's profile and edit forms.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('role');

        return view('profile.edit', [
            'user' => $user,
            'role' => $user->role,
            'canUpdateProfile' => $user->hasPermission('profile.update'),
            'canChangePassword' => $user->hasPermission('profile.change-password'),
            'unreadNotifications' => $this->notifications->unreadCount($user),
        ]);
    }

    /**
     * Update the authenticated user's profile information and photo.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $removePhoto = (bool) ($data['remove_photo'] ?? false);
        unset($data['remove_photo'], $data['photo']);

        $oldPhoto = $user->foto;
        $newPhoto = $this->storePhoto($request);

        if ($newPhoto !== null) {
            $data['foto'] = $newPhoto;
        } elseif ($removePhoto) {
            $data['foto'] = null;
        }

        try {
            $user->update($data);
        } catch (Throwable $exception) {
            $this->deletePhoto($newPhoto);

            throw $exception;
        }

        if (($newPhoto !== null || $removePhoto) && $oldPhoto !== null && $oldPhoto !== $newPhoto) {
            $this->deletePhoto($oldPhoto);
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    /**
     * Change the authenticated user's password after verifying the current one.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => Hash::make($request->validated('password')),
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Kata sandi berhasil diperbarui.'));
    }

    /**
     * Store an uploaded profile photo on the public disk.
     */
    private function storePhoto(Request $request): ?string
    {
        $file = $request->file('photo');

        if (! $file instanceof UploadedFile) {
            return null;
        }

        $path = $file->storeAs(self::PHOTO_DIRECTORY, $file->hashName(), self::PHOTO_DISK);

        if (! is_string($path)) {
            throw new RuntimeException(__('Foto profil gagal disimpan.'));
        }

        return $path;
    }

    /**
     * Delete a managed profile photo without touching unrelated files.
     */
    private function deletePhoto(?string $path): void
    {
        if (
            $path === null
            || $path === ''
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || ! str_starts_with($path, self::PHOTO_DIRECTORY.'/')
        ) {
            return;
        }

        Storage::disk(self::PHOTO_DISK)->delete($path);
    }
}
