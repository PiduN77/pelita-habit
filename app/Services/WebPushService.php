<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use RuntimeException;

/** Web Push tanpa isi pesan; teksnya ada di public/push.js. */
class WebPushService
{
    private const HOSTS = '/^(fcm\.googleapis\.com|([a-z0-9-]+\.)*(push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com))$/';

    public static function allows(string $endpoint): bool
    {
        $url = parse_url($endpoint);

        return ($url['scheme'] ?? '') === 'https'
            && ! isset($url['port']) && ! isset($url['user'])
            && preg_match(self::HOSTS, strtolower($url['host'] ?? '')) === 1;
    }

    public function configured(): bool
    {
        return filled(config('pelita.vapid_private_key'));
    }

    public function publicKey(): string
    {
        $curve = openssl_pkey_get_details($this->key())['ec'];

        return $this->encode("\x04".$this->pad($curve['x']).$this->pad($curve['y']));
    }

    public function send(PushSubscription $subscription): bool
    {
        try {
            $response = Http::timeout(10)
                ->withoutRedirecting()
                ->withHeaders([
                    'TTL' => '10800',
                    'Authorization' => "vapid t={$this->token($subscription->endpoint)}, k={$this->publicKey()}",
                ])
                ->withBody('', 'application/octet-stream')
                ->post($subscription->endpoint);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        // Izin sudah dicabut di perangkatnya.
        if (in_array($response->status(), [404, 410], true)) {
            $subscription->delete();
        } elseif ($response->failed()) {
            report(new RuntimeException("Web Push ditolak: HTTP {$response->status()}"));
        }

        return $response->successful();
    }

    private function token(string $endpoint): string
    {
        $url = parse_url($endpoint);
        $data = $this->encode('{"typ":"JWT","alg":"ES256"}').'.'.$this->encode(json_encode([
            'aud' => "{$url['scheme']}://{$url['host']}",
            'exp' => now()->addHours(12)->getTimestamp(),
            'sub' => config('app.url'),
        ], JSON_UNESCAPED_SLASHES));

        openssl_sign($data, $signature, $this->key(), OPENSSL_ALGO_SHA256);

        return $data.'.'.$this->encode($this->rawSignature($signature));
    }

    /** OpenSSL memberi format DER, sedangkan JWT butuh R dan S 32 byte. */
    private function rawSignature(string $der): string
    {
        $length = ord($der[3]);
        $r = substr($der, 4, $length);
        $s = substr($der, 6 + $length);

        return $this->pad(ltrim($r, "\0")).$this->pad(ltrim($s, "\0"));
    }

    private function key(): OpenSSLAsymmetricKey
    {
        $pem = "-----BEGIN PRIVATE KEY-----\n"
            .chunk_split((string) config('pelita.vapid_private_key'), 64, "\n")
            .'-----END PRIVATE KEY-----';

        return openssl_pkey_get_private($pem)
            ?: throw new RuntimeException('VAPID_PRIVATE_KEY tidak valid.');
    }

    private function pad(string $bytes): string
    {
        return str_pad($bytes, 32, "\0", STR_PAD_LEFT);
    }

    private function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
