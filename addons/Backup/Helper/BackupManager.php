<?php

namespace Backup\Helper;

use Lime\Helper;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

class BackupManager extends Helper
{
    public const MANIFEST_VERSION = '1.2';
    public const MANIFEST_FILE = 'backup_manifest.json';
    public const DATABASE_DUMP_DIR = 'database_dump';
    public const SQLITE_MIN_VERSION_VACUUM_INTO = '3.27.0';

    protected const PART_CORE = 'cockpit';
    protected const PART_SITE = 'site';
    protected const PART_DATABASE = 'database';
    protected const PART_CODES = [
        'Core' => self::PART_CORE,
        'Site' => self::PART_SITE,
        'Database' => self::PART_DATABASE,
    ];

    public function generateBackupFileName(bool $automatic): string
    {
        return ($automatic ? 'auto_backup_' : 'backup_') . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(4)) . '.tar.gz';
    }

    public function createBackup(string $backupFile, array $settings, array &$warnings = []): bool
    {
        set_time_limit(0);

        $projectRoot = dirname($this->app->path('#root:'));
        $cockpitRoot = $this->app->path('#root:');
        $backupDir = dirname($backupFile);
        $activePaths = array_filter($settings['paths'], static fn($path) => $path['active']);

        if (!$this->app->module('backup')->hasSitePart()) {
            $activePaths = array_filter($activePaths, static fn($path) => $path['code'] !== 'Site');
        }

        if (empty($activePaths)) {
            throw new \Exception(t('No parts selected for inclusion in the backup.'));
        }

        $backupTempDir = $this->createTempDir();
        $tempSourceDir = $this->normalizePath($backupTempDir . DIRECTORY_SEPARATOR . 'source', false);
        $copiedPaths = [];

        try {
            $parts = array_values(array_map(static fn($part) => self::PART_CODES[$part['code']] ?? strtolower($part['code']), $activePaths));

            $exclusions = $this->prepareExclusions(
                $projectRoot,
                $backupDir,
                $settings['exclusions'],
                $backupTempDir
            );

            $this->createBackupManifest($tempSourceDir, $parts, $this->getManifestExclusions($settings['exclusions'], $backupDir));

            foreach ($activePaths as $part) {
                $this->copyBackupPartToTemp(
                    $tempSourceDir,
                    $part,
                    $projectRoot,
                    $cockpitRoot,
                    $exclusions,
                    $copiedPaths,
                    $backupTempDir,
                    $warnings
                );
            }

            $this->createTarGzArchive($backupFile, $tempSourceDir);
            $this->writeSidecar($backupFile, $tempSourceDir);

            return true;
        } finally {
            $this->app->helper('fs')->delete($backupTempDir);
        }
    }

    public function writeSidecar(string $backupFile, string $tempSourceDir): void
    {
        $this->writeManifest($backupFile, $this->readBackupManifest($tempSourceDir));
    }

    public function writeManifest(string $backupFile, array $manifest): void
    {
        $sidecarPath = $backupFile . '.json';

        if (file_put_contents($sidecarPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            throw new \Exception(sprintf(t('Failed to write backup manifest file to %s'), $sidecarPath));
        }
    }

    public function readArchiveManifestFast(string $archivePath): array
    {
        $nativeFile = $this->normalizePath($archivePath, false);

        if (!is_file($nativeFile)) {
            throw new \Exception(sprintf(t('The backup file was not found: %s'), $archivePath));
        }

        $stream = @fopen('phar://' . $nativeFile . '/backup_manifest.json', 'rb');

        if ($stream === false) {
            throw new \Exception(sprintf(t('Backup manifest file not found in the archive. Path: %s'), $nativeFile));
        }

        try {
            return json_decode(stream_get_contents($stream), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            fclose($stream);
        }
    }

    public function restoreBackup(string $filename, string $backupDir): array
    {
        set_time_limit(0);

        $cockpitRoot = $this->app->path('#root:');
        $projectRoot = dirname($cockpitRoot);
        $archivePath = $this->normalizePath($backupDir . DIRECTORY_SEPARATOR . basename($filename), false);
        $tempExtractDir = $this->createTempDir();
        $warnings = [];
        $restoreException = null;
        $rollbackFailed = false;
        $journal = [];

        $this->preloadRestoreDependencies();

        try {
            $extractedSourceDir = $this->extractArchive($archivePath, $tempExtractDir);
            $manifest = $this->readBackupManifest($extractedSourceDir);
            $parts = $this->getManifestParts($manifest);
            $protectedPaths = $this->getProtectedPaths($manifest, $backupDir, $parts);
            $stageOldDir = $this->normalizePath($tempExtractDir . DIRECTORY_SEPARATOR . 'old', false);

            if (in_array(self::PART_CORE, $parts, true)) {
                $currentCockpitRoot = $this->normalizePath($cockpitRoot, false);
                $extractedCockpitRoot = $this->normalizePath($extractedSourceDir . DIRECTORY_SEPARATOR . 'cockpit', false);
                $this->assertCockpitRootReplaceable($currentCockpitRoot, $protectedPaths);
                $this->replaceTree($extractedCockpitRoot, $currentCockpitRoot, $this->normalizePath($stageOldDir . DIRECTORY_SEPARATOR . self::PART_CORE, false), $protectedPaths, $journal);
            }

            if (in_array(self::PART_SITE, $parts, true)) {
                $this->replaceProjectRoot($extractedSourceDir, $projectRoot, $cockpitRoot, $protectedPaths, $this->normalizePath($stageOldDir . DIRECTORY_SEPARATOR . self::PART_SITE, false), $journal);
            }

            if (in_array(self::PART_DATABASE, $parts, true)) {
                $warning = $this->restoreDatabase($manifest, $extractedSourceDir);

                if ($warning !== null) {
                    $warnings[] = $warning;
                }
            }

            if (in_array(self::PART_CORE, $parts, true)) {
                $this->ensureRuntimeDirectories($this->normalizePath($cockpitRoot, false));
            }
        } catch (\Throwable $e) {
            $restoreException = new \Exception(sprintf(t('Failed to restore backup: %s'), $e->getMessage()), 0, $e);
            $problems = $this->rollbackTree($journal);

            if ($problems !== []) {
                $rollbackFailed = true;
                $restoreException = new \Exception($restoreException->getMessage() . "\n" . sprintf(t('Rollback failed: %s. The previous files are kept in "%s".'), implode('; ', $problems), $this->keepStagingFolder($stageOldDir, $filename)), 0, $restoreException);
            } elseif ($journal !== []) {
                $restoreException = new \Exception($restoreException->getMessage() . "\n" . t('Rollback complete: the previous state is back.'), 0, $restoreException);
            }
        }

        if ($restoreException === null && isset($stageOldDir)) {
            $leftovers = $this->discardMovedTree($stageOldDir);

            if ($leftovers !== []) {
                $warnings[] = sprintf(t('The previous files are still in use and could not be removed: %s. They stay in "%s" until the process holding them is stopped.'), implode(', ', array_slice($leftovers, 0, 5)) . (count($leftovers) > 5 ? ' …' : ''), $stageOldDir);
            }
        }

        if ($tempExtractDir && is_dir($tempExtractDir) && !$rollbackFailed) {
            try {
                $this->app->helper('fs')->delete($tempExtractDir);
            } catch (\Throwable $e) {
                $warnings[] = sprintf(t('Failed to remove temporary directory "%s": %s'), $tempExtractDir, $e->getMessage());
            }
        }

        if ($restoreException !== null) {
            throw $restoreException;
        }

        try {
            $this->app->helper('system')->flushCache();
        } catch (\Throwable $e) {
            $warnings[] = sprintf(t('Failed to flush the application cache after restore: %s'), $e->getMessage());
        }

        return $warnings;
    }

    protected function restoreDatabase(array $manifest, string $extractedSourceDir): ?string
    {
        $dbType = $manifest['database']['type'] ?? null;
        $dbDumpRelativePath = $manifest['paths']['database_dump_relative_path'] ?? self::DATABASE_DUMP_DIR;
        $extractedDbDumpPath = $this->normalizePath($extractedSourceDir . DIRECTORY_SEPARATOR . $dbDumpRelativePath, false);

        if (!is_dir($extractedDbDumpPath)) {
            return null;
        }

        if ($dbType === 'mongodb') {
            $dbDetails = $this->getMongoDBConnectionDetails();
            $dbName = (string)($manifest['database']['db_name'] ?? '');

            if ($dbName === '') {
                $dbName = $dbDetails['db_name'];
            }

            $this->restoreMongoDB($extractedDbDumpPath . DIRECTORY_SEPARATOR . 'db.archive', $dbDetails['dsn'], $dbName);

            return null;
        }

        if ($dbType !== 'mongolite') {
            throw new \Exception(sprintf(t('Unsupported database type in manifest for separate restore: %s'), $dbType));
        }

        $this->restoreMongolite($manifest, $extractedDbDumpPath);

        return null;
    }

    protected function restoreMongolite(array $manifest, string $extractedDbDumpPath): void
    {
        $storagePath = $this->getMongoliteStoragePath();
        $dumpFiles = $this->getMongoliteDumpFiles($manifest, $extractedDbDumpPath);

        if ($dumpFiles === []) {
            throw new \Exception(t('The database dump folder holds no files listed in the manifest.'));
        }

        $this->closeSQLiteConnections();

        $stageDir = $storagePath . DIRECTORY_SEPARATOR . '.restore-stage-' . bin2hex(random_bytes(4));
        $moved = [];
        $copied = [];

        if (!mkdir($stageDir, 0755) && !is_dir($stageDir)) {
            throw new \Exception(sprintf(t('Failed to create staging directory "%s".'), $stageDir));
        }

        try {
            foreach ($dumpFiles as $fileName) {
                foreach ([$fileName . '-wal', $fileName . '-shm', $fileName . '-journal'] as $staleFile) {
                    $stalePath = $storagePath . DIRECTORY_SEPARATOR . $staleFile;

                    if (is_file($stalePath) && !unlink($stalePath)) {
                        throw new \Exception(sprintf(t('Failed to remove stale SQLite file "%s".'), $stalePath));
                    }
                }

                $targetFile = $storagePath . DIRECTORY_SEPARATOR . $fileName;

                if (is_file($targetFile)) {
                    $stagedFile = $stageDir . DIRECTORY_SEPARATOR . $fileName;

                    if (!rename($targetFile, $stagedFile)) {
                        throw new \Exception(sprintf(t('Failed to move the live database file "%s" to the staging directory.'), $targetFile));
                    }

                    $moved[$fileName] = $stagedFile;
                }
            }

            foreach ($dumpFiles as $fileName) {
                $sourceFile = $extractedDbDumpPath . DIRECTORY_SEPARATOR . $fileName;

                if (!copy($sourceFile, $storagePath . DIRECTORY_SEPARATOR . $fileName)) {
                    $error = error_get_last();
                    throw new \Exception(sprintf(t('Failed to copy database dump file "%s" to "%s". PHP Error: %s'), $sourceFile, $storagePath . DIRECTORY_SEPARATOR . $fileName, $error['message'] ?? 'Unknown error'));
                }

                $copied[] = $fileName;
            }
        } catch (\Throwable $e) {
            foreach ($copied as $fileName) {
                @unlink($storagePath . DIRECTORY_SEPARATOR . $fileName);
            }

            foreach ($moved as $fileName => $stagedFile) {
                if (!rename($stagedFile, $storagePath . DIRECTORY_SEPARATOR . $fileName)) {
                    $rollBackError = error_get_last();
                    throw new \Exception(sprintf(t('The database restore failed and the live database file "%s" could not be put back from "%s". PHP Error: %s'), $fileName, $stagedFile, $rollBackError['message'] ?? 'Unknown error'), 0, $e);
                }
            }

            throw $e;
        } finally {
            foreach ($moved as $stagedFile) {
                @unlink($stagedFile);
            }

            @rmdir($stageDir);
        }
    }

    protected function getMongoliteDumpFiles(array $manifest, string $extractedDbDumpPath): array
    {
        $dbFiles = $manifest['database']['db_files'] ?? null;

        if (!is_array($dbFiles) || $dbFiles === []) {
            $dbFiles = array_values(array_filter([$manifest['database']['db_file'] ?? null], static fn($file) => is_string($file) && $file !== ''));
        }

        $dumpFiles = [];

        foreach ($dbFiles as $dbFile) {
            if (!is_string($dbFile) || $dbFile === '' || basename($dbFile) !== $dbFile) {
                continue;
            }

            if (is_file($extractedDbDumpPath . DIRECTORY_SEPARATOR . $dbFile)) {
                $dumpFiles[] = $dbFile;
            }
        }

        return $dumpFiles;
    }

    protected function closeSQLiteConnections(): void
    {
        $dataStorage = $this->app->dataStorage ?? null;

        if (!$dataStorage instanceof \MongoHybrid\Client || $dataStorage->type !== 'mongolite') {
            return;
        }

        $driver = $this->readObjectProperty($dataStorage, 'driver');
        $client = $driver ? $this->readObjectProperty($driver, 'client') : null;

        if (!$client instanceof \MongoLite\Client) {
            return;
        }

        if ($this->writeObjectProperty($client, 'databases', [])) {
            gc_collect_cycles();
        }
    }

    protected function readObjectProperty(object $object, string $property): mixed
    {
        try {
            return (new \ReflectionProperty($object, $property))->getValue($object);
        } catch (\ReflectionException $e) {
            return null;
        }
    }

    protected function writeObjectProperty(object $object, string $property, mixed $value): bool
    {
        try {
            (new \ReflectionProperty($object, $property))->setValue($object, $value);
            return true;
        } catch (\ReflectionException $e) {
            return false;
        }
    }

    protected function getManifestParts(array $manifest): array
    {
        $parts = $manifest['parts'] ?? null;

        if (
            !is_array($parts)
            || $parts === []
            || array_diff($parts, [self::PART_CORE, self::PART_SITE, self::PART_DATABASE]) !== []
        ) {
            throw new \Exception(sprintf(t('The backup manifest lists unknown parts: %s'), is_array($parts) ? implode(', ', $parts) : gettype($parts)));
        }

        return array_values($parts);
    }

    protected function getProtectedPaths(array $manifest, string $backupDir, array $parts): array
    {
        $paths = [
            $this->normalizePath($this->app->path('backup:'), false),
            $this->normalizePath($this->app->path('#tmp:'), false),
            $this->normalizePath($backupDir, false),
        ];

        $paths[] = $this->normalizePath($this->app->path('#storage:'), false) . DIRECTORY_SEPARATOR . 'data';

        if (!in_array(self::PART_SITE, $parts, true)) {
            $paths[] = $this->normalizePath($this->app->path('#storage:'), false) . DIRECTORY_SEPARATOR . 'uploads';
        }

        $cockpitRoot = $this->normalizePath($this->app->path('#root:'), false);
        $projectRoot = dirname($cockpitRoot);
        $cockpitStoragePath = $this->normalizePath($this->app->path('#storage:'), false);

        foreach ($manifest['excluded'] ?? [] as $exclusion) {
            if (!is_string($exclusion)) {
                continue;
            }
            $resolvedPath = $this->resolveExclusionPath($exclusion, $projectRoot, $cockpitRoot, $cockpitStoragePath);

            if ($resolvedPath !== null) {
                $paths[] = $resolvedPath;
            }
        }

        return $paths;
    }

    public function normalizePath(string $path, bool $trailingSlash = true): string
    {
        $normalizedPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

        if ($trailingSlash) {
            return rtrim($normalizedPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        }

        return rtrim($normalizedPath, DIRECTORY_SEPARATOR);
    }

    public static function isMongoToolPath(string $toolName, string $path): bool
    {
        $baseName = strtolower(basename(str_replace('\\', '/', trim($path))));

        return in_array($baseName, [$toolName, $toolName . '.exe'], true);
    }

    public static function assertMongoToolPath(string $toolName, string $path): void
    {
        if (!self::isMongoToolPath($toolName, $path)) {
            throw new \InvalidArgumentException(sprintf(t('The path "%s" must point to the "%s" utility.'), $path, $toolName));
        }
    }

    public function getMongoToolBinary(string $toolName, ?string $configuredPath = null): ?string
    {
        static $resolved = [];
        $cacheKey = $toolName . '|' . (string)$configuredPath;

        if (isset($resolved[$cacheKey])) {
            return $resolved[$cacheKey];
        }

        if ($configuredPath !== null && $configuredPath !== '' && self::isMongoToolPath($toolName, $configuredPath)) {
            $normalizedToolPath = $this->normalizePath($configuredPath, false);

            if (file_exists($normalizedToolPath) && is_executable($normalizedToolPath)) {
                return $resolved[$cacheKey] = $normalizedToolPath;
            }
        }

        if (!function_exists('shell_exec')) {
            return $resolved[$cacheKey] = null;
        }

        $systemEncoding = 'UTF-8';
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

        if ($isWindows) {
            $chcpOutput = @shell_exec('chcp 2>&1') ?? '';

            if (preg_match('/Active code page:\s*(\d+)/', $chcpOutput, $matches)) {
                $codePage = $matches[1];
                if ($codePage === '866') {
                    $systemEncoding = 'CP866';
                } elseif ($codePage === '1251') {
                    $systemEncoding = 'CP1251';
                }
            } else {
                $systemEncoding = 'CP866';
            }

            $rawPathOutput = shell_exec('where ' . escapeshellarg($toolName) . ' 2>&1') ?? '';
        } else {
            $rawPathOutput = shell_exec('command -v ' . escapeshellarg($toolName) . ' 2>&1') ?? '';
        }

        if (trim($rawPathOutput) === '') {
            return $resolved[$cacheKey] = null;
        }

        $pathOutput = mb_convert_encoding($rawPathOutput, 'UTF-8', $systemEncoding);

        if (
            str_contains(strtolower($pathOutput), 'not found') ||
            str_contains(strtolower($pathOutput), 'error') ||
            str_contains(strtolower($pathOutput), 'could not find')
        ) {
            return $resolved[$cacheKey] = null;
        }

        $foundPaths = array_filter(array_map('trim', explode("\n", $pathOutput)));

        foreach ($foundPaths as $foundPath) {
            $normalizedFoundPath = $this->normalizePath($foundPath, false);

            if (file_exists($normalizedFoundPath) && is_executable($normalizedFoundPath)) {
                return $resolved[$cacheKey] = $normalizedFoundPath;
            }
        }

        return $resolved[$cacheKey] = null;
    }

    public function cleanupStaleTempDirs(): array
    {
        $baseTempPath = $this->normalizePath($this->app->path('#tmp:'), false);
        $leftovers = [];

        if (!is_dir($baseTempPath)) {
            return $leftovers;
        }

        foreach (new \FilesystemIterator($baseTempPath, \FilesystemIterator::SKIP_DOTS) as $item) {
            if (!$item->isDir() || !str_starts_with($item->getFilename(), 'cockpit_backup_')) {
                continue;
            }

            foreach ($this->collectFiles($item->getPathname()) as $file) {
                if (!@unlink($file)) {
                    $leftovers[] = $file;
                }
            }

            if (!$this->removeEmptyTree($item->getPathname())) {
                $leftovers[] = $item->getPathname();
            }
        }

        return $leftovers;
    }

    protected function collectFiles(string $directory): array
    {
        $files = [];

        if (!is_dir($directory)) {
            return $files;
        }

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::LEAVES_ONLY) as $item) {
            $files[] = $item->getPathname();
        }

        return $files;
    }

    protected function removeEmptyTree(string $directory): bool
    {
        if ($this->isLinkItem($directory, realpath($directory))) {
            try {
                $this->deleteLink($directory);
            } catch (\Exception $e) {
                return false;
            }

            return true;
        }

        if (!is_dir($directory)) {
            return true;
        }

        $removed = true;

        foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $item) {
            if ($item->isDir() && !$this->removeEmptyTree($item->getPathname())) {
                $removed = false;
            }
        }

        if (!@rmdir($directory)) {
            return false;
        }

        return $removed;
    }

    protected function createTempDir(): string
    {
        $baseTempPath = $this->normalizePath($this->app->path('#tmp:'), false);
        $tempDir = $baseTempPath . DIRECTORY_SEPARATOR . uniqid('cockpit_backup_', true);

        if (!$this->app->helper('fs')->mkdir($tempDir)) {
            throw new \Exception(sprintf(t('Failed to create temporary backup directory: %s'), $tempDir));
        }

        $tempSourceDir = $tempDir . DIRECTORY_SEPARATOR . 'source';

        if (!$this->app->helper('fs')->mkdir($tempSourceDir)) {
            $this->app->helper('fs')->delete($tempDir);
            throw new \Exception(sprintf(t('Failed to create temporary source subdirectory: %s'), $tempSourceDir));
        }

        return $tempDir;
    }

    protected function prepareExclusions($projectRoot, $backupDir, $customExclusions = [], ?string $currentBackupTempDir = null): array
    {
        $cockpitRoot = $this->app->path('#root:');
        $cockpitStoragePath = $this->normalizePath($this->app->path('#storage:'), false);
        $cockpitTmpPath = $this->normalizePath($this->app->path('#tmp:'), false);
        $standardExclusions = [
            $cockpitTmpPath,
            $cockpitStoragePath . DIRECTORY_SEPARATOR . 'cache',
            $cockpitStoragePath . DIRECTORY_SEPARATOR . 'data',
            $this->normalizePath($backupDir, false),
        ];

        $finalExclusions = array_unique(array_merge($standardExclusions, $customExclusions));
        $absoluteExclusions = [];

        foreach ($finalExclusions as $exclusion) {
            $resolvedPath = $this->resolveExclusionPath($exclusion, $projectRoot, $cockpitRoot, $cockpitStoragePath);

            if ($resolvedPath) {
                $absoluteExclusions[] = strtolower($resolvedPath);
            }
        }

        if ($currentBackupTempDir) {
            $absoluteExclusions[] = strtolower($this->normalizePath($currentBackupTempDir, false));
        }

        return array_unique(array_filter($absoluteExclusions));
    }

    protected function getManifestExclusions(array $customExclusions, string $backupDir): array
    {
        $cockpitRoot = $this->normalizePath($this->app->path('#root:'), false);
        $storagePath = $this->normalizePath($this->app->path('#storage:'), false);
        $standardExclusions = [
            $this->getManifestRelativePath($this->normalizePath($this->app->path('#tmp:'), false), $cockpitRoot),
            $this->getManifestRelativePath($storagePath . DIRECTORY_SEPARATOR . 'cache', $cockpitRoot),
            $this->getManifestRelativePath($storagePath . DIRECTORY_SEPARATOR . 'data', $cockpitRoot),
            $this->getManifestRelativePath($this->normalizePath($backupDir, false), $cockpitRoot),
        ];

        return array_values(array_unique(array_merge($standardExclusions, $customExclusions)));
    }

    protected function getManifestRelativePath(string $path, string $cockpitRoot): string
    {
        if (strcasecmp($path, $cockpitRoot) === 0) {
            return self::PART_CORE;
        }

        if (strncasecmp($path, $cockpitRoot . DIRECTORY_SEPARATOR, strlen($cockpitRoot) + 1) === 0) {
            return self::PART_CORE . '/' . trim(str_replace(DIRECTORY_SEPARATOR, '/', substr($path, strlen($cockpitRoot))), '/');
        }

        return str_replace(DIRECTORY_SEPARATOR, '/', $path);
    }

    protected function copyRecursive(string $sourcePath, string $destinationPath, array $exclusions, array &$copiedPaths, ?string $currentBackupTempDir = null, array &$warnings = []): bool
    {
        $realSourcePath = realpath($sourcePath);

        if (!$realSourcePath) {
            throw new \Exception(sprintf(t('Source path not found or not accessible for recursive copy: %s'), $sourcePath));
        }

        $sourcePath = $realSourcePath;

        if (empty($destinationPath)) {
            throw new \Exception(sprintf(t('Internal error: Destination path for copy operation cannot be empty. Source: %s'), $sourcePath));
        }

        if ($this->isPathExcluded($sourcePath, $exclusions, $currentBackupTempDir)) {
            if (!in_array($sourcePath, $copiedPaths, true)) {
                $copiedPaths[] = $sourcePath;
            }

            return true;
        }

        if (in_array($sourcePath, $copiedPaths, true)) {
            return true;
        }

        $copiedPaths[] = $sourcePath;
        $nativeDestinationPath = $this->normalizePath($destinationPath, false);

        if (is_dir($sourcePath)) {
            if (!$this->app->helper('fs')->mkdir($nativeDestinationPath)) {
                throw new \Exception(sprintf(t('Failed to create destination directory "%s". Source: %s'), $nativeDestinationPath, $sourcePath));
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourcePath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $file) {
                $filePath = $file->getRealPath();

                if (!$filePath) {
                    $warnings[] = sprintf(t('Skipped an inaccessible item while copying "%s": %s'), $sourcePath, $file->getPathname());
                    continue;
                }

                if ($this->isPathExcluded($filePath, $exclusions, $currentBackupTempDir)) {
                    if (!in_array($filePath, $copiedPaths, true)) {
                        $copiedPaths[] = $filePath;
                    }

                    continue;
                }

                if (in_array($filePath, $copiedPaths, true)) {
                    continue;
                }

                $relativePath = substr($file->getPathname(), strlen($sourcePath) + 1);
                $fileDestination = $this->normalizePath($destinationPath . DIRECTORY_SEPARATOR . $relativePath, false);

                if (empty($fileDestination)) {
                    throw new \Exception(sprintf(t('Internal error: File destination path cannot be empty for file: %s'), $filePath));
                }

                if ($this->isLinkItem($file->getPathname(), $filePath)) {
                    if (!$this->copyRecursive($filePath, $fileDestination, $exclusions, $copiedPaths, $currentBackupTempDir, $warnings)) {
                        throw new \Exception(sprintf(t('Failed to copy link: %s'), $file->getPathname()));
                    }
                } else {
                    $copiedPaths[] = $filePath;

                    if ($file->isDir()) {
                        if (!$this->app->helper('fs')->mkdir($fileDestination)) {
                            throw new \Exception(sprintf(t('Failed to create sub-directory "%s". Source: %s'), $fileDestination, $filePath));
                        }
                    } elseif ($file->isFile()) {
                        if (!$this->copyRecursiveSafe($filePath, $fileDestination, false)) {
                            throw new \Exception(sprintf(t('Failed to copy file: %s'), $filePath));
                        }
                    }
                }
            }

            return true;
        }

        if (is_file($sourcePath)) {
            if (!$this->copyRecursiveSafe($sourcePath, $nativeDestinationPath, false)) {
                throw new \Exception(sprintf(t('Failed to copy single file: %s'), $sourcePath));
            }

            return true;
        }

        throw new \Exception(sprintf(t('Unsupported source type for copyRecursive: %s'), $sourcePath));
    }

    protected function createTarGzArchive(string $backupFile, string $sourceDir): bool
    {
        $nativeBackupFile = $this->normalizePath($backupFile, false);
        $nativeSourceDir = $this->normalizePath($sourceDir, false);

        if (!is_dir($nativeSourceDir)) {
            throw new \Exception(sprintf(t('Source directory for archiving not found: %s'), $nativeSourceDir));
        }

        $tmpTarFile = $nativeBackupFile . '.tmp.tar';
        $tmpTarGzFile = $nativeBackupFile . '.tmp.tar.gz';

        try {
            $phar = new PharData($tmpTarFile);
            $phar->buildFromIterator(
                new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($nativeSourceDir, FilesystemIterator::SKIP_DOTS)
                ),
                $nativeSourceDir
            );
            $phar->compress(\Phar::GZ);

            if (file_exists($tmpTarFile)) {
                unlink($tmpTarFile);
            }

            rename($tmpTarGzFile, $nativeBackupFile);

            if (!file_exists($nativeBackupFile)) {
                throw new \Exception(sprintf(t('Failed to create tar.gz archive: %s'), $nativeBackupFile));
            }

            return true;
        } catch (\Exception $e) {
            if (file_exists($tmpTarFile)) {
                unlink($tmpTarFile);
            }

            if (file_exists($tmpTarGzFile)) {
                unlink($tmpTarGzFile);
            }

            throw new \Exception(sprintf(t('Failed to create tar.gz archive: %s'), $e->getMessage()));
        }
    }

    protected function createBackupManifest(string $tempSourceDir, array $parts, array $exclusions): array
    {
        $defaultDsn = 'mongolite://' . $this->normalizePath($this->app->path('#storage:'), false) . DIRECTORY_SEPARATOR . 'data';
        $dsn = (string)$this->app->retrieve('database/server', $this->app->retrieve('datastore/server', $defaultDsn));
        $type = $this->app->dataStorage->type;
        $manifest = [
            'version' => self::MANIFEST_VERSION,
            'timestamp' => time(),
            'cockpit_version' => APP_VERSION,
            'parts' => $parts,
            'excluded' => array_values($exclusions),
            'database' => [
                'type' => $type,
                'dsn' => null,
                'db_name' => '',
                'db_file' => null,
                'db_files' => [],
            ],
            'paths' => [
                'project_root_relative_path' => null,
                'cockpit_root_relative_path' => self::PART_CORE,
                'database_dump_relative_path' => self::DATABASE_DUMP_DIR,
            ],
            'backup_tool_version' => 'Cockpit Backup Module v' . ($this->app->module('backup')->getInfo()['version'] ?? 'unknown'),
        ];

        if ($type === 'mongodb') {
            $dbConfig = $this->app->retrieve('database');
            $dbOptions = is_array($dbConfig) ? ($dbConfig['options'] ?? []) : [];
            $manifest['database']['dsn'] = self::maskDsnPassword($dsn);
            $manifest['database']['db_name'] = trim($dbOptions['db'] ?? 'app', '/');
        } elseif ($type === 'mongolite') {
            $manifest['database']['db_file'] = $this->getMongoliteFileName();
            $manifest['database']['db_files'] = $this->getMongoliteFiles();
        }

        $manifestFilePath = $this->normalizePath($tempSourceDir . DIRECTORY_SEPARATOR . self::MANIFEST_FILE, false);

        if (file_put_contents($manifestFilePath, json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            throw new \Exception(sprintf(t('Failed to write backup manifest file to %s'), $manifestFilePath));
        }

        return $manifest;
    }

    protected function getMongoliteFileName(): string
    {
        $dbConfig = $this->app->retrieve('database');
        $dbOptions = is_array($dbConfig) ? ($dbConfig['options'] ?? []) : [];
        $dbName = trim((string)($dbOptions['db'] ?? 'app'), '/\\');

        return $dbName . '.sqlite';
    }

    protected function copyBackupPartToTemp(
        string  $tempSourceDir,
        array   $part,
        string  $projectRoot,
        string  $cockpitRoot,
        array   $exclusions,
        array   &$copiedPaths,
        ?string $currentBackupTempDir = null,
        array   &$warnings = []
    ): void
    {
        if ($part['code'] === 'Database') {
            $this->backupMongoDB($tempSourceDir, $warnings);
        } elseif ($part['code'] === 'Core') {
            $this->copyCorePart($tempSourceDir, $cockpitRoot, $exclusions, $copiedPaths, $currentBackupTempDir, $warnings);
        } elseif ($part['code'] === 'Site') {
            $this->copySitePart($tempSourceDir, $projectRoot, $cockpitRoot, $exclusions, $copiedPaths, $currentBackupTempDir, $warnings);
        } else {
            throw new \Exception(sprintf(t('Unsupported backup part code: %s'), $part['code']));
        }
    }

    protected function copyRecursiveSafe(string $source, string $destination, bool $recursive = true): bool
    {
        $nativeSource = $this->normalizePath($source, false);
        $nativeDestination = $this->normalizePath($destination, false);

        if (!file_exists($nativeSource)) {
            throw new \Exception(sprintf(t('Source path not found for copy operation: %s'), $nativeSource));
        }

        if (is_file($nativeSource)) {
            $destDir = dirname($nativeDestination);

            if (!is_dir($destDir) && !$this->app->helper('fs')->mkdir($destDir)) {
                throw new \Exception(sprintf(t('Failed to create destination directory "%s" for file "%s".'), $destDir, $nativeDestination));
            }

            if (!@\copy($nativeSource, $nativeDestination)) {
                $error = error_get_last();
                throw new \Exception(sprintf(t('Failed to copy file from "%s" to "%s". PHP Error: %s'), $nativeSource, $nativeDestination, $error['message'] ?? 'Unknown error'));
            }

            return true;
        }

        if (is_dir($nativeSource) && $recursive) {
            if (!$this->app->helper('fs')->mkdir($nativeDestination)) {
                throw new \Exception(sprintf(t('Failed to create destination directory "%s" for source directory "%s".'), $nativeDestination, $nativeSource));
            }

            $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($nativeSource, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($items as $item) {
                $subPathName = $items->getSubPathName();
                $subSource = $nativeSource . DIRECTORY_SEPARATOR . $subPathName;
                $subDestination = $nativeDestination . DIRECTORY_SEPARATOR . $subPathName;

                if ($item->isDir()) {
                    if (!$this->app->helper('fs')->mkdir($subDestination)) {
                        throw new \Exception(sprintf(t('Failed to create subdirectory "%s" during recursive copy.'), $subDestination));
                    }
                } elseif ($item->isFile()) {
                    if (!@\copy($subSource, $subDestination)) {
                        $error = error_get_last();
                        throw new \Exception(sprintf(t('Failed to copy sub-file from "%s" to "%s". PHP Error: %s'), $subSource, $subDestination, $error['message'] ?? 'Unknown error'));
                    }
                }
            }

            return true;
        }

        throw new \Exception(sprintf(t('Unsupported source type for copyRecursiveSafe: %s'), $nativeSource));
    }

    protected function isPathExcluded(string $filePath, array $exclusions, ?string $currentBackupTempDir = null): bool
    {
        $normalizedFilePath = strtolower($this->normalizePath($filePath, false));

        if ($currentBackupTempDir) {
            $normalizedCurrentBackupTempDir = strtolower($this->normalizePath($currentBackupTempDir, false));

            if ($normalizedFilePath === $normalizedCurrentBackupTempDir || str_starts_with($normalizedFilePath, $normalizedCurrentBackupTempDir . DIRECTORY_SEPARATOR)) {
                return true;
            }
        }

        foreach ($exclusions as $ex) {
            $normalizedExclusion = strtolower($this->normalizePath($ex, false));

            if ($normalizedFilePath === $normalizedExclusion || str_starts_with($normalizedFilePath, $normalizedExclusion . DIRECTORY_SEPARATOR)) {
                return true;
            }
        }

        return false;
    }

    protected function resolveExclusionPath(string $exclusion, string $projectRoot, string $cockpitRoot, string $cockpitStoragePath): ?string
    {
        $trimmed = trim($exclusion);

        if ($trimmed === '') {
            return null;
        }

        if ($this->app->isAbsolutePath(str_replace('\\', '/', $trimmed))) {
            return $this->normalizePath($trimmed, false);
        }

        $sanitized = trim(str_replace(['\\', '/'], '/', $trimmed), " \t\n\r\0\x0B/");

        if ($sanitized === '') {
            return null;
        }

        if ($sanitized === 'cockpit' || str_starts_with($sanitized, 'cockpit/')) {
            return $this->joinPath($cockpitRoot, substr($sanitized, strlen('cockpit')));
        }

        if ($sanitized === 'storage' || str_starts_with($sanitized, 'storage/')) {
            return $this->joinPath($cockpitStoragePath, substr($sanitized, strlen('storage')));
        }

        return $this->joinPath($projectRoot, $sanitized);
    }

    protected function joinPath(string $base, string $relative): string
    {
        return $this->normalizePath(rtrim($base, '/\\') . '/' . ltrim($relative, '/'), false);
    }

    protected function extractArchive(string $archivePath, string $destinationDir): string
    {
        $nativeFile = $this->normalizePath($archivePath, false);
        $nativeTempExtractDir = $this->normalizePath($destinationDir, false);
        $nativeTempSourceDir = $nativeTempExtractDir . DIRECTORY_SEPARATOR . 'source';

        if (!file_exists($nativeFile)) {
            throw new \Exception(sprintf(t('The backup file was not found: %s'), $archivePath));
        }

        $phar = new PharData($nativeFile);
        $phar->extractTo($nativeTempSourceDir, null, true);

        return $nativeTempSourceDir;
    }

    protected function readBackupManifest(string $extractedSourceDir): array
    {
        $manifestFilePath = $this->normalizePath($extractedSourceDir . DIRECTORY_SEPARATOR . 'backup_manifest.json', false);

        if (!file_exists($manifestFilePath)) {
            throw new \Exception(sprintf(t('Backup manifest file not found in the archive. Path: %s'), $manifestFilePath));
        }

        return json_decode(file_get_contents($manifestFilePath), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function getMongoDBConnectionDetails(): array
    {
        $dbConfig = $this->app->retrieve('database');
        $dsn = $dbConfig['server'] ?? null;

        if (empty($dsn)) {
            $dsn = $this->app->retrieve('datastore/server', 'mongodb://localhost:27017');
        }

        $dbOptions = is_array($dbConfig) ? ($dbConfig['options'] ?? []) : [];
        $dbName = trim($dbOptions['db'] ?? 'app', '/');

        if (empty($dsn) || empty($dbName)) {
            throw new \Exception(t('MongoDB DSN or database name not configured for backup.'));
        }

        return ['dsn' => $dsn, 'db_name' => $dbName];
    }

    public static function maskDsnPassword(string $dsn): string
    {
        $schemeEnd = strpos($dsn, '://');

        if ($schemeEnd === false) {
            return $dsn;
        }

        $authorityStart = $schemeEnd + 3;
        $authorityEnd = strcspn($dsn, '/?#', $authorityStart);
        $authority = substr($dsn, $authorityStart, $authorityEnd);
        $at = strrpos($authority, '@');

        if ($at === false) {
            return $dsn;
        }

        $userInfo = substr($authority, 0, $at);
        $colon = strpos($userInfo, ':');

        if ($colon === false) {
            return $dsn;
        }

        $masked = substr($userInfo, 0, $colon + 1) . '***' . substr($authority, $at);

        return substr($dsn, 0, $authorityStart) . $masked . substr($dsn, $authorityStart + $authorityEnd);
    }

    protected function executeMongoDumpCommand(string $dsn, string $dbName, string $dumpFile): void
    {
        $mongodumpPath = $this->getMongoToolBinary('mongodump', $this->getMongoToolSetting('mongodumpPath'));

        if (!$mongodumpPath) {
            throw new \Exception(t('MongoDB dump utility is not available or configured.'));
        }

        $result = $this->executeMongoTool([
            $mongodumpPath,
            '--uri=' . $dsn,
            '--db=' . $dbName,
            '--archive=' . $dumpFile,
            '--gzip',
            '--quiet',
        ]);

        if ($result['exit_code'] !== 0 || !is_file($dumpFile) || filesize($dumpFile) === 0) {
            $errorMessage = t('Failed to create MongoDB backup. Please ensure mongodump utility is installed and accessible.');

            if ($result['output'] !== '') {
                $errorMessage .= sprintf(t(' Error output: %s'), $result['output']);
            } else {
                $errorMessage .= t(' No output from mongodump command.');
            }

            throw new \Exception($errorMessage);
        }
    }

    protected function executeMongoTool(array $arguments): array
    {
        if (!function_exists('proc_open')) {
            throw new \Exception(t('proc_open function is disabled. MongoDB operations are not possible.'));
        }

        $outputFile = $this->app->path('#tmp:') . uniqid('mongo_tool_', true) . '.log';
        $errorFile = $outputFile . '.err';
        $process = proc_open($arguments, [
            0 => ['pipe', 'r'],
            1 => ['file', $outputFile, 'a'],
            2 => ['file', $errorFile, 'a'],
        ], $pipes);

        if (!is_resource($process)) {
            throw new \Exception(t('Failed to start MongoDB tool process.'));
        }

        fclose($pipes[0]);
        $exitCode = proc_close($process);
        $output = '';

        foreach ([$outputFile, $errorFile] as $file) {
            if (is_file($file)) {
                $output .= file_get_contents($file) . "\n";
                unlink($file);
            }
        }

        return [
            'exit_code' => $exitCode,
            'output' => trim($output),
        ];
    }

    protected function getMongoToolSetting(string $name): ?string
    {
        $value = $this->app->module('backup')->getSettings()[$name] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    protected function backupMongoDB(string $backupTempDir, array &$warnings = []): void
    {
        if ($this->app->dataStorage->type === 'mongolite') {
            $this->backupMongolite($backupTempDir, $warnings);
            return;
        }

        if ($this->app->dataStorage->type !== 'mongodb') {
            throw new \Exception(sprintf(t('Unsupported database type for separate backup: %s'), $this->app->dataStorage->type));
        }

        $dbDetails = $this->getMongoDBConnectionDetails();
        $dbDumpDir = $this->normalizePath($backupTempDir . DIRECTORY_SEPARATOR . self::DATABASE_DUMP_DIR, false);

        if (!$this->app->helper('fs')->mkdir($dbDumpDir)) {
            throw new \Exception(sprintf(t('Failed to create database dump directory: %s'), $dbDumpDir));
        }

        $dumpFile = $dbDumpDir . DIRECTORY_SEPARATOR . 'db.archive';
        $this->executeMongoDumpCommand($dbDetails['dsn'], $dbDetails['db_name'], $dumpFile);
    }

    protected function backupMongolite(string $backupTempDir, array &$warnings = []): void
    {
        $dbDumpDir = $this->normalizePath($backupTempDir . DIRECTORY_SEPARATOR . self::DATABASE_DUMP_DIR, false);

        if (!$this->app->helper('fs')->mkdir($dbDumpDir)) {
            throw new \Exception(sprintf(t('Failed to create database dump directory: %s'), $dbDumpDir));
        }

        $dbFile = $this->getMongoliteStoragePath() . DIRECTORY_SEPARATOR . $this->getMongoliteFileName();

        if (!is_file($dbFile)) {
            throw new \Exception(sprintf(t('SQLite database file not found: %s'), $dbFile));
        }

        foreach ($this->getMongoliteFiles() as $dbFileName) {
            $sourceFile = $this->getMongoliteStoragePath() . DIRECTORY_SEPARATOR . $dbFileName;
            $targetFile = $dbDumpDir . DIRECTORY_SEPARATOR . $dbFileName;

            if ($this->vacuumInto($sourceFile, $targetFile)) {
                continue;
            }

            $warnings[] = sprintf(t('The database "%s" was copied without VACUUM INTO: the copy may be inconsistent if the database was in use.'), $dbFileName);

            if (!copy($sourceFile, $targetFile)) {
                $error = error_get_last();
                throw new \Exception(sprintf(t('Failed to copy SQLite database file "%s". PHP Error: %s'), $sourceFile, $error['message'] ?? 'Unknown error'));
            }
        }
    }

    protected function getMongoliteFiles(): array
    {
        $files = [];

        foreach (new \DirectoryIterator($this->getMongoliteStoragePath()) as $item) {
            if ($item->isDot() || !$item->isFile() || strtolower($item->getExtension()) !== 'sqlite') {
                continue;
            }

            $fileName = $item->getBasename();

            if (preg_match('/\.memory\./i', $fileName) !== 1) {
                $files[] = $fileName;
            }
        }

        sort($files);

        return $files;
    }

    protected function getMongoliteStoragePath(): string
    {
        $defaultDsn = 'mongolite://' . $this->normalizePath($this->app->path('#storage:'), false) . DIRECTORY_SEPARATOR . 'data';
        $dsn = (string)$this->app->retrieve('database/server', $this->app->retrieve('datastore/server', $defaultDsn));

        return $this->normalizePath(rtrim(str_replace('mongolite://', '', $dsn), '/\\'), false);
    }

    protected function vacuumInto(string $dbFile, string $targetFile): bool
    {
        $sqliteVersion = (new \PDO('sqlite::memory:'))->getAttribute(\PDO::ATTR_SERVER_VERSION);

        if (version_compare($sqliteVersion, self::SQLITE_MIN_VERSION_VACUUM_INTO, '<')) {
            return false;
        }

        if (is_file($targetFile) && !unlink($targetFile)) {
            return false;
        }

        try {
            $pdo = new \PDO('sqlite:' . $dbFile, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $pdo->exec('VACUUM INTO ' . $pdo->quote($targetFile));
        } catch (\PDOException $e) {
            return false;
        }

        return is_file($targetFile) && filesize($targetFile) > 0;
    }

    protected function copyCorePart(string $tempSourceDir, string $cockpitRoot, array $exclusions, array &$copiedPaths, ?string $currentBackupTempDir = null, array &$warnings = []): void
    {
        $sourcePath = $cockpitRoot;
        $destinationPathInTemp = $this->normalizePath($tempSourceDir . DIRECTORY_SEPARATOR . 'cockpit', false);

        if (!$this->copyRecursive(
            $sourcePath,
            $destinationPathInTemp,
            $exclusions,
            $copiedPaths,
            $currentBackupTempDir,
            $warnings
        )) {
            throw new \Exception(sprintf(t('Failed to copy Core part files. Source: %s'), $sourcePath));
        }
    }

    protected function copySitePart(string $tempSourceDir, string $projectRoot, string $cockpitRoot, array $exclusions, array &$copiedPaths, ?string $currentBackupTempDir = null, array &$warnings = []): void
    {
        $sourcePath = $this->normalizePath($projectRoot, false);
        $destinationPathInTemp = $this->normalizePath($tempSourceDir, false);

        if (!is_dir($sourcePath)) {
            throw new \Exception(sprintf(t('Source directory for "Site" backup part not found: %s'), $sourcePath));
        }

        $iterator = new \DirectoryIterator($sourcePath);

        foreach ($iterator as $item) {
            if ($item->isDot()) {
                continue;
            }

            if ($item->getBasename() === basename($cockpitRoot)) {
                if (!in_array($item->getRealPath(), $copiedPaths, true)) {
                    $copiedPaths[] = $item->getRealPath();
                }

                continue;
            }

            $destForRecursive = $this->normalizePath($destinationPathInTemp . DIRECTORY_SEPARATOR . $item->getBasename(), false);

            if (!$this->copyRecursive(
                $item->getRealPath(),
                $destForRecursive,
                $exclusions,
                $copiedPaths,
                $currentBackupTempDir,
                $warnings
            )) {
                throw new \Exception(sprintf(t('Failed to copy Site part file: %s'), $item->getRealPath()));
            }
        }
    }

    protected function preloadRestoreDependencies(): void
    {
        $this->app->helper('fs');
        $this->app->helper('system');
        $this->app->helper('i18n');
    }

    protected function assertCockpitRootReplaceable(string $cockpitRoot, array $protectedPaths): void
    {
        $lowerProtectedPaths = array_map(static fn($path) => strtolower($path), $protectedPaths);
        $lockedPaths = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cockpitRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $itemPath = $this->normalizePath($item->getPathname(), false);
            $itemRealPath = $item->getRealPath();

            if ($itemRealPath === false || $item->isDir()) {
                continue;
            }

            if (
                $this->isTreeItemProtected($itemPath, $itemRealPath, $lowerProtectedPaths, false)
                || $this->isLinkItem($itemPath, $this->normalizePath($itemRealPath, false))
            ) {
                continue;
            }

            $isReplaceable = is_writable($itemRealPath) && $this->isFileReplaceable($itemRealPath);

            if (!$isReplaceable) {
                $lockedPaths[] = $this->normalizePath($itemRealPath, false);
            }
        }

        if ($lockedPaths !== []) {
            throw new \Exception(sprintf(
                t('The core files cannot be replaced: they are read-only or in use by another process (stop the queue worker and try again). Restore was not started. Files: %s'),
                implode(', ', array_slice($lockedPaths, 0, 5)) . (count($lockedPaths) > 5 ? ' …' : '')
            ));
        }
    }

    protected function isFileReplaceable(string $path): bool
    {
        $handle = @fopen($path, 'r+b');

        if ($handle === false) {
            return false;
        }

        fclose($handle);

        return true;
    }

    protected function isLinkItem(string $pathname, $realPath): bool
    {
        if ($realPath === false || $realPath === null) {
            return false;
        }

        return strcasecmp($this->normalizePath($pathname), $this->normalizePath($realPath)) !== 0;
    }

    protected function deleteLink(string $pathname): void
    {
        $removed = DIRECTORY_SEPARATOR === '\\'
            ? (@rmdir($pathname) || @unlink($pathname))
            : @unlink($pathname);

        if (!$removed) {
            $error = error_get_last();
            throw new \Exception(sprintf('deleteLink("%s"): %s', $pathname, $error['message'] ?? 'unknown error'));
        }
    }

    protected function replaceTree(string $extracted, string $live, string $stageOldDir, array $protectedPaths, array &$journal): void
    {
        if (!is_dir($extracted)) {
            return;
        }

        $lowerProtectedPaths = $this->lowerProtectedPaths($protectedPaths);

        $this->moveTreeAside($this->normalizePath($live, false), $stageOldDir, $lowerProtectedPaths, $journal);

        foreach (new \DirectoryIterator($extracted) as $item) {
            if (!$item->isDot()) {
                $this->copyTracked($item->getRealPath(), $this->normalizePath($live, false) . DIRECTORY_SEPARATOR . $item->getFilename(), $lowerProtectedPaths, $journal);
            }
        }

        $extractedUploads = $this->normalizePath($extracted . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads', false);
        $currentUploads = $this->normalizePath($live, false) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads';

        if (is_dir($extractedUploads) && $this->isTargetPathProtected($currentUploads, $lowerProtectedPaths, true)) {
            $this->mergeUploads($extractedUploads, $currentUploads, $stageOldDir, $journal);
        }
    }

    protected function mergeUploads(string $extractedUploads, string $currentUploads, string $stageOldDir, array &$journal): void
    {
        $stageUploads = $this->normalizePath($stageOldDir . DIRECTORY_SEPARATOR . 'uploads', false);

        foreach (new RecursiveIteratorIterator(
                     new RecursiveDirectoryIterator($extractedUploads, FilesystemIterator::SKIP_DOTS),
                     RecursiveIteratorIterator::SELF_FIRST
                 ) as $item) {
            $relativePath = substr($this->normalizePath($item->getPathname(), false), strlen($extractedUploads) + 1);
            $targetPath = $this->normalizePath($currentUploads . DIRECTORY_SEPARATOR . $relativePath, false);

            if ($item->isDir()) {
                if (!is_dir($targetPath)) {
                    if (!$this->app->helper('fs')->mkdir($targetPath)) {
                        throw new \Exception(sprintf(t('Failed to create directory "%s" during uploads restore.'), $targetPath));
                    }

                    $journal[] = ['uploadDir', $targetPath];
                }

                continue;
            }

            if (!$item->isFile()) {
                continue;
            }

            if (is_file($targetPath)) {
                $backupCopy = $this->normalizePath($stageUploads . DIRECTORY_SEPARATOR . $relativePath, false);

                if (!is_dir(dirname($backupCopy)) && !$this->app->helper('fs')->mkdir(dirname($backupCopy))) {
                    throw new \Exception(sprintf(t('Failed to create staging directory "%s".'), dirname($backupCopy)));
                }

                $this->copyFile($targetPath, $backupCopy);
                $journal[] = ['overwritten', $targetPath, $backupCopy];
            } else {
                $journal[] = ['created', $targetPath];
            }

            $this->copyFile($item->getRealPath(), $targetPath);
        }
    }

    protected function replaceProjectRoot(string $extractedProjectRootFiles, string $currentProjectRoot, string $cockpitRoot, array $protectedPaths, string $stageOldDir, array &$journal): void
    {
        $nativeProjectRoot = $this->normalizePath($currentProjectRoot, false);
        $lowerProtectedPaths = $this->lowerProtectedPaths($protectedPaths);
        $lowerProtectedPaths[] = strtolower($this->normalizePath((string)realpath($cockpitRoot), false));

        foreach (new \DirectoryIterator($nativeProjectRoot) as $item) {
            if ($item->isDot()) {
                continue;
            }

            $itemPathname = $this->normalizePath($item->getPathname(), false);
            $itemRealPath = $this->normalizePath((string)$item->getRealPath(), false);

            if ($this->isTreeItemProtected($itemRealPath, $itemRealPath, $lowerProtectedPaths, $item->isDir())) {
                continue;
            }

            $this->moveAside($itemPathname, $stageOldDir . DIRECTORY_SEPARATOR . $item->getFilename(), $journal, 'Failed to move the current project item "%s" aside.');
        }

        foreach (new \DirectoryIterator($extractedProjectRootFiles) as $item) {
            $basename = $item->getBasename();

            if ($item->isDot() || $basename === self::PART_CORE || $basename === self::DATABASE_DUMP_DIR || $basename === self::MANIFEST_FILE) {
                continue;
            }

            $this->copyTracked($item->getRealPath(), $nativeProjectRoot . DIRECTORY_SEPARATOR . $basename, $lowerProtectedPaths, $journal);
        }
    }

    protected function lowerProtectedPaths(array $protectedPaths): array
    {
        return array_values(array_unique(array_map(fn($path) => strtolower($this->normalizePath((string)realpath($path) ?: $path, false)), $protectedPaths)));
    }

    protected function moveTreeAside(string $live, string $stageOldDir, array $lowerProtectedPaths, array &$journal): void
    {
        foreach (new \DirectoryIterator($live) as $item) {
            if ($item->isDot()) {
                continue;
            }

            $itemPathname = $this->normalizePath($item->getPathname(), false);
            $itemRealPath = $this->normalizePath((string)$item->getRealPath(), false);

            if ($this->isTreeItemProtected($itemPathname, $itemRealPath, $lowerProtectedPaths, $item->isDir())) {
                continue;
            }

            if ($this->isLinkItem($itemPathname, $itemRealPath)) {
                $this->moveAside($itemPathname, $stageOldDir . DIRECTORY_SEPARATOR . $item->getFilename(), $journal);
                continue;
            }

            $oldCopy = $stageOldDir . DIRECTORY_SEPARATOR . $item->getFilename();

            if ($item->isDir() && $this->containsProtectedPath($itemPathname, $lowerProtectedPaths)) {
                if (!$this->app->helper('fs')->mkdir($oldCopy)) {
                    throw new \Exception(sprintf(t('Failed to create staging directory "%s".'), $oldCopy));
                }

                $this->moveTreeAside($itemPathname, $oldCopy, $lowerProtectedPaths, $journal);
                continue;
            }

            $this->moveAside($itemPathname, $oldCopy, $journal);
        }
    }

    protected function containsProtectedPath(string $directory, array $lowerProtectedPaths): bool
    {
        $candidate = strtolower($this->normalizePath($directory, false)) . DIRECTORY_SEPARATOR;

        foreach ($lowerProtectedPaths as $protectedPath) {
            if (str_starts_with($protectedPath, $candidate)) {
                return true;
            }
        }

        return false;
    }

    protected function moveAside(string $path, string $oldCopy, array &$journal, string $failureMessage = 'Failed to move "%s" aside. The file is probably in use by another process (a running queue worker): stop it and retry.'): void
    {
        $oldCopyParent = dirname($oldCopy);

        if (!is_dir($oldCopyParent) && !@mkdir($oldCopyParent, 0755, true) && !is_dir($oldCopyParent)) {
            throw new \Exception(sprintf(t('Failed to create staging directory "%s".'), $oldCopyParent));
        }

        if (!@rename($path, $oldCopy)) {
            $error = error_get_last();

            throw new \Exception(sprintf(t($failureMessage), $path) . ($error ? ' [' . $error['message'] . ']' : ''));
        }

        $journal[] = ['moved', $path, $oldCopy];
    }

    protected function copyTracked(string $source, string $destination, array $lowerProtectedPaths, array &$journal): void
    {
        $destination = $this->normalizePath($destination, false);

        if ($this->isTargetPathProtected($destination, $lowerProtectedPaths, is_dir($source))) {
            return;
        }

        if (is_dir($source)) {
            $existed = is_dir($destination);

            if (!$existed && !$this->app->helper('fs')->mkdir($destination)) {
                throw new \Exception(sprintf(t('Failed to create directory "%s" during restore.'), $destination));
            }

            if (!$existed) {
                $journal[] = ['created', $destination];
            }

            foreach (new \DirectoryIterator($source) as $item) {
                if (!$item->isDot()) {
                    $this->copyTracked($item->getRealPath(), $destination . DIRECTORY_SEPARATOR . $item->getFilename(), $lowerProtectedPaths, $journal);
                }
            }

            return;
        }

        if (is_file($source)) {
            $this->copyFile($source, $destination);
            $journal[] = ['created', $destination];

            return;
        }

        throw new \Exception(sprintf(t('Unsupported source type for restore: %s'), $source));
    }

    protected function rollbackTree(array $journal): array
    {
        $problems = [];

        foreach (array_reverse($journal) as $entry) {
            $kind = $entry[0];
            $path = $entry[1];
            $oldCopy = $entry[2] ?? null;

            try {
                if ($kind === 'created') {
                    if (is_file($path) || is_link($path)) {
                        if (!@unlink($path) && file_exists($path)) {
                            throw new \Exception(sprintf('unlink("%s")', $path));
                        }
                    } elseif (file_exists($path)) {
                        $this->removeCreatedTree($path);
                    }
                } elseif ($kind === 'overwritten') {
                    if ($oldCopy === null || !is_file($oldCopy) || !copy($oldCopy, $path)) {
                        throw new \Exception(sprintf('copy("%s", "%s")', $oldCopy ?? '-', $path));
                    }
                } elseif ($kind === 'uploadDir') {
                    if (is_dir($path) && !@rmdir($path) && count(scandir($path)) <= 2) {
                        throw new \Exception(sprintf('rmdir("%s")', $path));
                    }
                } elseif ($oldCopy === null || !@rename($oldCopy, $path)) {
                    throw new \Exception(sprintf('rename("%s", "%s")', $oldCopy ?? '-', $path));
                }
            } catch (\Exception $e) {
                $problems[] = $e->getMessage();
            }
        }

        return $problems;
    }

    protected function removeCreatedTree(string $path): void
    {
        if ($this->isLinkItem($path, realpath($path))) {
            $this->deleteLink($path);

            return;
        }

        if (is_dir($path)) {
            foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $item) {
                $this->removeCreatedTree($item->getPathname());
            }

            if (!@rmdir($path) && is_dir($path)) {
                throw new \Exception(sprintf('rmdir("%s")', $path));
            }

            return;
        }

        if (!@unlink($path) && file_exists($path)) {
            throw new \Exception(sprintf('unlink("%s")', $path));
        }
    }

    protected function discardMovedTree(string $stageOldDir): array
    {
        $leftovers = [];

        if (!is_dir($stageOldDir)) {
            return $leftovers;
        }

        foreach (new RecursiveIteratorIterator(
                     new RecursiveDirectoryIterator($stageOldDir, FilesystemIterator::SKIP_DOTS),
                     RecursiveIteratorIterator::CHILD_FIRST
                 ) as $item) {
            $itemPath = $this->normalizePath($item->getPathname(), false);
            $itemRealPath = $item->getRealPath();

            if ($itemRealPath !== false && $this->isLinkItem($itemPath, $this->normalizePath($itemRealPath, false))) {
                try {
                    $this->deleteLink($itemPath);
                } catch (\Exception $e) {
                    $leftovers[] = $itemPath;
                }
            } elseif ($item->isDir()) {
                @rmdir($itemPath);
            } elseif (!@unlink($itemPath)) {
                $leftovers[] = $itemPath;
            }
        }

        @rmdir($stageOldDir);

        return $leftovers;
    }

    protected function keepStagingFolder(string $stageOldDir, string $filename): string
    {
        $target = $this->normalizePath($this->app->path('backup:') . DIRECTORY_SEPARATOR . 'rollback_' . uniqid(pathinfo($filename, PATHINFO_FILENAME) . '_', true), false);

        if (!@rename($stageOldDir, $target)) {
            return $stageOldDir;
        }

        return $target;
    }

    protected function ensureRuntimeDirectories(string $cockpitRoot): void
    {
        $storagePath = $cockpitRoot . DIRECTORY_SEPARATOR . 'storage';

        foreach (['cache', 'tmp', 'uploads'] as $directory) {
            $path = $this->normalizePath($storagePath . DIRECTORY_SEPARATOR . $directory, false);

            if (!is_dir($path) && !$this->app->helper('fs')->mkdir($path)) {
                throw new \Exception(sprintf(t('Failed to create runtime directory "%s" after restore.'), $path));
            }
        }
    }

    protected function isTreeItemProtected(string $pathname, string $realPath, array $lowerProtectedPaths, bool $isDir): bool
    {
        $candidates = array_filter(array_unique([
            strtolower($this->normalizePath($pathname, false)),
            strtolower($this->normalizePath($realPath, false)),
        ]), static fn(string $candidate): bool => $candidate !== '');

        foreach ($candidates as $candidate) {
            foreach ($lowerProtectedPaths as $protectedPath) {
                if (
                    $candidate === $protectedPath
                    || str_starts_with($candidate, $protectedPath . DIRECTORY_SEPARATOR)
                    || ($isDir && str_starts_with($protectedPath, $candidate . DIRECTORY_SEPARATOR))
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function isTargetPathProtected(string $targetPath, array $lowerProtectedPaths, bool $isDir): bool
    {
        $parentPath = dirname($targetPath);
        $targetRealPath = is_dir($parentPath) ? realpath($parentPath) . DIRECTORY_SEPARATOR . basename($targetPath) : $targetPath;

        return $this->isTreeItemProtected($targetPath, $targetRealPath, $lowerProtectedPaths, $isDir);
    }

    protected function copyFile(string $source, string $destination): void
    {
        if (!copy($source, $destination)) {
            $error = error_get_last();
            throw new \Exception(sprintf(t('Failed to copy file from "%s" to "%s". PHP Error: %s'), $source, $destination, $error['message'] ?? 'Unknown error'));
        }
    }

    protected function restoreMongoDB(string $dbArchiveFile, string $dbDsn, string $dbName): void
    {
        $mongorestorePath = $this->getMongoToolBinary('mongorestore', $this->getMongoToolSetting('mongorestorePath'));

        if (!$mongorestorePath) {
            throw new \Exception(t('MongoDB restore utility (mongorestore) is not available or configured.'));
        }

        $nativeDbArchiveFile = $this->normalizePath($dbArchiveFile, false);

        if (!is_file($nativeDbArchiveFile)) {
            throw new \Exception(t('MongoDB archive file not found in backup for restoration.'));
        }

        $result = $this->executeMongoTool([
            $mongorestorePath,
            '--uri=' . $dbDsn,
            '--archive=' . $nativeDbArchiveFile,
            '--nsInclude=' . $dbName . '.*',
            '--drop',
            '--gzip',
            '--quiet',
        ]);

        if ($result['exit_code'] !== 0) {
            throw new \Exception(sprintf(t('MongoDB restore failed. Error output: %s'), $result['output']));
        }
    }
}
