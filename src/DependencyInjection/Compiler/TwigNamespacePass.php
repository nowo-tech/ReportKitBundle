<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\DependencyInjection\Compiler;

use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function dirname;
use function is_dir;
use function is_string;
use function str_replace;

/**
 * Registers the `@NowoReportKitBundle` Twig namespace (REQ-TWIG-002, 0.4.0+) with exactly the paths Symfony gave the
 * deprecated `@NowoReportKit` namespace, in the same order: host `twig.paths` entries for `NowoReportKit`, the override
 * directory `<twig.default_path>/bundles/NowoReportKitBundle/`, the bundle views, and the `!` variants (audit ZFQ-L1).
 * So every host override keeps applying under the new names. `@NowoReportKit` keeps working and goes in the next major.
 * When Symfony registered nothing for the old namespace, the bundle views (behind
 * `%kernel.project_dir%/templates/bundles/NowoReportKitBundle/` when it exists) are registered instead.
 *
 * @internal
 */
final class TwigNamespacePass implements CompilerPassInterface
{
    /** The Twig namespace of the bundle templates (= bundle class name and translation domain). */
    public const TWIG_NAMESPACE = 'NowoReportKitBundle';

    /** The deprecated namespace Symfony derives from the bundle name; removed in the next major. */
    public const LEGACY_NAMESPACE = 'NowoReportKit';

    /**
     * Adds the namespace paths to Twig's filesystem loader when TwigBundle is installed.
     */
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }
        $loader = $container->getDefinition('twig.loader.native_filesystem');
        $map    = [self::LEGACY_NAMESPACE => self::TWIG_NAMESPACE, '!' . self::LEGACY_NAMESPACE => '!' . self::TWIG_NAMESPACE];
        $copies = [];
        foreach ($loader->getMethodCalls() as [$method, $arguments]) {
            $path      = $arguments[0] ?? null;
            $namespace = $arguments[1] ?? null;
            if ($method === 'addPath' && is_string($path) && is_string($namespace) && isset($map[$namespace])) {
                $copies[] = [$path, $map[$namespace]];
            }
        }
        if ($copies === []) {
            $copies = $this->fallback($container);
        }
        foreach ($copies as $arguments) {
            $loader->addMethodCall('addPath', $arguments);
        }
    }

    /**
     * @return list<array{string, string}>
     */
    private function fallback(ContainerBuilder $container): array
    {
        $views      = str_replace('%', '%%', dirname(__DIR__, 2) . '/Resources/views');
        $copies     = [];
        $projectDir = $container->hasParameter('kernel.project_dir') ? $container->getParameter('kernel.project_dir') : null;
        if (is_string($projectDir)) {
            $override = $projectDir . '/templates/bundles/' . self::TWIG_NAMESPACE;
            $container->addResource(new FileExistenceResource($override));
            if (is_dir($override)) {
                $copies[] = [str_replace('%', '%%', $override), self::TWIG_NAMESPACE];
            }
        }
        $copies[] = [$views, self::TWIG_NAMESPACE];
        $copies[] = [$views, '!' . self::TWIG_NAMESPACE];

        return $copies;
    }
}
