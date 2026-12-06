<?php

use Backup\Helper\BackupManager;
use Backup\Helper\Schedule;
use Backup\Helper\Storage\Retention;
use Backup\Helper\Storage\S3Storage;
use Backup\Helper\Storage\SftpStorage;
use Backup\Helper\Storage\StorageFactory;
use Backup\Helper\Storage\StorageInterface;
use Backup\Helper\StorageSettings;

$this->helpers['backup'] = BackupManager::class;
$app->path(basename(__DIR__), __DIR__);

$this->on('app.admin.init', function () {
    include(__DIR__ . '/admin.php');
});

$this->on('worker.handlers.collect', function ($handlers) {
    $finishRun = function (array $result, string $runId): array {
        if ($result['status'] !== 'running') {
            return $result;
        }

        $run = $this->module('backup')->waitForRunEnd($runId);

        if ($run === null) {
            return $result;
        }

        if (($run['status'] ?? '') === 'interrupted') {
            return ['status' => 'failed', 'file' => null, 'error' => t('The job was interrupted. Run it again.')];
        }

        return ['status' => (string)$run['status'], 'file' => $run['file'] ?? null, 'error' => $run['error'] ?? null];
    };

    $handlers['backup.create'] = function ($data, $context) use ($finishRun) {
        $source = ($data['source'] ?? '') === 'schedule' ? 'schedule' : 'manual';
        $runId = (string)($data['runId'] ?? '');

        $this->module('backup')->applyWorkerLocale();

        try {
            $result = $finishRun($this->module('backup')->executeRun('backup', $source, $runId), $runId);

            if ($result['status'] === 'failed') {
                $context['error'] = $result['error'];
                return false;
            }

            $context['file'] = $result['file'] ?? null;

            return true;
        } finally {
            if ($source === 'schedule') {
                $this->module('backup')->scheduleNextRun();
            }
        }
    };

    $handlers['backup.upload'] = function ($data, $context) use ($finishRun) {
        $runId = (string)($data['runId'] ?? '');
        $file = (string)($data['file'] ?? '');

        $this->module('backup')->applyWorkerLocale();

        if ($file === '') {
            $context['error'] = t('Backup file name is missing in job data.');
            return false;
        }

        $result = $finishRun($this->module('backup')->executeRun('upload', 'manual', $runId, $file), $runId);

        if ($result['status'] === 'failed') {
            $context['error'] = $result['error'];
            return false;
        }

        return true;
    };

    $handlers['backup.download'] = function ($data, $context) use ($finishRun) {
        $runId = (string)($data['runId'] ?? '');
        $file = (string)($data['file'] ?? '');

        $this->module('backup')->applyWorkerLocale();

        if ($file === '') {
            $context['error'] = t('Backup file name is missing in job data.');
            return false;
        }

        $result = $finishRun($this->module('backup')->executeRun('download', 'manual', $runId, $file), $runId);

        if ($result['status'] === 'failed') {
            $context['error'] = $result['error'];
            return false;
        }

        return true;
    };

    $handlers['backup.restore'] = function ($data, $context) use ($finishRun) {
        $runId = (string)($data['runId'] ?? '');
        $file = (string)($data['file'] ?? '');

        $this->module('backup')->applyWorkerLocale();

        if ($file === '') {
            $context['error'] = t('Backup file name is missing in job data.');
            return false;
        }

        $result = $finishRun($this->module('backup')->executeRun('restore', 'manual', $runId, $file), $runId);

        if ($result['status'] === 'failed') {
            $context['error'] = $result['error'];
            return false;
        }

        return true;
    };
});

$this->module('backup')->extend([
    'config' => function (?string $key = null, $default = null) {
        $userConfigBlock = $this->app->retrieve('backup', []);
        $userConfig = $userConfigBlock['config'] ?? [];

        if (!is_array($userConfig)) {
            $userConfig = [];
        }

        $config = array_replace_recursive([
            'backup_path' => rtrim($this->app->path('#root:'), '/') . '/backups',
        ], $userConfig);

        return $key ? ($config[$key] ?? $default) : $config;
    },

    'applyWorkerLocale' => function (): void {
        $i18n = $this->app->helper('i18n');
        $locale = (string)$this->app->retrieve('i18n', 'en');

        if ($locale === 'en' || $i18n->data($locale) !== []) {
            return;
        }

        $i18n->locale = $locale;

        foreach ([
                     "#config:i18n/{$locale}/Backup.php",
                     "#app:config/i18n/{$locale}/Backup.php",
                     "backup:i18n/{$locale}.php",
                 ] as $langFile) {
            $langFile = $this->app->path($langFile);

            if ($langFile) {
                $i18n->load($langFile, $locale);
                return;
            }
        }
    },

    'getInfo' => function () {
        $file = $this->app->path('backup:info.json');

        if (file_exists($file)) {
            return json_decode(file_get_contents($file), true);
        }

        return [];
    },

    'getBackupDir' => function ($create = true) {
        $path = $this->config('backup_path');

        if (empty($path) || !is_string($path)) {
            throw new \Exception(t('The path for saving backups is not configured or incorrect.'));
        }

        $normalizedPath = $this->app->helper('backup')->normalizePath($path, false);

        if ($create && !is_dir($normalizedPath) && !$this->app->helper('fs')->mkdir($normalizedPath)) {
            throw new \Exception(sprintf(t('Directory "%s" was not created'), $normalizedPath));
        }

        if ($create && is_dir($normalizedPath)) {
            $this->protectBackupDir($normalizedPath);
        }

        return $normalizedPath;
    },

    'protectBackupDir' => function (string $backupDir) {
        $htaccessPath = $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . '.htaccess', false);
        $indexPath = $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . 'index.html', false);

        if (!file_exists($htaccessPath) && false === file_put_contents($htaccessPath, "Require all denied\n")) {
            throw new \Exception(sprintf(t('Failed to write protection file "%s"'), $htaccessPath));
        }

        if (!file_exists($indexPath) && false === file_put_contents($indexPath, '')) {
            throw new \Exception(sprintf(t('Failed to write protection file "%s"'), $indexPath));
        }
    },

    'getBackups' => function (bool $verifyUploads = true) {
        $dir = $this->getBackupDir(false);
        $files = $this->app->helper('fs')->ls('*.tar.gz', $dir);
        $uploads = $this->getUploadRegistry();

        if ($verifyUploads) {
            try {
                $uploads = $this->syncUploadRegistry($this->getStorageSettings(true));
            } catch (\Throwable $e) {
                // The list is built by the local registry when the check is impossible
            }
        }

        $backups = [];

        foreach ($files as $file) {
            if (str_ends_with($file->getBasename(), '.tmp.tar.gz')) {
                continue;
            }

            $name = $file->getBasename();

            $backups[] = [
                'name' => $name,
                'size' => $file->getSize(),
                'created' => $file->getMTime(),
                'path' => $file->getRealPath(),
                'auto' => str_starts_with($name, 'auto_backup_'),
                'uploaded' => $uploads[$name] ?? null,
            ];
        }

        usort($backups, static fn($a, $b) => $b['created'] <=> $a['created']);

        return $backups;
    },

    'hasSitePart' => function (): bool {
        if (APP_CLI) {
            $stored = $this->app->dataStorage->getKey('backup', 'settings', []);

            return !is_array($stored) || !array_key_exists('siteAvailable', $stored) || (bool)$stored['siteAvailable'];
        }

        $docsRoot = $this->app->retrieve('docs_root');
        $cockpitRoot = $this->app->path('#root:');

        if (!is_string($docsRoot) || $docsRoot === '' || !$cockpitRoot) {
            return true;
        }

        $normalize = static function (string $path): string {
            return rtrim(strtolower(str_replace('\\', '/', realpath($path) ?: $path)), '/');
        };

        return $normalize($docsRoot) !== $normalize($cockpitRoot);
    },

    'getSettings' => function () {
        $projectRoot = dirname($this->app->path('#root:'));
        $type = $this->app->dataStorage->type;

        $availablePaths = [
            'Core' => [
                'name' => t('Core'),
                'code' => 'Core',
                'description' => t('Cockpit CMS system files'),
                'path' => $this->app->path('#root:'),
                'icon' => 'system:assets/icon-sets/System/settings-3-line.svg',
            ],
        ];

        if ($this->hasSitePart()) {
            $availablePaths['Site'] = [
                'name' => t('Public'),
                'code' => 'Site',
                'description' => t('Site files (all except the cockpit core folder)'),
                'path' => $projectRoot,
                'icon' => 'system:assets/icon-sets/Business/window-line.svg',
            ];
        }

        $availablePaths['Database'] = [
            'name' => t('Database'),
            'code' => 'Database',
            'description' => t('Current driver: ') . $type,
            'path' => null,
            'icon' => 'system:assets/icon-sets/Device/database-2-line.svg',
        ];

        $defaultInclusions = $type === 'mongodb' ? ['Core', 'Database'] : ['Core'];

        $savedSettings = $this->app->dataStorage->getKey('backup', 'settings', [
            'inclusions' => $defaultInclusions,
            'exclusions' => [],
            'mongodumpPath' => '',
            'mongorestorePath' => '',
        ]);

        $savedInclusions = $savedSettings['inclusions'] ?? $defaultInclusions;
        $savedExclusions = $savedSettings['exclusions'] ?? [];

        if (!is_array($savedInclusions)) {
            $savedInclusions = $defaultInclusions;
        }

        if (!is_array($savedExclusions)) {
            $savedExclusions = [];
        }

        $savedInclusions = array_values(array_intersect($savedInclusions, array_keys($availablePaths)));

        if (empty($savedInclusions)) {
            $savedInclusions = $defaultInclusions;
        }

        foreach ($availablePaths as $name => &$path) {
            $path['active'] = in_array($name, $savedInclusions, true);
        }
        unset($path);

        $allSettings = [
            'paths' => $availablePaths,
            'exclusions' => $savedExclusions,
            'mongodumpPath' => is_string($savedSettings['mongodumpPath'] ?? null) ? $savedSettings['mongodumpPath'] : '',
            'mongorestorePath' => is_string($savedSettings['mongorestorePath'] ?? null) ? $savedSettings['mongorestorePath'] : '',
            'isMongoDB' => $type === 'mongodb',
        ];

        if ($type === 'mongodb') {
            $allSettings['mongoToolsStatus'] = [
                'mongodump_available' => (bool)$this->app->helper('backup')->getMongoToolBinary('mongodump', $allSettings['mongodumpPath']),
                'mongorestore_available' => (bool)$this->app->helper('backup')->getMongoToolBinary('mongorestore', $allSettings['mongorestorePath']),
            ];
        }

        return $allSettings;
    },

    'createBackup' => function (): array {
        $this->getBackupDir(true);

        if ($this->isRunLocked()) {
            throw new \Exception(t('A backup job is already in progress. Please wait for it to finish.'));
        }

        if ($this->hasQueuedManualJobs()) {
            throw new \Exception(t('A backup job is already in progress. Please wait for it to finish.'));
        }

        $runId = $this->createRun('backup', 'manual');

        return $this->runOrQueue('backup', 'manual', $runId, 'backup.create', [
            'source' => 'manual',
            'runId' => $runId,
        ], 'backup-' . $runId);
    },

    'restoreBackup' => function (string $filename): array {
        $this->getBackupDir(true);

        if ($this->isRunLocked() || $this->hasQueuedManualJobs()) {
            throw new \Exception(t('A backup or restore job is already in progress. Please wait for it to finish.'));
        }

        $this->getBackupInfo($filename);

        $runId = $this->createRun('restore', 'manual', ['file' => $filename]);

        return $this->runOrQueue('restore', 'manual', $runId, 'backup.restore', [
            'file' => $filename,
            'runId' => $runId,
        ], 'backup-restore-' . $runId, $filename);
    },

    'uploadBackup' => function (string $filename): array {
        $backupDir = $this->getBackupDir(true);
        $filePath = $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . basename($filename), false);

        if (!is_file($filePath)) {
            throw new \Exception(sprintf(t('The backup file was not found: %s'), $filename));
        }

        if ($this->isRunLocked() || $this->hasQueuedManualJobs()) {
            throw new \Exception(t('A backup job is already in progress. Please wait for it to finish.'));
        }

        $storage = $this->getStorageSettings(true);

        if ($storage['type'] === StorageSettings::TYPE_NONE) {
            throw new \Exception(t('The remote storage is not configured.'));
        }

        $runId = $this->createRun('upload', 'manual', ['file' => basename($filename)]);

        return $this->runOrQueue('upload', 'manual', $runId, 'backup.upload', [
            'file' => basename($filename),
            'runId' => $runId,
        ], 'backup-upload-' . $runId, basename($filename));
    },

    'getRemoteBackups' => function (): ?array {
        $storage = $this->getStorageSettings(true);

        if ($storage['type'] === StorageSettings::TYPE_NONE) {
            return null;
        }

        $files = $this->getRemoteFiles($storage);

        if ($files === null) {
            return null;
        }

        $localNames = array_column($this->getBackups(false), 'name');
        $remote = array_values(array_filter($files, static fn(array $file): bool => !in_array($file['name'], $localNames, true)));

        usort($remote, static fn(array $a, array $b): int => $b['time'] <=> $a['time']);

        return $remote;
    },

    'deleteRemoteBackup' => function (string $filename): void {
        $filename = basename($filename);

        if ($this->isRunLocked() || $this->hasQueuedManualJobs()) {
            throw new \Exception(t('A backup or restore job is already in progress. Please wait for it to finish.'));
        }

        $storage = $this->getStorageSettings(true);

        if ($storage['type'] === StorageSettings::TYPE_NONE) {
            throw new \Exception(t('The remote storage is not configured.'));
        }

        $this->createStorage($storage)->delete($filename);
        $this->forgetUpload($filename);
        $this->app->dataStorage->removeKey('backup', 'uploads_check');
    },

    'downloadRemoteBackup' => function (string $filename): array {
        $filename = basename($filename);
        $backupDir = $this->getBackupDir(true);
        $localPath = $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . $filename, false);

        if ($this->isRunLocked() || $this->hasQueuedManualJobs()) {
            throw new \Exception(t('A backup or restore job is already in progress. Please wait for it to finish.'));
        }

        $storage = $this->getStorageSettings(true);

        if ($storage['type'] === StorageSettings::TYPE_NONE) {
            throw new \Exception(t('The remote storage is not configured.'));
        }

        if (is_file($localPath)) {
            throw new \Exception(sprintf(t('The backup file already exists on this server: %s'), $filename));
        }

        $files = $this->getRemoteFiles($storage);
        $remote = null;

        foreach ($files ?? [] as $file) {
            if ($file['name'] === $filename) {
                $remote = $file;
                break;
            }
        }

        if ($files !== null && $remote === null) {
            throw new \Exception(sprintf(t('The backup file was not found in the storage: %s'), $filename));
        }

        $runId = $this->createRun('download', 'manual', [
            'file' => $filename,
            'remoteTime' => (int)($remote['time'] ?? 0),
        ]);

        return $this->runOrQueue('download', 'manual', $runId, 'backup.download', [
            'file' => $filename,
            'runId' => $runId,
        ], 'backup-download-' . $runId, $filename);
    },

    'storageHelper' => function (): StorageSettings {
        return new StorageSettings();
    },

    'storageFactory' => function (): StorageFactory {
        return new StorageFactory();
    },

    'createStorage' => function (array $settings) {
        return $this->storageFactory()->create($settings, function (string $fingerprint): void {
            $this->rememberHostKey($fingerprint);
        });
    },

    'rememberHostKey' => function (string $fingerprint): void {
        $stored = $this->getStorageSettings(true);

        if (($stored['ftp']['hostKey'] ?? '') === $fingerprint || ($stored['type'] ?? '') !== StorageSettings::TYPE_FTP || ($stored['ftp']['secure'] ?? '') !== StorageSettings::SECURE_SFTP) {
            return;
        }

        $stored['ftp']['hostKey'] = $fingerprint;
        $this->app->dataStorage->setKey('backup', 'storage', $stored);
    },

    'forgetHostKey' => function (): void {
        $stored = $this->getStorageSettings(true);
        $stored['ftp']['hostKey'] = '';
        $this->app->dataStorage->setKey('backup', 'storage', $stored);
    },

    'getStorageSettings' => function (bool $withSecrets = false): array {
        $stored = $this->app->dataStorage->getKey('backup', 'storage', null);

        $stored = $this->storageHelper()->normalizeStored(is_array($stored) ? $stored : ['savedAt' => 0]);

        if ($withSecrets) {
            return $stored;
        }

        foreach ($this->storageHelper()->getSecretFields() as $section => $fields) {
            foreach ($fields as $field) {
                $stored[$section]['has' . ucfirst($field)] = ($stored[$section][$field] ?? '') !== '';
                $stored[$section][$field] = '';
            }
        }

        return $stored;
    },

    'assertStorageAvailable' => function (array $settings, array $availability): void {
        $type = $settings['type'];

        if ($type === StorageSettings::TYPE_NONE) {
            return;
        }

        if (empty($availability[$type])) {
            throw new \Exception(sprintf(t('The storage type "%s" is not available on this server.'), $type));
        }

        $secure = $type === StorageSettings::TYPE_FTP ? (string)($settings['ftp']['secure'] ?? StorageSettings::SECURE_NONE) : '';
        $mode = $secure === StorageSettings::SECURE_SFTP ? 'sftp' : ($secure === StorageSettings::SECURE_SSL ? 'ftps' : '');

        if ($mode !== '' && empty($availability[$mode])) {
            throw new \Exception(sprintf(t('The storage type "%s" is not available on this server.'), $mode));
        }
    },

    'saveStorageSettings' => function (array $input): array {
        $helper = $this->storageHelper();
        $current = $this->getStorageSettings(true);
        $input = $helper->mergeSecrets($input, $current);
        $input = $helper->mergeHostKey($input, $current);
        $settings = $helper->normalizeSettings($input);
        $this->assertStorageAvailable($settings, $this->storageFactory()->getAvailability());

        $this->app->dataStorage->setKey('backup', 'storage', $settings);

        return $settings;
    },

    'testStorage' => function (array $input): array {
        $helper = $this->storageHelper();
        $input = $helper->mergeSecrets($input, $this->getStorageSettings(true));
        $settings = $helper->normalizeSettings($input);
        $storage = $this->storageFactory()->create($settings);
        $result = $storage->test();

        if ($result['ok'] && $storage instanceof SftpStorage) {
            $result['hostKey'] = $storage->getServerFingerprint();
        }

        return $result;
    },

    'getUploadRegistry' => function (): array {
        $registry = $this->app->dataStorage->getKey('backup', 'uploads', []);

        if (!is_array($registry)) {
            return [];
        }

        return $registry;
    },

    'getRemoteFiles' => function (array $storage, ?array $files = null): ?array {
        $successTtl = 60;
        $failureTtl = 300;
        $cache = $this->app->dataStorage->getKey('backup', 'uploads_check', []);
        $savedAt = (int)($storage['savedAt'] ?? 0);

        if ($files === null) {
            $age = time() - (int)($cache['checkedAt'] ?? 0);

            if (is_array($cache) && array_key_exists('files', $cache) && ($cache['savedAt'] ?? -1) === $savedAt && $age < ($cache['files'] === null ? $failureTtl : $successTtl)) {
                return $cache['files'];
            }

            try {
                $files = $this->createStorage($storage)->listFiles();
            } catch (\Throwable $e) {
                $files = null;
            }
        }

        $this->app->dataStorage->setKey('backup', 'uploads_check', [
            'savedAt' => $savedAt,
            'checkedAt' => time(),
            'files' => $files,
        ]);

        return $files;
    },

    'getRemoteNames' => function (array $storage, ?array $files = null): ?array {
        $files = $this->getRemoteFiles($storage, $files);

        return $files === null ? null : array_column($files, 'name');
    },

    'syncUploadRegistry' => function (array $storage, ?array $remoteFiles = null): array {
        if ($storage['type'] === StorageSettings::TYPE_NONE) {
            return [];
        }

        $target = $this->getStorageTarget($storage);
        $registry = $this->getUploadRegistry();
        $current = [];

        foreach ($registry as $name => $meta) {
            if (is_array($meta) && ($meta['target'] ?? '') === $target) {
                $current[$name] = $meta;
            }
        }

        $names = $this->getRemoteNames($storage, $remoteFiles);

        if ($names === null) {
            return $current;
        }

        $missing = array_flip($names);
        $stale = array_diff_key($registry, $current) + array_diff_key($current, $missing);

        if ($stale) {
            $this->app->dataStorage->setKey('backup', 'uploads', array_diff_key($registry, $stale));
        }

        return array_intersect_key($current, $missing);
    },

    'recordUpload' => function (string $filename, array $meta): void {
        $registry = $this->getUploadRegistry();
        $registry[basename($filename)] = $meta;
        $this->app->dataStorage->setKey('backup', 'uploads', $registry);
        $this->app->dataStorage->removeKey('backup', 'uploads_check');
    },

    'forgetUpload' => function (string $filename): void {
        $registry = $this->getUploadRegistry();

        if (isset($registry[basename($filename)])) {
            unset($registry[basename($filename)]);
            $this->app->dataStorage->setKey('backup', 'uploads', $registry);
        }
    },

    'getBackupInfo' => function (string $filename): array {
        $backupDir = $this->getBackupDir(false);
        $filePath = $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . basename($filename), false);

        if (!is_file($filePath)) {
            throw new \Exception(sprintf(t('The backup file was not found: %s'), $filename));
        }

        if (is_file($filePath . '.json')) {
            return json_decode(file_get_contents($filePath . '.json'), true) ?: [];
        }

        return $this->app->helper('backup')->readArchiveManifestFast($filePath);
    },

    'deleteBackup' => function (string $filename) {
        $backupDir = $this->getBackupDir(false);
        $filePath = $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . basename($filename), false);

        if (!file_exists($filePath)) {
            throw new \Exception(sprintf(t('The backup file was not found: %s'), $filename));
        }

        $sidecarPath = $filePath . '.json';

        if (file_exists($sidecarPath)) {
            $this->app->helper('fs')->delete($sidecarPath);
        }

        $this->app->helper('fs')->delete($filePath);
        $deleted = !file_exists($filePath);

        if ($deleted) {
            $this->forgetUpload(basename($filename));
        }

        return $deleted;
    },

    'getRestoreScriptPath' => function () {
        $scriptPath = $this->app->helper('backup')->normalizePath(__DIR__ . DIRECTORY_SEPARATOR . 'restore.php', false);

        if (!file_exists($scriptPath)) {
            throw new \Exception(sprintf(t('Restore script file not found at: %s'), $scriptPath));
        }

        return $scriptPath;
    },

    'acquireRunLock' => function () {
        $lockFile = $this->app->helper('backup')->normalizePath($this->getBackupDir(true) . DIRECTORY_SEPARATOR . '.backup.lock', false);
        $handle = @fopen($lockFile, 'c');

        if ($handle === false) {
            throw new \Exception(sprintf(t('Failed to open lock file "%s"'), $lockFile));
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return null;
        }

        return $handle;
    },

    'releaseRunLock' => function ($lock): void {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    },

    'isRunLocked' => function (): bool {
        $lock = $this->acquireRunLock();

        if ($lock === null) {
            return true;
        }

        $this->releaseRunLock($lock);

        return false;
    },

    'waitForRunEnd' => function (string $runId, int $timeout = 1800): ?array {
        $deadline = microtime(true) + $timeout;

        while (microtime(true) < $deadline) {
            $run = $this->getRun($runId);

            if ($run === null || ($run['status'] ?? '') !== 'running') {
                return $run;
            }

            usleep(200000);
        }

        return null;
    },

    'hasQueuedManualJobs' => function (): bool {
        $jobs = $this->app->helper('worker')->queue()->messages(['limit' => 50]);
        $stuck = $this->getWorkerState()['available'] === false;

        foreach ($jobs as $job) {
            $uid = (string)($job['uid'] ?? '');
            $isActive = in_array($job['status'] ?? '', ['pending', 'reserved'], true);

            if (!$isActive || !str_starts_with($uid, 'backup-') || $uid === 'backup-schedule') {
                continue;
            }

            if (!$stuck) {
                return true;
            }

            $this->cancelQueuedJob($job);
        }

        return false;
    },

    'cancelQueuedJob' => function (array $job): void {
        $this->app->helper('worker')->queue()->delete([$job['_id']]);
        $this->cancelJobRun($job);
    },

    'getWorkerState' => function (): array {
        static $state = null;

        if ($state !== null) {
            return $state;
        }

        $worker = $this->app->helper('worker');
        $cli = false;

        foreach ($worker->getWorkerPIDFileData()['workers'] ?? [] as $process) {
            if ($worker->isProcessRunning((int)($process['pid'] ?? 0)) === true) {
                $cli = true;
                break;
            }
        }

        $web = (bool)$this->app->retrieve('worker/web/enabled', false);

        return $state = [
            'cli' => $cli,
            'web' => $web,
            'available' => $cli || $web,
        ];
    },

    'runOrQueue' => function (string $type, string $source, string $runId, string $job, array $data, string $uid, string $file = '', int $slot = 0): array {
        if ($this->getWorkerState()['available']) {
            $this->app->helper('worker')->push($job, $data, ['uid' => $uid]);

            return ['mode' => 'worker', 'runId' => $runId];
        }

        $this->updateRun($runId, ['sync' => true]);

        return ['mode' => 'sync', 'runId' => $runId];
    },

    'runSyncJob' => function (string $runId): array {
        $run = $this->getRun($runId);

        if ($run === null || empty($run['sync']) || ($run['status'] ?? '') !== 'queued') {
            throw new \Exception(t('The backup job is not waiting for a start.'));
        }

        if ($this->getWorkerState()['available']) {
            $type = (string)$run['type'];
            $file = (string)($run['file'] ?? '');
            $jobs = [
                'backup' => 'backup.create',
                'restore' => 'backup.restore',
                'upload' => 'backup.upload',
                'download' => 'backup.download',
            ];
            $uids = [
                'backup' => 'backup-',
                'restore' => 'backup-restore-',
                'upload' => 'backup-upload-',
                'download' => 'backup-download-',
            ];
            $this->updateRun($runId, ['sync' => false]);
            $this->app->helper('worker')->push($jobs[$type] ?? 'backup.create', [
                'source' => $run['source'],
                'file' => $file,
                'runId' => $runId,
            ], ['uid' => ($uids[$type] ?? 'backup-') . $runId]);

            return ['status' => 'queued', 'file' => $file];
        }

        return $this->executeRun((string)$run['type'], (string)$run['source'], $runId, (string)($run['file'] ?? ''), (int)($run['slot'] ?? 0));
    },

    'cancelRestoredJobs' => function (string $restoreRunId): void {
        $queue = $this->app->helper('worker')->queue();
        $jobs = $queue->messages(['limit' => 50]);
        $ids = [];

        foreach ($jobs as $job) {
            $uid = (string)($job['uid'] ?? '');
            $isActive = in_array($job['status'] ?? '', ['pending', 'reserved'], true);

            if ($isActive && (str_starts_with($uid, 'backup-') || $uid === 'backup-schedule')) {
                $ids[] = $job['_id'];
            }
        }

        if ($ids) {
            $queue->delete($ids);
        }

        $now = time();
        $runs = $this->app->dataStorage->find('backup_runs', [
            'filter' => [
                'status' => [
                    '$in' => [
                        'running',
                        'queued',
                    ],
                ],
            ],
        ]);

        foreach ($runs as $run) {
            if (($run['runId'] ?? '') !== $restoreRunId) {
                $this->interruptRun((string)$run['runId'], $now);
            }
        }
    },

    'createRun' => function (string $type, string $source, array $extra = []): string {
        $runId = bin2hex(random_bytes(8));
        $run = array_merge([
            'runId' => $runId,
            'type' => $type,
            'source' => $source,
            'status' => 'queued',
            'file' => null,
            'error' => null,
            'warnings' => [],
            'slot' => 0,
            'savedAt' => 0,
            'createdAt' => time(),
            'startedAt' => 0,
            'finishedAt' => 0,
            'upload' => null,
        ], $extra);

        $this->app->dataStorage->save('backup_runs', $run);

        return $runId;
    },

    'getRun' => function (string $runId): ?array {
        $runs = $this->app->dataStorage->find('backup_runs', ['filter' => ['runId' => $runId], 'limit' => 1]);

        foreach ($runs as $run) {
            return $this->normalizeRunState($run);
        }

        return null;
    },

    'normalizeRunState' => function (array $run): array {
        if (($run['status'] ?? '') !== 'running' || time() - (int)($run['startedAt'] ?? 0) < 60) {
            return $run;
        }

        try {
            if ($this->isRunLocked()) {
                return $run;
            }
        } catch (\Throwable $e) {
            return $run;
        }

        return $this->interruptRun((string)$run['runId'], time()) ?? $run;
    },

    'interruptRun' => function (string $runId, int $now): ?array {
        $fields = ['status' => 'interrupted', 'finishedAt' => $now];
        $run = $this->app->dataStorage->findOne('backup_runs', ['runId' => $runId]);

        if ($run === null) {
            return null;
        }

        if (($run['upload']['status'] ?? '') === 'running') {
            $run['upload']['status'] = 'interrupted';
            $fields['upload'] = $run['upload'];
        }

        $this->app->dataStorage->update('backup_runs', ['runId' => $runId], $fields);

        return array_merge($run, $fields);
    },

    'updateRun' => function (string $runId, array $fields): void {
        $this->app->dataStorage->update('backup_runs', ['runId' => $runId], $fields);

        if ($this->getRun($runId) === null) {
            $this->app->dataStorage->save('backup_runs', array_merge([
                'runId' => $runId,
                'type' => 'restore',
                'source' => 'manual',
                'status' => 'completed',
                'file' => null,
                'error' => null,
                'warnings' => [],
                'slot' => 0,
                'savedAt' => 0,
                'createdAt' => time(),
                'startedAt' => time(),
                'finishedAt' => time(),
                'upload' => null,
            ], $fields));
        }
    },

    'scheduleHelper' => function (): Schedule {
        return new Schedule();
    },

    'getSchedule' => function (): array {
        $schedule = $this->app->dataStorage->getKey('backup', 'schedule', null);

        if (!is_array($schedule)) {
            $schedule = ['savedAt' => 0, 'timezone' => $this->scheduleHelper()->getServerTimezone()];
        }

        return $this->scheduleHelper()->normalizeStored($schedule);
    },

    'saveSchedule' => function (array $input): array {
        $helper = $this->scheduleHelper();
        $schedule = $helper->normalizeSettings($input);

        $this->app->dataStorage->setKey('backup', 'schedule', $schedule);

        if ($schedule['enabled'] && $schedule['mode'] === Schedule::MODE_WORKER) {
            $this->scheduleNextRun();
        } else {
            $this->deleteScheduleJob();
        }

        return $schedule;
    },

    'getScheduleJob' => function (): ?array {
        $jobs = $this->app->helper('worker')->queue()->messages([
            'filter' => ['uid' => 'backup-schedule'],
            'sort' => ['created_at' => -1],
            'limit' => 1,
        ]);

        foreach ($jobs as $job) {
            return $job;
        }

        return null;
    },

    'deleteScheduleJob' => function (): void {
        $queue = $this->app->helper('worker')->queue();
        $jobs = $queue->messages(['filter' => ['uid' => 'backup-schedule'], 'limit' => 10]);
        $ids = [];

        foreach ($jobs as $job) {
            if (in_array($job['status'] ?? '', ['pending', 'reserved'], true)) {
                $ids[] = $job['_id'];

                $this->cancelJobRun($job);
            }
        }

        if ($ids) {
            $queue->delete($ids);
        }
    },

    'cancelJobRun' => function (array $job): void {
        $runId = (string)($job['data']['data']['runId'] ?? '');

        if ($runId === '') {
            return;
        }

        $run = $this->getRun($runId);

        if ($run !== null && ($run['status'] ?? '') === 'queued') {
            $this->updateRun($runId, ['status' => 'cancelled', 'finishedAt' => time()]);
        }
    },

    'scheduleNextRun' => function (): bool {
        $schedule = $this->getSchedule();

        if (!$schedule['enabled'] || $schedule['mode'] !== Schedule::MODE_WORKER) {
            return false;
        }

        $now = time();
        $nextRunAt = $this->scheduleHelper()->getNextRunAt($schedule, $now);
        $existing = $this->getScheduleJob();

        $runId = $this->createRun('backup', 'schedule', [
            'slot' => $nextRunAt,
            'savedAt' => $schedule['savedAt'],
        ]);

        try {
            $this->app->helper('worker')->push('backup.create', [
                'source' => 'schedule',
                'runId' => $runId,
            ], ['uid' => 'backup-schedule', 'delay' => max(0, $nextRunAt - $now)]);
        } catch (\Throwable $e) {
            $this->app->dataStorage->remove('backup_runs', ['runId' => $runId]);

            throw $e;
        }

        if ($existing !== null) {
            $this->cancelJobRun($existing);
        }

        return true;
    },

    'ensureScheduleJob' => function (): void {
        $schedule = $this->getSchedule();

        if (!$schedule['enabled'] || $schedule['mode'] !== Schedule::MODE_WORKER || $this->getScheduleJob() !== null) {
            return;
        }

        $this->scheduleNextRun();
    },

    'hasScheduleRunForSlot' => function (int $slot, int $savedAt): bool {
        $runs = $this->app->dataStorage->find('backup_runs', [
            'filter' => [
                'source' => 'schedule',
                'savedAt' => $savedAt,
                'slot' => $slot,
                'status' => ['$in' => ['completed', 'failed', 'running', 'queued']],
            ],
            'limit' => 1,
        ]);

        foreach ($runs as $run) {
            return true;
        }

        return false;
    },

    'runScheduledBackupIfDue' => function (): array {
        $schedule = $this->getSchedule();

        if (!$schedule['enabled'] || $schedule['mode'] !== Schedule::MODE_CRON) {
            return ['status' => 'skipped', 'reason' => 'disabled'];
        }

        $now = time();
        $slot = $this->scheduleHelper()->getLastSlotAt($schedule, $now);

        if ($slot <= 0) {
            return ['status' => 'skipped', 'reason' => 'no_slot'];
        }

        if ($this->hasScheduleRunForSlot($slot, $schedule['savedAt'])) {
            return ['status' => 'skipped', 'reason' => 'already_done', 'slot' => $slot];
        }

        $runId = $this->createRun('backup', 'schedule', [
            'slot' => $slot,
            'savedAt' => $schedule['savedAt'],
        ]);
        $result = $this->executeRun('backup', 'schedule', $runId, '', $slot);

        return [
            'status' => $result['status'],
            'slot' => $slot,
            'runId' => $runId,
            'file' => $result['file'] ?? null,
            'error' => $result['error'] ?? null,
        ];
    },

    'executeRun' => function (string $type, string $source, string $runId, string $file = '', int $slot = 0): array {
        $run = $this->getRun($runId);

        if ($run === null) {
            throw new \Exception(sprintf(t('Run record not found: %s'), $runId));
        }

        $lock = $this->acquireRunLock();

        if ($lock === null) {
            if (($run['status'] ?? '') !== 'running') {
                $this->updateRun($runId, ['status' => 'skipped', 'finishedAt' => time()]);
                return ['status' => 'skipped', 'error' => null];
            }

            return ['status' => 'running', 'error' => null];
        }

        $warnings = [];

        try {
            if (\function_exists('set_time_limit')) {
                \set_time_limit(0);
            }

            \ignore_user_abort(true);

            $settings = $this->getSettings();
            $this->startRun($runId, $slot ?: (int)($run['slot'] ?? 0));

            foreach ($this->app->helper('backup')->cleanupStaleTempDirs() as $leftover) {
                $warnings[] = sprintf(t('The stale working folder "%s" could not be removed.'), $leftover);
            }

            if ($type === 'restore') {
                $warnings = array_merge($warnings, $this->app->helper('backup')->restoreBackup($file, $this->getBackupDir(false)));
                $this->cancelRestoredJobs($runId);

                try {
                    $this->scheduleNextRun();
                } catch (\Throwable $e) {
                    $warnings[] = sprintf(t('The site is restored, but the scheduled backup could not be planned: %s'), $e->getMessage());
                }
            } elseif ($type === 'upload') {
                $upload = $this->runUploadPhase($runId, $file, $this->getStorageSettings(true));

                if ($upload['status'] === 'failed') {
                    throw new \Exception($upload['error']);
                }

                $warnings = $upload['warnings'];
            } elseif ($type === 'download') {
                $download = $this->runDownloadPhase($runId, $file, $this->getStorageSettings(true));

                if ($download['status'] === 'failed') {
                    throw new \Exception($download['error']);
                }

                $warnings = $download['warnings'];
            } else {
                $backupDir = $this->getBackupDir(true);
                $file = basename($this->app->helper('backup')->generateBackupFileName($source === 'schedule'));
                $this->app->helper('backup')->createBackup(
                    $this->app->helper('backup')->normalizePath($backupDir . DIRECTORY_SEPARATOR . $file, false),
                    $settings,
                    $warnings
                );

                $storage = $this->getStorageSettings(true);
                $autoUpload = $source === 'schedule' ? $storage['autoUploadScheduled'] : $storage['autoUploadManual'];

                if ($autoUpload && $storage['type'] !== StorageSettings::TYPE_NONE) {
                    $upload = $this->runUploadPhase($runId, $file, $storage);

                    if ($upload['status'] === 'failed') {
                        $warnings[] = sprintf(t('Backup created, but the upload to the storage failed: %s'), $upload['error']);
                    } else {
                        $warnings = array_merge($warnings, $upload['warnings']);
                    }
                }
            }

            $this->finishRun($runId, 'completed', $file, null, $warnings);

            return ['status' => 'completed', 'file' => $file, 'warnings' => $warnings];
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            $this->finishRun($runId, 'failed', $file, $error, $warnings);

            return ['status' => 'failed', 'file' => $file, 'error' => $error];
        } finally {
            $this->releaseRunLock($lock);
            $this->applyRetention();
        }
    },

    'runUploadPhase' => function (string $runId, string $file, array $storage): array {
        $path = $this->app->helper('backup')->normalizePath($this->getBackupDir(false) . DIRECTORY_SEPARATOR . $file, false);
        $total = is_file($path) ? (int)filesize($path) : 0;
        $target = $this->getStorageTarget($storage);
        $startedAt = time();
        $lastReportedAt = 0.0;

        $indeterminate = $storage['type'] === StorageSettings::TYPE_S3 && $total <= S3Storage::MULTIPART_PART_SIZE;

        $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, 0, $total, 'running', $startedAt, 0, null, $indeterminate)]);

        try {
            $storageObject = $this->createStorage($storage);
            $bytes = $storageObject->upload($path, $file, function (int $sent, int $size) use ($runId, $storage, $target, $startedAt, $indeterminate, &$lastReportedAt): void {
                $now = microtime(true);

                if ($sent < $size && $now - $lastReportedAt < 1.0) {
                    return;
                }

                $lastReportedAt = $now;
                $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, $sent, $size, 'running', $startedAt, 0, null, $indeterminate)]);
            });
        } catch (\Throwable $e) {
            $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, 0, $total, 'failed', $startedAt, time(), $e->getMessage())]);

            return ['status' => 'failed', 'error' => $e->getMessage(), 'warnings' => []];
        }

        $this->recordUpload($file, [
            'type' => $storage['type'],
            'target' => $target,
            'size' => $bytes,
            'uploadedAt' => time(),
        ]);

        $warnings = [];
        $remoteFiles = null;

        try {
            $remoteFiles = $this->applyRemoteRetention($storageObject);
        } catch (\Throwable $e) {
            $warnings[] = sprintf(t('The upload succeeded, but the remote retention failed: %s'), $e->getMessage());
        }

        try {
            $this->syncUploadRegistry($storage, $remoteFiles ?? $storageObject->listFiles());
        } catch (\Throwable $e) {
            // The check must not spoil the result of the upload
        }

        $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, $bytes, $total, 'completed', $startedAt, time(), null)]);

        return ['status' => 'completed', 'error' => null, 'warnings' => $warnings];
    },

    'runDownloadPhase' => function (string $runId, string $file, array $storage): array {
        $path = $this->app->helper('backup')->normalizePath($this->getBackupDir(true) . DIRECTORY_SEPARATOR . $file, false);
        $target = $this->getStorageTarget($storage);
        $startedAt = time();
        $lastReportedAt = 0.0;

        $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, 0, 0, 'running', $startedAt, 0, null)]);

        try {
            $storageObject = $this->createStorage($storage);
            $bytes = $storageObject->download($file, $path, function (int $received, $size) use ($runId, $storage, $target, $startedAt, &$lastReportedAt): void {
                $now = microtime(true);

                if ($received < $size && $now - $lastReportedAt < 1.0) {
                    return;
                }

                $lastReportedAt = $now;
                $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, $received, $size, 'running', $startedAt, 0, null)]);
            });
        } catch (\Throwable $e) {
            $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, 0, 0, 'failed', $startedAt, time(), $e->getMessage())]);

            return ['status' => 'failed', 'error' => $e->getMessage(), 'warnings' => []];
        }

        $this->recordUpload($file, [
            'type' => $storage['type'],
            'target' => $target,
            'size' => $bytes,
            'uploadedAt' => (int)($this->getRun($runId)['remoteTime'] ?? 0) ?: time(),
        ]);

        $warnings = [];

        if (!is_file($path . '.json')) {
            try {
                $this->app->helper('backup')->writeManifest($path, $this->app->helper('backup')->readArchiveManifestFast($path));
            } catch (\Throwable $e) {
                $warnings[] = sprintf(t('The copy has been downloaded, but the manifest could not be read: %s'), $e->getMessage());
            }
        }

        $this->updateRun($runId, ['upload' => $this->buildUploadState($storage, $target, $bytes, $bytes, 'completed', $startedAt, time(), null)]);

        return ['status' => 'completed', 'error' => null, 'warnings' => $warnings];
    },

    'buildUploadState' => function (array $storage, string $target, int $bytes, int $total, string $status, int $startedAt, int $finishedAt, ?string $error, bool $indeterminate = false): array {
        return [
            'status' => $status,
            'type' => $storage['type'],
            'secure' => (string)($storage['ftp']['secure'] ?? ''),
            'target' => $target,
            'bytes' => $bytes,
            'total' => $total,
            'startedAt' => $startedAt,
            'finishedAt' => $finishedAt,
            'error' => $error,
            'indeterminate' => $indeterminate,
        ];
    },

    'getStorageTarget' => function (array $storage): string {
        $config = (array)($storage[$storage['type'] === StorageSettings::TYPE_S3 ? 's3' : 'ftp'] ?? []);

        if ($storage['type'] === StorageSettings::TYPE_S3) {
            return sprintf('s3://%s/%s', $config['bucket'] ?? '', $config['prefix'] ?? '');
        }

        $protocol = match ($config['secure'] ?? '') {
            StorageSettings::SECURE_SSL => 'ftps',
            StorageSettings::SECURE_SFTP => 'sftp',
            default => 'ftp',
        };

        return sprintf('%s://%s/%s', $protocol, $config['host'] ?? '', $config['path'] ?? '');
    },

    'applyRemoteRetention' => function (StorageInterface $storageObject): ?array {
        $schedule = $this->getSchedule();

        if (empty($schedule['enabled'])) {
            return null;
        }

        $keepCount = (int)($schedule['retentionRemoteCount'] ?? 0);
        $keepDays = (int)($schedule['retentionRemoteDays'] ?? 0);

        if ($keepCount < 1 && $keepDays < 1) {
            return null;
        }

        $files = $storageObject->listFiles();
        $toDelete = (new Retention())->select($files, $keepCount, $keepDays, time());
        $deleted = [];

        foreach ($toDelete as $name) {
            try {
                $storageObject->delete($name);
                $this->forgetUpload($name);
                $deleted[] = $name;
            } catch (\Throwable $e) {
                // A single failure must not stop the cleanup
            }
        }

        return array_values(array_filter($files, static fn(array $file): bool => !in_array($file['name'], $deleted, true)));
    },

    'startRun' => function (string $runId, int $slot): void {
        $now = time();

        $staleRuns = $this->app->dataStorage->find('backup_runs', ['filter' => ['status' => 'running']]);

        foreach ($staleRuns as $stale) {
            if (($stale['runId'] ?? '') !== $runId) {
                $this->interruptRun((string)$stale['runId'], $now);
            }
        }

        $this->updateRun($runId, [
            'status' => 'running',
            'startedAt' => $now,
            'slot' => $slot,
            'finishedAt' => 0,
        ]);
        $this->pruneRuns();
    },

    'finishRun' => function (string $runId, string $status, ?string $file, ?string $error, array $warnings = []): void {
        $this->updateRun($runId, [
            'status' => $status,
            'file' => $file,
            'error' => $error,
            'warnings' => $warnings,
            'finishedAt' => time(),
        ]);
    },

    'pruneRuns' => function (): void {
        $runs = $this->app->dataStorage->find('backup_runs', [
            'filter' => ['status' => ['$nin' => ['queued', 'running']]],
            'sort' => ['createdAt' => -1],
        ]);
        $ids = [];
        $index = 0;

        foreach ($runs as $run) {
            $index++;

            if ($index > 20) {
                $ids[] = $run['_id'];
            }
        }

        if ($ids) {
            $this->app->dataStorage->remove('backup_runs', ['_id' => ['$in' => $ids]]);
        }
    },

    'applyRetention' => function (): int {
        $schedule = $this->getSchedule();

        if (empty($schedule['enabled'])) {
            return 0;
        }

        $keepCount = (int)($schedule['retentionLocalCount'] ?? 0);
        $keepDays = (int)($schedule['retentionLocalDays'] ?? 0);

        if ($keepCount < 1 && $keepDays < 1) {
            return 0;
        }

        try {
            $backups = $this->getBackups(false);
        } catch (\Exception $e) {
            return 0;
        }

        $files = array_map(static fn(array $backup): array => [
            'name' => $backup['name'],
            'time' => (int)$backup['created'],
        ], $backups);
        $deleted = 0;

        foreach ((new Retention())->select($files, $keepCount, $keepDays, time()) as $name) {
            try {
                $this->deleteBackup($name);
                $deleted++;
            } catch (\Exception $e) {
                // A single failure must not stop the cleanup
            }
        }

        return $deleted;
    },

    'getScheduleStatus' => function (): array {
        $schedule = $this->getSchedule();
        $helper = $this->scheduleHelper();
        $now = time();
        $status = [
            'schedule' => $schedule,
            'nextRunAt' => 0,
            'lastRun' => null,
            'workerWaiting' => 0,
            'workerAvailable' => $this->getWorkerState()['available'],
        ];

        if ($schedule['enabled']) {
            if ($schedule['mode'] === Schedule::MODE_WORKER) {
                $job = $this->getScheduleJob();
                $status['nextRunAt'] = (int)($job['available_at'] ?? $helper->getNextRunAt($schedule, $now));
                $isActive = $job !== null && in_array($job['status'] ?? '', ['pending', 'reserved'], true);
                $status['workerWaiting'] = $isActive ? max(0, $now - (int)($job['created_at'] ?? $now)) : 0;
            } else {
                $lastSlotAt = $helper->getLastSlotAt($schedule, $now);
                $status['nextRunAt'] = $helper->getNextRunAt($schedule, $now);
                $status['cronPending'] = $lastSlotAt > 0 && !$this->hasScheduleRunForSlot($lastSlotAt, $schedule['savedAt']);
            }
        }

        $lastRuns = $this->app->dataStorage->find('backup_runs', [
            'filter' => ['source' => 'schedule', 'savedAt' => $schedule['savedAt']],
            'sort' => ['slot' => -1, 'createdAt' => -1],
            'limit' => 5,
        ]);

        foreach ($lastRuns as $run) {
            $run = $this->normalizeRunState($run);

            if (in_array($run['status'] ?? '', ['cancelled', 'queued'], true)) {
                continue;
            }

            $status['lastRun'] = [
                'status' => $run['status'],
                'file' => $run['file'],
                'error' => $run['error'],
                'finishedAt' => $run['finishedAt'],
                'slot' => $run['slot'],
            ];

            break;
        }

        return $status;
    },
]);
