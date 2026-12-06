<?php

namespace Backup\Helper\Storage;

abstract class AbstractStorage implements StorageInterface
{
    public const PROGRESS_INTERVAL_SECONDS = 1.0;
    public const TEST_FILE_PREFIX = '.backup-test-';

    protected string $path = '';

    public function __construct(array $config)
    {
        $this->path = $this->normalizePath((string)($config['path'] ?? ''));
    }

    public function upload(string $localFile, string $remoteName, ?callable $progress = null): int
    {
        if (!is_file($localFile) || !is_readable($localFile)) {
            throw new StorageException(sprintf(t('The local file is not readable: %s'), $localFile));
        }

        $total = (int)filesize($localFile);
        $report = $this->createProgressReporter($progress, $total);
        $remotePath = $this->buildRemotePath($remoteName);

        $this->ensureDirectory();
        $this->put($localFile, $remotePath, $report);
        $this->assertRemoteSize($remotePath, $total);

        if ($progress !== null) {
            $progress($total, $total);
        }

        return $total;
    }

    public function download(string $remoteName, string $localFile, ?callable $progress = null): int
    {
        $name = basename($remoteName);
        $remotePath = $this->buildRemotePath($name);
        $this->ensureDirectory();

        $total = (int)($this->getRemoteSize($remotePath) ?? 0);
        $report = $this->createProgressReporter($progress, $total);
        $tmpFile = $localFile . '.download';

        try {
            $this->get($remotePath, $tmpFile, $report);
            clearstatcache(true, $tmpFile);
            $size = is_file($tmpFile) ? (int)filesize($tmpFile) : 0;

            if ($size === 0) {
                throw new StorageException(sprintf(t('The file %s is empty in the storage.'), $name));
            }

            if ($total > 0 && $size !== $total) {
                throw new StorageException(sprintf(t('The downloaded file size mismatch: expected %d bytes, got %d.'), $total, $size));
            }

            if (!@rename($tmpFile, $localFile)) {
                throw new StorageException(sprintf(t('Failed to move the downloaded file to %s.'), $localFile));
            }
        } catch (\Throwable $e) {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }

            throw $e;
        }

        if ($progress !== null) {
            $progress($size, $size);
        }

        return $size;
    }

    public function listFiles(): array
    {
        $this->ensureDirectory();
        $files = [];

        foreach ($this->listDirectory() as $name => $meta) {
            if ($this->isBackupFile((string)$name)) {
                $files[] = [
                    'name' => (string)$name,
                    'size' => (int)($meta['size'] ?? 0),
                    'time' => (int)($meta['time'] ?? 0),
                ];
            }
        }

        return $files;
    }

    public function test(): array
    {
        $name = self::TEST_FILE_PREFIX . bin2hex(random_bytes(6));
        $localFile = $this->createTestFile();
        $uploaded = false;

        try {
            $this->ensureDirectory();
            $this->put($localFile, $this->buildRemotePath($name), $this->createProgressReporter(null, 0));
            $uploaded = true;
            $this->assertRemoteSize($this->buildRemotePath($name), (int)filesize($localFile));
            $this->delete($name);
            $uploaded = false;

            return ['ok' => true, 'message' => t('Connection and write access are OK.')];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            if ($uploaded) {
                try {
                    $this->delete($name);
                } catch (\Throwable $e) {
                    // The probe file is best-effort: the original result matters more
                }
            }

            if (is_file($localFile)) {
                unlink($localFile);
            }
        }
    }

    public function delete(string $name): void
    {
        $this->ensureDirectory();
        $this->remove($this->buildRemotePath(basename($name)));
    }

    protected function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = trim(preg_replace('#/+#', '/', $path), '/');

        return $path;
    }

    protected function buildRemotePath(string $name): string
    {
        return $this->path === '' ? $name : $this->path . '/' . $name;
    }

    protected function isBackupFile(string $name): bool
    {
        return str_ends_with($name, '.tar.gz') && !str_starts_with($name, '.');
    }

    protected function createProgressReporter(?callable $progress, int $total): ?callable
    {
        if ($progress === null) {
            return null;
        }

        $lastReportedAt = 0.0;

        return static function (int $sent) use ($progress, $total, &$lastReportedAt): void {
            $now = microtime(true);

            if ($sent < $total && $now - $lastReportedAt < self::PROGRESS_INTERVAL_SECONDS) {
                return;
            }

            $lastReportedAt = $now;
            $progress($sent, $total);
        };
    }

    protected function createTestFile(): string
    {
        $localFile = tempnam(sys_get_temp_dir(), 'backup-test-');

        if ($localFile === false || file_put_contents($localFile, 'backup storage test') === false) {
            throw new StorageException(t('Failed to create a temporary test file.'));
        }

        return $localFile;
    }

    protected function describe(\Throwable $e): string
    {
        $message = trim($e->getMessage());

        return $message === '' ? get_class($e) : $message;
    }

    protected function quiet(callable $callback): mixed
    {
        $level = error_reporting(0);
        set_error_handler(static fn(): bool => true);

        try {
            return $callback();
        } finally {
            restore_error_handler();
            error_reporting($level);
        }
    }

    protected function assertRemoteSize(string $remotePath, int $expected): void
    {
        $size = $this->getRemoteSize($remotePath);

        if ($size !== null && $size !== $expected) {
            $this->remove($remotePath);
            throw new StorageException(sprintf(t('The uploaded file size mismatch: expected %d bytes, got %d.'), $expected, $size));
        }
    }

    abstract protected function ensureDirectory(): void;

    abstract protected function put(string $localFile, string $remotePath, ?callable $report): void;

    abstract protected function get(string $remotePath, string $localFile, ?callable $report): void;

    abstract protected function getRemoteSize(string $remotePath): ?int;

    abstract protected function remove(string $remotePath): void;

    abstract protected function listDirectory(): array;
}
