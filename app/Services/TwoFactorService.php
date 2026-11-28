<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Two-factor login with an authenticator app (S3-34): TOTP codes and one-time recovery codes. */
class TwoFactorService
{
    public const ISSUER = 'MovieApplication';

    public const RECOVERY_CODES = 8;

    public function __construct(private Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /** otpauth://totp/MovieApplication:<email>?secret=…&issuer=MovieApplication (FR-1) */
    public function otpauthUrl(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(self::ISSUER, $user->email, $secret);
    }

    /** The QR code as inline SVG, black on white so every phone camera can read it in both themes. */
    public function qrCodeSvg(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd)))->writeString($url);

        // Drop the XML declaration so the SVG can sit inside the page.
        return trim((string) preg_replace('/^<\?xml[^>]*>\s*/', '', $svg));
    }

    /**
     * A 6-digit code from the app (BR-2): accepted for the current 30-second window ± 1, and never twice:
     * the last accepted time step is kept in the cache, and only newer codes pass.
     */
    public function verifyCode(User $user, string $code): bool
    {
        $code = (string) preg_replace('/\s+/', '', $code);
        $secret = $user->two_factor_secret;

        if ($secret === null || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = 'two-factor.last-timestep.'.$user->id;
        $timestep = $this->google2fa->verifyKeyNewer($secret, $code, (int) Cache::get($key, 0), 1);

        if ($timestep === false) {
            return false;
        }

        Cache::put($key, $timestep, now()->addMinutes(5));

        return true;
    }

    /** @return list<string> eight codes such as "k3f9a-q2m7x" */
    public function newRecoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODES))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();
    }

    /** A recovery code works once (FR-3): it is removed from the list when used. */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $code = Str::lower(trim($code));

        return DB::transaction(function () use ($user, $code): bool {
            $fresh = User::query()->lockForUpdate()->findOrFail($user->id);
            $codes = $fresh->two_factor_recovery_codes ?? [];

            foreach ($codes as $index => $stored) {
                if (hash_equals((string) $stored, $code)) {
                    unset($codes[$index]);
                    $fresh->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $user->setRawAttributes($fresh->getAttributes(), true);

                    return true;
                }
            }

            return false;
        });
    }

    public function forgetLastCode(User $user): void
    {
        Cache::forget('two-factor.last-timestep.'.$user->id);
    }
}
