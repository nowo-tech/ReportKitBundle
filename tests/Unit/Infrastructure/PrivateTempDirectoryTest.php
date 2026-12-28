<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\Tests\Unit\Infrastructure;

use Nowo\ReportKitBundle\Application\Export\RenderBudget;
use Nowo\ReportKitBundle\Application\Export\RenderLimits;
use Nowo\ReportKitBundle\Contract\Exception\ReportLimitExceededException;
use Nowo\ReportKitBundle\Contract\RenderedFile;
use Nowo\ReportKitBundle\Infrastructure\Filesystem\PrivateTempDirectory;
use Nowo\ReportKitBundle\Infrastructure\Rendering\XlsxReportRenderer;
use Nowo\ReportKitBundle\Tests\Fixtures\Rendering;
use Nowo\ReportKitBundle\Tests\Fixtures\RequiresOpenSpout;
use Nowo\ReportKitBundle\Tests\Fixtures\SampleReports;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Filesystem\Filesystem;

use function array_shift;
use function chmod;
use function chown;
use function dirname;
use function file_put_contents;
use function fileowner;
use function fileperms;
use function function_exists;
use function is_link;
use function mkdir;
use function posix_geteuid;
use function readlink;
use function scandir;
use function sprintf;
use function symlink;
use function sys_get_temp_dir;

/**
 * 0.4.0 (SiteBackup EN-I3 / REQ-SEC-004): exclusive leaves, owner-only modes, a checked base that fails closed,
 * cleanup in `finally`, nothing left behind in a long-lived worker.
 */
final class PrivateTempDirectoryTest extends TestCase
{
    use RequiresOpenSpout;

    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/nowo-report-kit-ptd';
        (new Filesystem())->remove($this->base);
        mkdir($this->base, 0700);
        chmod($this->base, 0700);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->base);
    }

    public function testDirectoriesAre0700AndFiles0600(): void
    {
        $temp = new PrivateTempDirectory($this->base . '/runs');
        $dir  = $temp->create();
        self::assertMatchesRegularExpression('#/' . PrivateTempDirectory::PREFIX . '[0-9a-f]{32}$#', $dir);
        self::assertSame(0700, fileperms($dir) & 07777);
        $file = $temp->createFile($dir, 'report.xlsx');
        self::assertSame($dir . '/report.xlsx', $file);
        self::assertSame(0600, fileperms($file) & 07777);
        self::assertSame(0700, fileperms($this->base . '/runs') & 07777, 'a missing configured base is created owner-only');
        $temp->discard($dir);
        self::assertSame(['.', '..'], scandir($this->base . '/runs'));
    }

    public function testAMissingNestedBaseIsCreated0700AndAnExistingParentKeepsItsMode(): void
    {
        mkdir($this->base . '/var', 0755);
        chmod($this->base . '/var', 0755);
        $base = $this->base . '/var/reports/tmp';
        $dir  = (new PrivateTempDirectory($base . '/'))->create();

        self::assertSame($base, dirname($dir));
        self::assertSame(0700, fileperms($this->base . '/var/reports') & 07777);
        self::assertSame(0700, fileperms($base) & 07777);
        self::assertSame(0755, fileperms($this->base . '/var') & 07777);
    }

    public function testAPlantedLeafIsNeverReusedTheNextNameIsTried(): void
    {
        $planted = $this->base . '/' . PrivateTempDirectory::PREFIX . 'planted';
        $link    = $this->base . '/' . PrivateTempDirectory::PREFIX . 'link';
        mkdir($planted, 0777);
        chmod($planted, 0777);
        file_put_contents($planted . '/spy', 'attacker');
        mkdir($this->base . '/elsewhere');
        symlink($this->base . '/elsewhere', $link);
        $names = ['planted', 'link', 'fresh'];
        $temp  = new PrivateTempDirectory($this->base, static function () use (&$names): string {
            return (string) array_shift($names);
        });

        $dir = $temp->create();

        self::assertSame($this->base . '/' . PrivateTempDirectory::PREFIX . 'fresh', $dir);
        self::assertSame(0777, fileperms($planted) & 07777, 'the planted directory is left alone');
        self::assertTrue(is_link($link));
        self::assertSame($this->base . '/elsewhere', readlink($link));
        self::assertSame(['.', '..'], scandir($this->base . '/elsewhere'));
    }

    public function testEveryNameTakenFailsClosed(): void
    {
        mkdir($this->base . '/' . PrivateTempDirectory::PREFIX . 'same');
        $temp = new PrivateTempDirectory($this->base, static fn (): string => 'same');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Cannot create a private temporary directory under "%s" (%d attempts).', $this->base, PrivateTempDirectory::ATTEMPTS));
        $temp->create();
    }

    public function testAnExistingFileOrSymlinkIsNeverOpened(): void
    {
        $temp = new PrivateTempDirectory($this->base);
        $dir  = $temp->create();
        file_put_contents($this->base . '/target', 'keep');
        symlink($this->base . '/target', $dir . '/report.xlsx');

        try {
            $temp->createFile($dir, 'report.xlsx');
            self::fail('a symlink was opened');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('Cannot create the private temporary file', $e->getMessage());
        }
        $temp->discard($dir);
        self::assertStringEqualsFile($this->base . '/target', 'keep');
    }

    public function testASymlinkedBaseIsRefused(): void
    {
        mkdir($this->base . '/real', 0700);
        symlink($this->base . '/real', $this->base . '/link');

        try {
            (new PrivateTempDirectory($this->base . '/link'))->create();
            self::fail('a symlinked base was used');
        } catch (RuntimeException $e) {
            self::assertSame(sprintf('The report temp directory base "%s" must not be a symbolic link.', $this->base . '/link'), $e->getMessage());
        }
        self::assertSame(['.', '..'], scandir($this->base . '/real'));

        // A dangling link is refused too, never created through.
        symlink($this->base . '/nowhere', $this->base . '/dangling');
        $this->expectExceptionMessage('must not be a symbolic link');
        (new PrivateTempDirectory($this->base . '/dangling'))->create();
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function unsafeModes(): iterable
    {
        yield 'world writable' => [0777];
        yield 'group writable' => [0770];
        yield 'world writable only' => [0703];
    }

    #[DataProvider('unsafeModes')]
    public function testAGroupOrWorldWritableBaseWithoutStickyBitIsRefused(int $mode): void
    {
        $shared = $this->base . '/shared';
        mkdir($shared);
        chmod($shared, $mode);

        try {
            (new PrivateTempDirectory($shared))->create();
            self::fail('an unsafe base was used');
        } catch (RuntimeException $e) {
            self::assertSame(sprintf('The report temp directory base "%s" is group or world writable without the sticky bit (mode %o).', $shared, $mode), $e->getMessage());
        }
        self::assertSame(['.', '..'], scandir($shared));
    }

    public function testAStickyWorldWritableBaseIsAccepted(): void
    {
        $sticky = $this->base . '/sticky';
        mkdir($sticky);
        chmod($sticky, 01777);

        $dir = (new PrivateTempDirectory($sticky))->create();
        self::assertSame(0700, fileperms($dir) & 07777);
    }

    public function testABaseOwnedByAnotherUserIsRefused(): void
    {
        if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) {
            self::markTestSkipped('only root can hand a fixture directory to another user.');
        }
        $foreign = $this->base . '/foreign';
        mkdir($foreign, 0700);
        chown($foreign, 65534);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('The report temp directory base "%s" must be owned by the user running PHP (or root).', $foreign));
        (new PrivateTempDirectory($foreign))->create();
    }

    /**
     * Audit ZFQ-L2: the owner rule does not depend on ext-posix. The seam stands for a base owned by another local user
     * (a sticky 1777 directory passes the mode check); the leaf is removed and the call refused.
     */
    public function testWithoutPosixAForeignBaseIsRefusedAfterTheLeafAndTheLeafRemoved(): void
    {
        $base  = $this->base;
        $owner = static fn (string $path): int|false => $path === $base ? 4242 : fileowner($path);

        try {
            (new PrivateTempDirectory($base, null, $owner))->create();
            self::fail('a foreign base was used');
        } catch (RuntimeException $e) {
            self::assertSame(sprintf('The report temp directory base "%s" must be owned by the user running PHP (or root).', $base), $e->getMessage());
        }
        self::assertSame(['.', '..'], scandir($base), 'the leaf is removed');
    }

    public function testARootOwnedBaseIsAcceptedByThePostMkdirCheck(): void
    {
        $base = $this->base;
        $dir  = (new PrivateTempDirectory($base, null, static fn (string $path): int|false => $path === $base ? 0 : fileowner($path)))->create();
        self::assertSame(0700, fileperms($dir) & 07777);
    }

    public function testTheDirectoryIsRemovedWhenTheRenderThrows(): void
    {
        self::requireOpenSpout();
        $clock  = new MockClock();
        $budget = new RenderBudget($clock, 1);
        $clock->sleep(2);
        $renderer = new XlsxReportRenderer(Rendering::translator(), new RenderLimits(), new PrivateTempDirectory($this->base));

        try {
            $renderer->render(SampleReports::long(5), $budget, RenderedFile::temporaryStream());
            self::fail('no limit');
        } catch (ReportLimitExceededException) {
        }
        self::assertSame(['.', '..'], scandir($this->base));
    }

    /**
     * REQ-RUNTIME-002: one instance kept alive, successes and failures interleaved, nothing left behind, no state.
     */
    public function testAWorkerLoopLeavesNothingBehind(): void
    {
        self::assertSame([], (new ReflectionClass(PrivateTempDirectory::class))->getStaticProperties());
        $temp = new PrivateTempDirectory($this->base);
        $seen = [];
        for ($i = 0; $i < 200; ++$i) {
            $dir = $temp->create();
            try {
                self::assertArrayNotHasKey($dir, $seen);
                $seen[$dir] = true;
                file_put_contents($temp->createFile($dir, 'report.xlsx'), 'request ' . $i);
                if ($i % 3 === 0) {
                    throw new RuntimeException('render failed');
                }
            } catch (RuntimeException) {
            } finally {
                $temp->discard($dir);
            }
            self::assertSame(['.', '..'], scandir($this->base), 'request ' . $i);
        }
    }
}
