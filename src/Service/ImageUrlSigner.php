<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Service;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Signiert Bild-URLs (nur UUID + Ablaufzeit, ohne Host/Schema).
 * Dadurch funktionieren die Links auch hinter Proxies oder bei http/https-Mischbetrieb,
 * wo eine Signatur über die komplette URL nicht mehr passt.
 */
final class ImageUrlSigner
{
    private const TTL = 6 * 3600;

    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly string $secret,
    ) {
    }

    public function generate(string $uuid): string
    {
        $expires = time() + self::TTL;

        return $this->router->generate('problemmelder_image', [
            'uuid' => $uuid,
            'e' => $expires,
            's' => $this->hash($uuid, $expires),
        ]);
    }

    public function verify(string $uuid, int $expires, string $signature): bool
    {
        return $expires >= time() && hash_equals($this->hash($uuid, $expires), $signature);
    }

    private function hash(string $uuid, int $expires): string
    {
        return substr(hash_hmac('sha256', $uuid.'|'.$expires, $this->secret.'problemmelder_image'), 0, 32);
    }
}
