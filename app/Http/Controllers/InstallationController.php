<?php

namespace App\Http\Controllers;

use App\Models\Installation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstallationController extends Controller
{
    private const MAX_ACTIVE_PER_USER = 2;

    // POST /api/installations  (solo auth:sanctum)
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_key'  => ['required', 'string', 'max:2000'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $base64 = preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s+/', '', $data['public_key']);

        if (!preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $base64)) {
            return response()->json(['message' => 'Invalid public key'], 422);
        }
        $pem = "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split($base64, 64, "\n")
            . "-----END PUBLIC KEY-----\n";
        // La clave debe ser una pública EC P-256 válida
        $key = openssl_pkey_get_public($pem);
        if ($key === false) {
            return response()->json(['message' => 'Invalid public key'], 422);
        }

        $details = openssl_pkey_get_details($key);
        if (
            ($details['type'] ?? null) !== OPENSSL_KEYTYPE_EC
            || ($details['ec']['curve_name'] ?? null) !== 'prime256v1'
        ) {
            return response()->json(['message' => 'Public key must be EC P-256'], 422);
        }

        $user = $request->user();

        // Límite de instalaciones activas por usuario
        $active = Installation::active()->where('user_id', $user->id)->count();
        if ($active >= self::MAX_ACTIVE_PER_USER) {
            return response()->json(['message' => 'Installation limit reached'], 409);
        }

        $installation = Installation::create([
            'user_id'     => $user->id,
            'public_key'  => $data['public_key'],
            'device_name' => $data['device_name'] ?? null,
        ]);

        return response()->json(['installation_id' => $installation->id], 201);
    }

    // GET /api/installations  (listar las del usuario)
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Installation::active()
                ->where('user_id', $request->user()->id)
                ->get(['id', 'device_name', 'last_used_at', 'created_at'])
        );
    }

    // DELETE /api/installations/{installation}  (revocar)
    public function destroy(Request $request, string $installation): JsonResponse
    {
        $model = Installation::active()
            ->where('user_id', $request->user()->id)
            ->findOrFail($installation);

        $model->revoke();

        return response()->json(['message' => 'Revoked']);
    }
}
