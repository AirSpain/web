<?php

namespace App\Http\Middleware;

use _PHPStan_96c559d53\Nette\Neon\Exception;
use App\Models\Installation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyInstallationSignature
{
    private const MAX_SKEW_SECONDS = 300;   // ventana del timestamp
    private const NONCE_TTL        = 600;   // debe ser > MAX_SKEW_SECONDS

    public function handle(Request $request, Closure $next): Response
    {
        $installationId = (string) $request->header('X-Installation-Id');
        $timestamp      = (string) $request->header('X-Timestamp');
        $nonce          = (string) $request->header('X-Nonce');
        $signature      = (string) $request->header('X-Signature');

        // 1. Cabeceras presentes y con formato razonable
        if (
            $installationId === '' || $timestamp === '' || $nonce === '' || $signature === ''
            || !ctype_digit($timestamp)
            || strlen($nonce) < 16 || strlen($nonce) > 64
            || !preg_match('/^[A-Za-z0-9_\-]+$/', $nonce)
        ) {
            throw new Exception("Invalid  " . "Installation id : " . $installationId . ", timestamp : " . $timestamp . ", nonce : " . $nonce . ", signature : " . $signature);
            return $this->deny();
        }

        // 2. Petición reciente
        if (abs(time() - (int) $timestamp) > self::MAX_SKEW_SECONDS) {
            throw new Exception("Timestamp  error");
            return $this->deny();
        }

        // 3. Instalación existente y no revocada
        $installation = Installation::active()->find($installationId);
        if (!$installation) {
            throw new Exception("Installation not found");
            return $this->deny();
        }

        // 4. Si ya hay usuario autenticado (auth:sanctum antes que este middleware),
        //    la instalación debe pertenecerle
        $user = $request->user();
        if ($user && $user->getAuthIdentifier() !== $installation->user_id) {
            throw new Exception("User is not allowed to access installation");
            return $this->deny();
        }

        // 5. Texto canónico (idéntico al que firma el cliente)
        $canonical = implode("\n", [
            strtoupper($request->method()),
            '/' . ltrim($request->path(), '/'),
            $request->getQueryString() ?? '',
            $timestamp,
            $nonce,
            hash('sha256', $request->getContent()),
        ]);

        // 6. Verificar la firma (ECDSA P-256 / SHA-256, firma DER en base64)
        $rawSignature = base64_decode($signature, true);

        // Envolver la clave en formato PEM (funciona tanto si ya trae BEGIN/END como si no)
        $base64 = preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s+/', '', $installation->public_key);

        $pem = "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split($base64, 64, "\n")
            . "-----END PUBLIC KEY-----\n";

        $publicKey = openssl_pkey_get_public($pem);

        if (openssl_verify($canonical, $rawSignature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new Exception("Caonical error");
            throw new Exception("Caonical error");
            return $this->deny();
        }

        // 7. Anti-replay: el nonce solo vale una vez (se guarda tras validar la firma)
        if (!Cache::add("nonce:{$installation->id}:{$nonce}", 1, self::NONCE_TTL)) {
            return $this->deny();
        }

        // 8. Actualizar last_used_at como máximo cada 5 minutos
        if (!$installation->last_used_at || $installation->last_used_at->lt(now()->subMinutes(5))) {
            $installation->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set('installation', $installation);

        return $next($request);
    }

    private function deny(): Response
    {
        return response()->json(['message' => 'Unauthorized'], 401);
    }
}
