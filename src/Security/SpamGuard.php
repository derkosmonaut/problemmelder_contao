<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Security;

use Contao\CoreBundle\Altcha\Altcha;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;

/**
 * Gestaffelte Absicherung für Gast-Meldungen:
 *  1. Honeypot-Feld
 *  2. Mindest-Ausfüllzeit (signierter Zeitstempel)
 *  3. Rate-Limit pro IP (nur gehasht gespeichert)
 *  4. ALTCHA (Contao-Bordmittel, Proof-of-Work, ohne Cookies)
 * Danach folgt noch das Double-Opt-in im Formular-Controller.
 */
final class SpamGuard
{
    public const HONEYPOT_FIELD = 'pm_website';

    private const MIN_SECONDS = 4;
    private const MAX_PER_HOUR = 5;

    public function __construct(
        private readonly Altcha $altcha,
        private readonly Connection $connection,
        private readonly string $secret,
    ) {
    }

    public function getAltchaRangeMax(): int
    {
        return $this->altcha->getRangeMax();
    }

    public function createFormStamp(): string
    {
        $time = (string) time();

        return $time.'.'.hash_hmac('sha256', $time, $this->secret);
    }

    /**
     * Gibt einen Fehlerschlüssel zurück (für $GLOBALS['TL_LANG']['PM']['error'][...]) oder null, wenn alles ok ist.
     */
    public function check(Request $request, bool $useAltcha): string|null
    {
        // 1. Honeypot
        if ('' !== trim((string) $request->request->get(self::HONEYPOT_FIELD, ''))) {
            return 'spam';
        }

        // 2. Mindestzeit
        [$time, $sig] = explode('.', (string) $request->request->get('pm_stamp', '').'.', 3) + ['', ''];

        if (!hash_equals(hash_hmac('sha256', $time, $this->secret), $sig) || time() - (int) $time < self::MIN_SECONDS) {
            return 'spam';
        }

        // 3. Rate-Limit
        $count = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM tl_problem_report WHERE ip_hash=? AND reported_at>?',
            [$this->ipHash($request), time() - 3600],
        );

        if ($count >= self::MAX_PER_HOUR) {
            return 'rateLimit';
        }

        // 4. ALTCHA
        if ($useAltcha) {
            try {
                if (!$this->altcha->validate((string) $request->request->get('pm_altcha', ''))) {
                    return 'altcha';
                }
            } catch (\Throwable) {
                return 'altcha';
            }
        }

        return null;
    }

    /**
     * IP-Adresse wird nie im Klartext gespeichert, nur als HMAC (für das Rate-Limit).
     */
    public function ipHash(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->getClientIp(), $this->secret);
    }
}
