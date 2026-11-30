<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProfileMediaController extends Controller
{
    public function show(User $user, string $type): Response
    {
        $path = match ($type) {
            'avatar' => $user->avatar_path,
            'signature' => $user->signature_path,
            default => null,
        };

        abort_if(empty($path) || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
