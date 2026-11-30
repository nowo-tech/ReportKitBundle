<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\Infrastructure\Filesystem;

use Closure;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

use function array_reverse;
use function bin2hex;
use function chmod;
use function clearstatcache;
use function dirname;
use function fclose;
use function file_exists;
use function fileowner;
use function fileperms;
use function fopen;
use function function_exists;
use function is_dir;
use function is_link;
use function is_writable;
use function mkdir;
use function posix_geteuid;
use function random_bytes;
use function rmdir;
use function rtrim;
use function sprintf;
use function sys_get_temp_dir;
use function unlink;

use const DIRECTORY_SEPARATOR;

/**
 * A private directory (mode 0700, random name) for one render: Dompdf's chroot and temp dir, OpenSpout's temp folder.
 * Callers remove it in `finally` ({@see self::discard()}), whatever happens (fixes Beacon's XLSX temp-file leak in long-lived
 * workers).
 *
 * 0.4.0+ (SiteBackup EN-I3 rules, REQ-SEC-004): the leaf is created exclusively (a non-recursive `mkdir` that fails
 * when the name exists, 128-bit random suffix, a few attempts), so a pre-planted directory or symbolic link is never
 * reused; the base (`temp_dir`, or the system temp dir) is checked first and refused, fail closed, when it is a
 * symbolic link, owned by another user (root is accepted: `/tmp`), or group / world writable without the sticky bit.
 * The owner rule holds without ext-posix too (audit ZFQ-L2): right after the leaf `mkdir`, the leaf's owner is the
 * effective uid, and the leaf is removed and the call refused when the base is owned by neither that uid nor root.
 * The ancestors of the base are not checked: they must be trusted (only root or the PHP user can rename them).
 * A configured base that does not exist yet is created 0700. Files inside come from {@see self::createFile()}
 * (`fopen` mode `x`, 0600). No static state: safe in FrankenPHP worker mode.
 *
 * @internal
 */
final readonly class PrivateTempDirectory
{
    /** Name prefix of the directories. */
    public const PREFIX = 'nowo-report-kit-';

    /** Leaf names tried before giving up (a collision of 128 random bits only happens when someone plants names). */
    public const ATTEMPTS = 5;

    /**
     * @param string|null $baseDir parent directory (`temp_dir`); null = the system temp dir, read per call
     * @param (Closure(): string)|null $suffix leaf name suffix source (tests); null = 32 random hex characters
     * @param (Closure(string): (false|int))|null $fileOwner owner lookup of the post-`mkdir` check (tests); null = fileowner()
     */
    public function __construct(private ?string $baseDir = null, private ?Closure $suffix = null, private ?Closure $fileOwner = null)
    {
    }

    /**
     * Creates a fresh private directory and returns its path (no trailing slash). The caller removes it with
     * {@see self::discard()} in `finally`.
     *
     * @throws RuntimeException when the base is unsafe or no leaf could be created
     */
    public function create(): string
    {
        $base = $this->baseDir === null ? $this->checkBase(rtrim(sys_get_temp_dir(), '/\\')) : $this->ensureBase($this->baseDir);
        for ($i = 0; $i < self::ATTEMPTS; ++$i) {
            $dir = $base . '/' . self::PREFIX . ($this->suffix instanceof Closure ? ($this->suffix)() : bin2hex(random_bytes(16)));
            if (@mkdir($dir, 0700)) {
                $this->refuseAForeignBase($base, $dir);
                chmod($dir, 0700); // a umask that strips owner bits; process-wide umask() is never touched (threads)

                return $dir;
            }
        }

        throw new RuntimeException(sprintf('Cannot create a private temporary directory under "%s" (%d attempts).', $base, self::ATTEMPTS));
    }

    /**
     * Creates the empty file $dir/$name exclusively (`fopen` mode `x`: fails when the name exists, symbolic links
     * included) with mode 0600, and returns its path.
     *
     * @throws RuntimeException when the file exists or cannot be created
     */
    public function createFile(string $dir, string $name): string
    {
        $path   = $dir . '/' . $name;
        $handle = @fopen($path, 'x');
        if ($handle === false) {
            throw new RuntimeException(sprintf('Cannot create the private temporary file "%s" (it exists or the directory is not writable).', $path));
        }
        fclose($handle);
        chmod($path, 0600);

        return $path;
    }

    /**
     * Removes $dir and everything in it; symbolic links are removed, never followed.
     */
    public function discard(string $dir): void
    {
        if (is_link($dir) || !is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            /** @var SplFileInfo $item */
            $path = $item->getPathname();
            if ($item->isDir() && !is_link($path)) {
                @rmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    /**
     * The configured base: created 0700 (recursively; only the levels this call creates are tightened, an existing
     * parent keeps its mode) when it does not exist yet; a concurrent worker creating it at the same moment is fine.
     * Then {@see self::checkBase()}.
     */
    private function ensureBase(string $baseDir): string
    {
        $base = rtrim($baseDir, '/\\');
        if (!is_link($base) && !is_dir($base)) {
            $missing = [];
            for ($dir = $base, $previous = null; $dir !== $previous && !file_exists($dir) && !is_link($dir); $previous = $dir, $dir = dirname($dir)) {
                $missing[] = $dir;
            }
            if (@mkdir($base, 0700, true)) {
                foreach (array_reverse($missing) as $created) {
                    @chmod($created, 0700);
                }
            }
        }

        return $this->checkBase($base);
    }

    /**
     * The leaf was just created by this process, so its owner is the effective uid, with or without ext-posix: a base
     * owned by anyone else but root is refused and the leaf removed (audit ZFQ-L2; the sticky bit does not protect a
     * directory against its owner).
     */
    private function refuseAForeignBase(string $base, string $leaf): void
    {
        $owner     = $this->fileOwner ?? static fn (string $path): int|false => @fileowner($path);
        $baseOwner = $owner($base);
        if ($baseOwner !== 0 && $baseOwner !== $owner($leaf)) {
            @rmdir($leaf);

            throw new RuntimeException(sprintf('The report temp directory base "%s" must be owned by the user running PHP (or root).', $base));
        }
    }

    /**
     * Fail closed (EN-I3): not a symbolic link, a writable directory, owned by the process user (or root, as `/tmp`)
     * where POSIX is available, and not group / world writable unless sticky.
     */
    private function checkBase(string $base): string
    {
        clearstatcache(true, $base);
        if (is_link($base)) {
            throw new RuntimeException(sprintf('The report temp directory base "%s" must not be a symbolic link.', $base));
        }
        if (!is_dir($base) || !is_writable($base)) {
            throw new RuntimeException(sprintf('Cannot create a private temporary directory under "%s": missing or not writable.', $base));
        }
        if (function_exists('posix_geteuid')) {
            $owner = @fileowner($base);
            if ($owner !== posix_geteuid() && $owner !== 0) {
                // Only reachable when the suite runs as root (it chowns a fixture to nobody); CI runs unprivileged.
                throw new RuntimeException(sprintf('The report temp directory base "%s" must be owned by the user running PHP (or root).', $base)); // @codeCoverageIgnore
            }
        }
        $mode = (int) @fileperms($base);
        if (DIRECTORY_SEPARATOR === '/' && ($mode & 0022) !== 0 && ($mode & 01000) === 0) {
            throw new RuntimeException(sprintf('The report temp directory base "%s" is group or world writable without the sticky bit (mode %o).', $base, $mode & 07777));
        }

        return $base;
    }
}
