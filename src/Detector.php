<?php

namespace AssetFeed\FilamentAiDetector;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * Calls the AssetFeed AI detector API with the key from the server's config.
 */
final class Detector
{
    /** The messages for the API's own statuses, as keys of resources/lang/<locale>/ai-detector.php. */
    public const ERRORS = [
        401 => 'errors.401',
        402 => 'errors.402',
        429 => 'errors.429',
        503 => 'errors.503',
    ];

    public const UNREACHABLE = 'errors.unreachable';

    public static function message(string $key): string
    {
        return __('filament-ai-detector::ai-detector.'.$key);
    }

    /**
     * @param  string  $text  one line per block of the text
     * @return array{status: string, words?: int, ai_fraction?: float, unsure_fraction?: float, verdict?: string, windows?: list<array<string, mixed>>}
     *
     * @throws DetectorException
     */
    public function check(string $text): array
    {
        $endpoint = $this->endpoint();
        $key = (string) config('filament-ai-detector.api_key');

        if ($key === '') {
            throw new DetectorException(401, self::message(self::ERRORS[401]));
        }

        try {
            $response = Http::withHeaders(['X-Api-Token' => $key])
                ->acceptJson()
                ->asJson()
                ->withoutRedirecting()
                ->timeout((int) config('filament-ai-detector.timeout', 60))
                ->post($endpoint, ['text' => $text]);
        } catch (ConnectionException) {
            throw new DetectorException(0, self::message(self::UNREACHABLE));
        }

        $body = $response->json();
        $data = is_array($body) ? ($body['data'] ?? null) : null;

        if (! $response->successful() || ! is_array($body) || ($body['success'] ?? false) !== true || ! is_array($data) || ! isset($data['status'])) {
            $status = $response->status();
            $reason = is_array($body) ? ($body['error']['message'] ?? $body['message'] ?? null) : null;

            throw new DetectorException($status, isset(self::ERRORS[$status])
                ? self::message(self::ERRORS[$status])
                : (is_string($reason) && $reason !== '' ? $reason : self::message(self::UNREACHABLE)));
        }

        return $data;
    }

    /**
     * The key travels in a header, so the endpoint must be https; plain http is only for a detector on this machine.
     *
     * @throws InvalidArgumentException
     */
    private function endpoint(): string
    {
        $endpoint = (string) config('filament-ai-detector.endpoint');
        $parts = parse_url($endpoint) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));

        if ($scheme === 'https' && $host !== '') {
            return $endpoint;
        }

        if ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return $endpoint;
        }

        throw new InvalidArgumentException('filament-ai-detector.endpoint must be an https URL (http only for localhost), "'.$endpoint.'" given.');
    }
}
