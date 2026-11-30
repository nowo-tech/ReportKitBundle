<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\Tests\Unit\DependencyInjection;

use Nowo\ReportKitBundle\DependencyInjection\Compiler\TwigNamespacePass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Loader\FilesystemLoader;

use function dirname;
use function sys_get_temp_dir;

/**
 * Audit ZFQ-L1: the new namespace copies the old namespace's paths in order; the fallback when Symfony registered none.
 */
final class TwigNamespacePassTest extends TestCase
{
    private const VIEWS = '/src/Resources/views';

    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/nowo-report-kit-twig-pass/100%';
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove(dirname($this->project));
    }

    public function testWithoutTwigNothingHappens(): void
    {
        $container = new ContainerBuilder();
        (new TwigNamespacePass())->process($container);
        self::assertFalse($container->hasDefinition('twig.loader.native_filesystem'));
    }

    public function testTheOldNamespacePathsAreCopiedInOrder(): void
    {
        $container = new ContainerBuilder();
        $loader    = $container->register('twig.loader.native_filesystem', FilesystemLoader::class);
        $loader->addMethodCall('addPath', ['/host/custom', 'NowoReportKit']);
        $loader->addMethodCall('addPath', ['/host/templates']);
        $loader->addMethodCall('addPath', ['/host/templates/bundles/NowoReportKitBundle', 'NowoReportKit']);
        $loader->addMethodCall('addPath', ['/bundle/views', 'NowoReportKit']);
        $loader->addMethodCall('addPath', ['/bundle/views', '!NowoReportKit']);
        $loader->addMethodCall('addPath', ['/other', 'OtherBundle']);

        (new TwigNamespacePass())->process($container);

        $added = [];
        foreach ($loader->getMethodCalls() as [, $arguments]) {
            if (($arguments[1] ?? null) === 'NowoReportKitBundle' || ($arguments[1] ?? null) === '!NowoReportKitBundle') {
                $added[] = $arguments;
            }
        }
        self::assertSame([
            ['/host/custom', 'NowoReportKitBundle'],
            ['/host/templates/bundles/NowoReportKitBundle', 'NowoReportKitBundle'],
            ['/bundle/views', 'NowoReportKitBundle'],
            ['/bundle/views', '!NowoReportKitBundle'],
        ], $added);
    }

    public function testTheFallbackRegistersTheViewsBehindAnExistingOverrideAndEscapesPercent(): void
    {
        (new Filesystem())->mkdir($this->project . '/templates/bundles/NowoReportKitBundle');
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', $this->project);
        $loader = $container->register('twig.loader.native_filesystem', FilesystemLoader::class);

        (new TwigNamespacePass())->process($container);

        $views = dirname(__DIR__, 3) . self::VIEWS;
        self::assertSame([
            ['addPath', [sys_get_temp_dir() . '/nowo-report-kit-twig-pass/100%%/templates/bundles/NowoReportKitBundle', 'NowoReportKitBundle']],
            ['addPath', [$views, 'NowoReportKitBundle']],
            ['addPath', [$views, '!NowoReportKitBundle']],
        ], $loader->getMethodCalls());
    }

    public function testTheFallbackWithoutAProjectDirRegistersTheViewsOnly(): void
    {
        $container = new ContainerBuilder();
        $loader    = $container->register('twig.loader.native_filesystem', FilesystemLoader::class);

        (new TwigNamespacePass())->process($container);

        self::assertCount(2, $loader->getMethodCalls());
    }
}
