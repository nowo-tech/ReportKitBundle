<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\DependencyInjection\Compiler;

use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function dirname;
use function is_dir;
use function is_string;

/**
 * Registers the `@NowoReportKitBundle` Twig namespace (REQ-TWIG-002, 0.4.0+) on the bundle views, with the same host
 * override directory first (`templates/bundles/NowoReportKitBundle/`, REQ-TWIG-001) and `@!NowoReportKitBundle` for
 * the original. The Symfony namespace `@NowoReportKit` keeps resolving to the same files and the same override
 * directory; it is deprecated and goes in the next major.
 *
 * @internal
 */
final class TwigNamespacePass implements CompilerPassInterface
{
    /** The Twig namespace of the bundle templates (= bundle class name and translation domain). */
    public const TWIG_NAMESPACE = 'NowoReportKitBundle';

    /**
     * Adds the namespace paths to Twig's filesystem loader when TwigBundle is installed.
     */
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }
        $loader = $container->getDefinition('twig.loader.native_filesystem');
        $views  = dirname(__DIR__, 2) . '/Resources/views';

        $projectDir = $container->hasParameter('kernel.project_dir') ? $container->getParameter('kernel.project_dir') : null;
        if (is_string($projectDir)) {
            $override = $projectDir . '/templates/bundles/' . self::TWIG_NAMESPACE;
            $container->addResource(new FileExistenceResource($override));
            if (is_dir($override)) {
                $loader->addMethodCall('addPath', [$override, self::TWIG_NAMESPACE]);
            }
        }
        $loader->addMethodCall('addPath', [$views, self::TWIG_NAMESPACE]);
        $loader->addMethodCall('addPath', [$views, '!' . self::TWIG_NAMESPACE]);
    }
}
