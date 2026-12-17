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

    /**
     * @param int $moduleId Frontend-Modul, dessen Einstellung „Bildgröße“ verwendet wird (0 = Original)
     */
    public function generate(string $uuid, int $moduleId = 0): string
    {
        $expires = time() + self::TTL;
        $params = ['uuid' => $uuid, 'e' => $expires];

        if ($moduleId > 0) {
            $params['m'] = $moduleId;
        }

        $params['s'] = $this->hash($uuid, $moduleId, $expires);

        return $this->router->generate('problemmelder_image', $params);
    }

    public function verify(string $uuid, int $moduleId, int $expires, string $signature): bool
    {
        return $expires >= time() && hash_equals($this->hash($uuid, $moduleId, $expires), $signature);
    }

    private function hash(string $uuid, int $moduleId, int $expires): string
    {
        return substr(hash_hmac('sha256', $uuid.'|'.$moduleId.'|'.$expires, $this->secret.'problemmelder_image'), 0, 32);
    }
}
