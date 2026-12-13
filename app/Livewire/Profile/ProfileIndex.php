<?php

namespace App\Livewire\Profile;

use App\Services\AuditLogger;
use App\Services\DigitalSignatureService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Profil Pengguna: SIGMA LAZ Al-Azhar')]
class ProfileIndex extends Component
{
    use WithFileUploads;

    public $avatarUpload = null;

    public $signatureUpload = null;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public string $email = '';

    public string $emailPassword = '';

    public function mount(): void
    {
        $this->email = Auth::user()->email ?? '';
    }

    public function updatedAvatarUpload(): void
    {
        $this->resetErrorBag('avatarUpload');
        if ($this->avatarUpload) {
            $this->validateProfileImageUpload('avatarUpload', isRequired: false, isSignature: false);
        }
    }

    public function updatedSignatureUpload(): void
    {
        $this->resetErrorBag('signatureUpload');
        if ($this->signatureUpload) {
            $this->saveSignature();
        }
    }

    public function saveAvatar(): void
    {
        $this->validateProfileImageUpload('avatarUpload', isRequired: true, isSignature: false);

        $user = Auth::user();
        $before = ['avatar_path' => $user->avatar_path];

        $ext = strtolower($this->avatarUpload->getClientOriginalExtension() ?: 'png');
        $path = (new DigitalSignatureService)->storeProfileImage(
            $user,
            'avatars',
            $this->avatarUpload->getRealPath(),
            $ext,
            $user->avatar_path
        );

        $user->avatar_path = $path;
        $user->save();

        (new AuditLogger)->log('profile.avatar_updated', $user, $before, ['avatar_path' => $path]);

        $this->avatarUpload = null;
        $this->resetErrorBag('avatarUpload');

        $msg = 'Foto profil berhasil diperbarui.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
        $this->dispatch('profile-updated');
    }

    public function deleteAvatar(): void
    {
        $user = Auth::user();
        if (empty($user->avatar_path)) {
            return;
        }

        $before = ['avatar_path' => $user->avatar_path];
        Storage::disk('local')->delete($user->avatar_path);
        $user->avatar_path = null;
        $user->save();

        (new AuditLogger)->log('profile.avatar_deleted', $user, $before, ['avatar_path' => null]);

        $msg = 'Foto profil berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
        $this->dispatch('profile-updated');
    }

    private function saveSignature(): void
    {
        $this->validateProfileImageUpload('signatureUpload', isRequired: true, isSignature: true);

        $user = Auth::user();
        $before = ['signature_path' => $user->signature_path];

        try {
            $path = (new DigitalSignatureService)->storeProfileImage(
                $user,
                'signatures',
                $this->signatureUpload->getRealPath(),
                $this->signatureUpload->guessExtension() ?: 'png',
                null
            );
        } catch (Exception $exception) {
            report($exception);
            $this->addError('signatureUpload', 'Tanda tangan gagal disimpan. Silakan coba lagi.');

            return;
        }

        $user->signature_path = $path;
        $user->save();

        if ($before['signature_path']) {
            Storage::disk('local')->delete($before['signature_path']);
        }

        (new AuditLogger)->log('profile.signature_updated', $user, $before, ['signature_path' => $path]);

        $this->signatureUpload = null;
        $this->resetErrorBag('signatureUpload');

        $msg = 'Tanda tangan digital (354 x 236 px) berhasil disimpan.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
        $this->dispatch('profile-updated');
    }

    public function saveDrawnSignature(string $imageDataUrl): void
    {
        $prefix = 'data:image/png;base64,';
        if (! str_starts_with($imageDataUrl, $prefix)) {
            $this->addError('signatureUpload', 'Format tanda tangan canvas tidak valid (wajib PNG).');

            return;
        }

        $binary = base64_decode(substr($imageDataUrl, strlen($prefix)), true);
        if ($binary === false || $binary === '' || strlen($binary) > 2 * 1024 * 1024) {
            $this->addError('signatureUpload', 'Data tanda tangan tidak valid atau melebihi batas 2 MB.');

            return;
        }

        $info = @getimagesizefromstring($binary);
        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);
        $mime = (string) ($info['mime'] ?? '');

        if (! is_array($info)
            || $mime !== 'image/png'
            || $width !== DigitalSignatureService::SIGNATURE_WIDTH
            || $height !== DigitalSignatureService::SIGNATURE_HEIGHT
        ) {
            $this->addError('signatureUpload', 'Ukuran tanda tangan canvas wajib tepat 354 x 236 px.');

            return;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'sigma_sig_');
        if ($tmpPath === false || file_put_contents($tmpPath, $binary) === false) {
            if ($tmpPath !== false && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
            $this->addError('signatureUpload', 'Gagal memproses berkas tanda tangan sementara.');

            return;
        }

        $user = Auth::user();
        $before = ['signature_path' => $user->signature_path];

        try {
            $path = (new DigitalSignatureService)->storeProfileImage(
                $user,
                'signatures',
                $tmpPath,
                'png',
                $before['signature_path']
            );
        } catch (Exception $exception) {
            report($exception);
            $this->addError('signatureUpload', 'Tanda tangan gagal disimpan. Silakan coba lagi.');

            return;
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }

        $user->signature_path = $path;
        $user->save();

        (new AuditLogger)->log('profile.signature_drawn', $user, $before, ['signature_path' => $path]);

        $this->signatureUpload = null;
        $this->resetErrorBag('signatureUpload');

        $msg = 'Tanda tangan digital (354 x 236 px) berhasil disimpan dari canvas.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
        $this->dispatch('profile-updated');
    }

    public function deleteSignature(): void
    {
        $user = Auth::user();
        if (empty($user->signature_path)) {
            return;
        }

        $before = ['signature_path' => $user->signature_path];
        Storage::disk('local')->delete($user->signature_path);
        $user->signature_path = null;
        $user->save();

        (new AuditLogger)->log('profile.signature_deleted', $user, $before, ['signature_path' => null]);

        $msg = 'Tanda tangan digital berhasil dihapus.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function updatePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string', 'current_password'],
            'newPassword' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'currentPassword.required' => 'Kata sandi saat ini wajib diisi.',
            'currentPassword.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'newPassword.required' => 'Kata sandi baru wajib diisi.',
            'newPassword.min' => 'Kata sandi baru minimal 8 karakter.',
            'newPassword.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = Auth::user();
        $user->password = $this->newPassword;
        $user->save();

        (new AuditLogger)->log('profile.password_updated', $user);

        $this->reset(['currentPassword', 'newPassword', 'newPassword_confirmation']);
        $this->resetErrorBag(['currentPassword', 'newPassword', 'newPassword_confirmation']);

        $msg = 'Kata sandi akun Anda berhasil diperbarui.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function updateEmail(): void
    {
        $user = Auth::user();
        $this->email = trim($this->email);

        try {
            $this->validate([
                'email' => ['required', 'email:filter', 'max:255', Rule::unique('users', 'email')->ignore($user)],
                'emailPassword' => ['required', 'current_password'],
            ], [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Masukkan alamat email yang valid.',
                'email.max' => 'Email maksimal 255 karakter.',
                'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
                'emailPassword.required' => 'Kata sandi saat ini wajib diisi.',
                'emailPassword.current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        } finally {
            $this->reset('emailPassword');
        }

        $before = $user->email;
        if ($this->email !== $before) {
            $user->email = $this->email;
            $user->email_verified_at = null;
            $user->save();

            (new AuditLogger)->log('profile.email_updated', $user, ['email' => $before], ['email' => $user->email]);
        }

        $msg = 'Email akun Anda berhasil disimpan.';
        session()->flash('success', $msg);
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    private function validateProfileImageUpload(string $field, bool $isRequired = false, bool $isSignature = false): void
    {
        $label = $isSignature ? 'tanda tangan digital' : 'foto profil';
        $service = new DigitalSignatureService;

        $rules = [
            'bail',
            $isRequired ? 'required' : 'nullable',
            'image',
            'mimes:png,jpg,jpeg,webp',
            'max:2048',
            function (string $attribute, mixed $value, \Closure $fail) use ($service, $label, $isSignature): void {
                if (! $value || ! method_exists($value, 'getRealPath')) {
                    return;
                }

                $check = $isSignature
                    ? $service->validateSignatureDimensions((string) $value->getRealPath())
                    : $service->validateSquareDimensions((string) $value->getRealPath());

                if (! $check['valid']) {
                    $dimInfo = ($check['width'] > 0 && $check['height'] > 0)
                        ? " (saat ini {$check['width']}x{$check['height']} px)"
                        : '';

                    if ($isSignature) {
                        $expected = DigitalSignatureService::SIGNATURE_WIDTH.'x'.DigitalSignatureService::SIGNATURE_HEIGHT;
                        $fail("Gambar {$label} wajib berukuran {$expected} px{$dimInfo}. Silakan pangkas menjadi {$expected} px.");
                    } else {
                        $fail("Gambar {$label} wajib memiliki rasio persegi 1:1{$dimInfo}. Silakan pangkas menjadi 1:1.");
                    }
                }
            },
        ];

        $this->validate([$field => $rules], [
            "{$field}.required" => "Berkas gambar {$label} wajib dipilih.",
            "{$field}.image" => "Berkas {$label} harus berupa gambar.",
            "{$field}.mimes" => "Gambar {$label} harus berformat PNG, JPG, JPEG, atau WEBP.",
            "{$field}.max" => "Ukuran gambar {$label} maksimal 2 MB.",
        ]);
    }

    public function render(): View
    {
        $user = Auth::user()->loadMissing(['unit.parent', 'leveling', 'atasan']);
        $pendingSignatures = (new DigitalSignatureService)->getPendingConfirmationsForUser($user);

        return view('livewire.profile.profile-index', [
            'user' => $user,
            'pendingSignatures' => $pendingSignatures,
        ]);
    }
}
