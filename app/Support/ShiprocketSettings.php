<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Shiprocket settings made in the admin panel (Shipping, Settings), with the values in
 * .env (config/services.php) used for anything left empty there. The API password is
 * stored encrypted.
 */
class ShiprocketSettings
{
    /**
     * @return array{enabled: bool, email: string, password: string, pickup_location: string, pickup_pincode: string,
     *     channel_id: string, cod_enabled: bool, webhook_token: string, from_env: bool}
     */
    public static function all(): array
    {
        $stored = Setting::find('shiprocket')?->value ?? [];
        $config = config('services.shiprocket');
        $password = '';

        if (filled($stored['password'] ?? null)) {
            try {
                $password = Crypt::decryptString($stored['password']);
            } catch (DecryptException) {
                $password = '';
            }
        }

        return [
            'enabled' => (bool) ($stored['enabled'] ?? true),
            'email' => (string) (($stored['email'] ?? '') ?: ($config['email'] ?? '')),
            'password' => $password ?: (string) ($config['password'] ?? ''),
            'pickup_location' => (string) (($stored['pickup_location'] ?? '') ?: ($config['pickup_location'] ?? '')),
            'pickup_pincode' => (string) (($stored['pickup_pincode'] ?? '') ?: ($config['pickup_pincode'] ?? '')),
            'channel_id' => (string) (($stored['channel_id'] ?? '') ?: ($config['channel_id'] ?? '')),
            'cod_enabled' => (bool) ($stored['cod_enabled'] ?? true),
            'webhook_token' => (string) ($stored['webhook_token'] ?? ''),
            'from_env' => blank($stored['email'] ?? null) && filled($config['email'] ?? null),
        ];
    }

    /**
     * Save settings from the admin panel. An empty password keeps the one saved before.
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        $stored = Setting::find('shiprocket')?->value ?? [];

        if (array_key_exists('password', $values)) {
            $values['password'] = filled($values['password']) ? Crypt::encryptString((string) $values['password']) : ($stored['password'] ?? null);
        }

        Setting::put('shiprocket', [...$stored, ...$values]);
    }

    /**
     * The secret Shiprocket must send with each webhook, made on first use.
     */
    public static function webhookToken(): string
    {
        $token = self::all()['webhook_token'];

        if ($token === '') {
            $token = Str::random(40);
            self::save(['webhook_token' => $token]);
        }

        return $token;
    }

    /**
     * Whether customers may choose cash on delivery at checkout.
     */
    public static function codEnabled(): bool
    {
        return self::all()['cod_enabled'];
    }
}
