<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Кто прислал запрос: приложения и сайт шлют заголовки X-Device-Id (случайный id установки),
 * X-Client-Platform (android | ios | web) и X-App-Version. Их видно в журнале событий.
 */
final readonly class ClientInfo
{
    public const PLATFORMS = ['android', 'ios', 'web'];

    private const DEVICE_ID_PATTERN = '/^[A-Za-z0-9_-]{8,64}$/';

    public function __construct(
        public ?string $deviceId,
        public ?string $platform,
        public ?string $appVersion,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $platform = self::header($request, 'X-Client-Platform');
        $version  = self::header($request, 'X-App-Version');

        return new self(
            deviceId: self::deviceId(self::header($request, 'X-Device-Id')),
            platform: $platform !== null && \in_array($platform, self::PLATFORMS, true) ? $platform : null,
            appVersion: $version === null ? null : \mb_substr($version, 0, 32),
        );
    }

    public static function deviceId(?string $value): ?string
    {
        return $value !== null && \preg_match(self::DEVICE_ID_PATTERN, $value) === 1 ? $value : null;
    }

    private static function header(Request $request, string $name): ?string
    {
        $value = $request->headers->get($name);

        return \is_string($value) && $value !== '' ? \trim($value) : null;
    }
}
