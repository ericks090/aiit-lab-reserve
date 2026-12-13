<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaceRecognitionController extends Controller
{
    public function __construct(
        protected readonly FaceRecognitionService $faceService
    ) {
    }

    /**
     * Stream a user's avatar straight from the public disk (works without the public/storage symlink).
     */
    public function avatar(\App\Models\User $user)
    {
        $path = preg_replace('#^(public|storage)/#', '', ltrim((string) $user->profile_photo_path, '/'));
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        abort_if($path === '' || ! $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Verify live face embedding against user's stored face embedding.
     */
    public function verifyFace(Request $request): JsonResponse
    {
        $request->validate([
            'embedding'   => ['required', 'array'],
            'embedding.*' => ['numeric'],
        ], [
            'embedding.required' => 'Data pemindaian wajah tidak boleh kosong.',
            'embedding.array'    => 'Format data pemindaian wajah tidak valid.',
        ]);

        $user = $request->user();

        if (! $request->boolean('liveness_passed')) {
            AuditLogService::record('booking.face_liveness_missing', $user, [], [
                'action' => 'Verifikasi wajah ditolak: tantangan kedipan mata (liveness) belum lulus',
                'liveness_verified' => false,
            ]);

            return response()->json([
                'success'  => false,
                'verified' => false,
                'message'  => 'Verifikasi keaktifan (kedipan mata) belum lulus. Silakan berkedip di depan kamera.',
            ], 422);
        }

        if (! $user->hasFaceRegistered()) {
            return response()->json([
                'success'  => false,
                'verified' => false,
                'message'  => 'Akun Anda belum memiliki data wajah terdaftar. Silakan hubungi admin lab atau daftar akun baru melalui halaman registrasi.',
            ], 422);
        }

        $result = $this->faceService->verifyFace($user, $request->input('embedding'));

        if ($result['verified']) {
            AuditLogService::record('booking.face_verified', $user, [], [
                'action'     => 'Verifikasi wajah (reservasi/logbook) berhasil dengan liveness kedipan mata',
                'similarity' => $result['similarity'],
                'distance'   => $result['distance'],
                'liveness_verified' => true,
            ]);

            // Set temporary session mark valid for 10 minutes
            session([
                'face_verified_user_id' => $user->id,
                'face_verified_at'      => now()->timestamp,
            ]);

            return response()->json([
                'success'    => true,
                'verified'   => true,
                'distance'   => $result['distance'],
                'similarity' => $result['similarity'],
                'threshold'  => $result['threshold'],
                'message'    => $result['message'],
            ]);
        }

        return response()->json([
            'success'    => false,
            'verified'   => false,
            'distance'   => $result['distance'],
            'similarity' => $result['similarity'],
            'threshold'  => $result['threshold'],
            'message'    => $result['message'],
        ], 422);
    }
}
