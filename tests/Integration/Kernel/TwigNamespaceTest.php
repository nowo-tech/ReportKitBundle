<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\Tests\Integration\Kernel;

use Nowo\ReportKitBundle\DependencyInjection\Compiler\TwigNamespacePass;
use Psr\Container\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

use function dirname;
use function realpath;

/**
 * REQ-TWIG-002 (0.4.0): `@NowoReportKitBundle` is the namespace; the deprecated `@NowoReportKit` resolves to the same
 * files; a host override in `templates/bundles/NowoReportKitBundle/` wins through either name (REQ-TWIG-001), and
 * `@!` reaches the original through either name.
 */
final class TwigNamespaceTest extends KernelTestCase
{
    private const TEMPLATE = 'pdf/report.html.twig';

    public function testBothNamespacesResolveToTheBundleViews(): void
    {
        $twig     = $this->twig(null);
        $original = realpath(dirname(__DIR__, 3) . '/src/Resources/views/' . self::TEMPLATE);

        foreach (['@' . TwigNamespacePass::TWIG_NAMESPACE . '/', '@NowoReportKit/', '@!NowoReportKitBundle/', '@!NowoReportKit/'] as $prefix) {
            self::assertSame($original, realpath($twig->getLoader()->getSourceContext($prefix . self::TEMPLATE)->getPath()), $prefix);
        }
    }

    public function testAHostOverrideWinsThroughEitherNamespaceAndCanExtendTheOriginal(): void
    {
        $project = TestKernel::baseDir() . '/host-project';
        $fs      = new Filesystem();
        $fs->dumpFile($project . '/templates/bundles/NowoReportKitBundle/web/probe.html.twig', 'HOST {% block body %}{% endblock %}');
        $twig = $this->twig($project);

        // The same override file answers both names.
        self::assertSame('HOST ', $twig->render('@NowoReportKitBundle/web/probe.html.twig'));
        self::assertSame('HOST ', $twig->render('@NowoReportKit/web/probe.html.twig'));
        $override = realpath($project . '/templates/bundles/NowoReportKitBundle/web/probe.html.twig');
        self::assertSame($override, realpath($twig->getLoader()->getSourceContext('@NowoReportKitBundle/web/probe.html.twig')->getPath()));
        self::assertSame($override, realpath($twig->getLoader()->getSourceContext('@NowoReportKit/web/probe.html.twig')->getPath()));

        // An override of a real bundle template wins through both names; `@!` still reaches the bundle's own file.
        $fs->dumpFile($project . '/templates/bundles/NowoReportKitBundle/' . self::TEMPLATE, 'overridden');
        $twig     = $this->twig($project);
        $original = realpath(dirname(__DIR__, 3) . '/src/Resources/views/' . self::TEMPLATE);
        self::assertSame('overridden', $twig->render('@NowoReportKitBundle/' . self::TEMPLATE));
        self::assertSame('overridden', $twig->render('@NowoReportKit/' . self::TEMPLATE));
        self::assertSame($original, realpath($twig->getLoader()->getSourceContext('@!NowoReportKitBundle/' . self::TEMPLATE)->getPath()));
        self::assertSame($original, realpath($twig->getLoader()->getSourceContext('@!NowoReportKit/' . self::TEMPLATE)->getPath()));
    }

    public function testAnOverrideExtendsTheOriginalThroughEitherBangNamespace(): void
    {
        $project = TestKernel::baseDir() . '/host-project-extends';
        $fs      = new Filesystem();
        $fs->dumpFile($project . '/templates/bundles/NowoReportKitBundle/web/form.html.twig', "{% extends '@!NowoReportKitBundle/web/form.html.twig' %}");
        $twig = $this->twig($project);
        self::assertTrue($twig->getLoader()->exists('@NowoReportKitBundle/web/form.html.twig'));
        self::assertStringContainsString('@!NowoReportKitBundle/web/form.html.twig', $twig->getLoader()->getSourceContext('@NowoReportKit/web/form.html.twig')->getCode());

        $fs->dumpFile($project . '/templates/bundles/NowoReportKitBundle/web/form.html.twig', "{% extends '@!NowoReportKit/web/form.html.twig' %}");
        $twig = $this->twig($project);
        self::assertStringContainsString('@!NowoReportKit/web/form.html.twig', $twig->getLoader()->getSourceContext('@NowoReportKitBundle/web/form.html.twig')->getCode());
    }

    /**
     * Audit ZFQ-L1: an override under a custom `twig.default_path` applies through the new namespace too.
     */
    public function testAnOverrideUnderACustomDefaultPathAppliesThroughBothNamespaces(): void
    {
        $project = TestKernel::baseDir() . '/host-default-path';
        (new Filesystem())->dumpFile($project . '/views/bundles/NowoReportKitBundle/' . self::TEMPLATE, 'from default_path');
        $twig = $this->twig($project, ['default_path' => $project . '/views']);

        self::assertSame('from default_path', $twig->render('@NowoReportKitBundle/' . self::TEMPLATE));
        self::assertSame('from default_path', $twig->render('@NowoReportKit/' . self::TEMPLATE));
        $original = realpath(dirname(__DIR__, 3) . '/src/Resources/views/' . self::TEMPLATE);
        self::assertSame($original, realpath($twig->getLoader()->getSourceContext('@!NowoReportKitBundle/' . self::TEMPLATE)->getPath()));
    }

    /**
     * Audit ZFQ-L1: a host `twig.paths` entry for the old namespace applies through the new one, first as before.
     */
    public function testAHostTwigPathsEntryForTheOldNamespaceAppliesThroughBothNamespaces(): void
    {
        $project = TestKernel::baseDir() . '/host-paths';
        $fs      = new Filesystem();
        $fs->dumpFile($project . '/custom/' . self::TEMPLATE, 'from twig.paths');
        $fs->dumpFile($project . '/templates/bundles/NowoReportKitBundle/' . self::TEMPLATE, 'from templates/bundles');
        $twig = $this->twig($project, ['paths' => [$project . '/custom' => 'NowoReportKit']]);

        self::assertSame('from twig.paths', $twig->render('@NowoReportKit/' . self::TEMPLATE));
        self::assertSame('from twig.paths', $twig->render('@NowoReportKitBundle/' . self::TEMPLATE));
    }

    /**
     * @param array<string, mixed> $twigConfig
     */
    private function twig(?string $projectDir, array $twigConfig = []): Environment
    {
        $kernel = $this->bootKernel(['enabled' => true], projectDir: $projectDir, twigConfig: $twigConfig);
        $tests  = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $tests);
        $twig = $tests->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig;
    }
}
