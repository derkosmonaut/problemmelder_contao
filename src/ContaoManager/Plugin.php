<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\ManagerPlugin\Routing\RoutingPluginInterface;
use Terminal42\NotificationCenterBundle\Terminal42NotificationCenterBundle;
use Derkosmonaut\ProblemmelderBundle\ProblemmelderBundle;
use Symfony\Component\Config\Loader\LoaderResolverInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouteCollection;

final class Plugin implements BundlePluginInterface, RoutingPluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(ProblemmelderBundle::class)->setLoadAfter([ContaoCoreBundle::class, Terminal42NotificationCenterBundle::class]),
        ];
    }

    /**
     * Registriert die Route für die geschützte Bildauslieferung.
     */
    public function getRouteCollection(LoaderResolverInterface $resolver, KernelInterface $kernel): RouteCollection|null
    {
        return $resolver
            ->resolve(__DIR__.'/../Controller/ImageController.php', 'attribute')
            ?->load(__DIR__.'/../Controller/ImageController.php')
        ;
    }
}
