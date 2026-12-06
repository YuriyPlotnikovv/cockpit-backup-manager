<?php

namespace Backup\Controller;

use App\Controller\App;
use Backup\Helper\BackupManager;

class Backup extends App
{
    public const QUEUED_WAIT_LIMIT = 120;

    public function before()
    {
        if (!$this->helper('acl')->isAllowed('backup/manage')) {
            $this->stop(401);
        }
    }

    public function index()
    {
        $this->module('backup')->ensureScheduleJob();

        return $this->render('backup:views/index.php');
    }

    public function saveSettings()
    {
        $data = $this->app->request->body;

        $allowedParts = ['Core', 'Site', 'Database'];

        if (!$this->module('backup')->hasSitePart()) {
            $allowedParts = array_values(array_diff($allowedParts, ['Site']));
        }

        $inclusions = array_values(array_intersect(
            is_array($data['inclusions'] ?? null) ? $data['inclusions'] : [],
            $allowedParts
        ));

        if (empty($inclusions)) {
            return $this->jsonResponse(false, t('Please select at least one section to include in the backup'), 400);
        }

        $exclusions = [];

        foreach ((array)($data['exclusions'] ?? null) as $exclusion) {
            if (is_string($exclusion) && trim($exclusion) !== '') {
                $exclusions[] = trim($exclusion);
            }
        }

        $toolPaths = [
            'mongodumpPath' => trim((string)($data['mongodumpPath'] ?? '')),
            'mongorestorePath' => trim((string)($data['mongorestorePath'] ?? '')),
        ];

        foreach (['mongodumpPath' => 'mongodump', 'mongorestorePath' => 'mongorestore'] as $field => $toolName) {
            if ($toolPaths[$field] === '') {
                continue;
            }

            try {
                BackupManager::assertMongoToolPath($toolName, $toolPaths[$field]);
            } catch (\InvalidArgumentException $e) {
                return $this->jsonResponse(false, $e->getMessage(), 400);
            }
        }

        $settingsToSave = [
            'inclusions' => $inclusions,
            'exclusions' => $exclusions,
            'mongodumpPath' => $toolPaths['mongodumpPath'],
            'mongorestorePath' => $toolPaths['mongorestorePath'],
            'siteAvailable' => $this->module('backup')->hasSitePart(),
        ];

        $this->dataStorage->setKey('backup', 'settings', $settingsToSave);

        return $this->jsonResponse(true, t('Settings saved successfully!'));
    }

    public function saveSchedule()
    {
        $data = $this->app->request->body;

        if (!is_array($data)) {
            return $this->jsonResponse(false, t('Invalid schedule data.'), 400);
        }

        try {
            $schedule = $this->module('backup')->saveSchedule($data);

            return $this->jsonResponse(true, t('Schedule saved successfully!'), 200, ['schedule' => $schedule]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to save schedule.') . ' ' . $e->getMessage(), 400);
        }
    }

    public function getScheduleStatus()
    {
        try {
            return $this->jsonResponse(true, t('Schedule status loaded'), 200, $this->module('backup')->getScheduleStatus());
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to load schedule status.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function getStorageSettings()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        try {
            $data = [
                'storage' => $this->module('backup')->getStorageSettings(),
                'availability' => $this->module('backup')->storageFactory()->getAvailability(),
            ];

            return $this->jsonResponse(true, t('Storage settings loaded'), 200, $data);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to load storage settings.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function saveStorage()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        $data = $this->app->request->body;

        if (!is_array($data)) {
            return $this->jsonResponse(false, t('Invalid storage data.'), 400);
        }

        try {
            $this->module('backup')->saveStorageSettings($data);

            return $this->jsonResponse(true, t('Storage settings saved successfully!'), 200, ['storage' => $this->module('backup')->getStorageSettings()]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to save storage settings.'), 400, ['details' => $e->getMessage()]);
        }
    }

    public function testStorage()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        $data = $this->app->request->body;

        if (!is_array($data)) {
            return $this->jsonResponse(false, t('Invalid storage data.'), 400);
        }

        try {
            $result = $this->module('backup')->testStorage($data);
            $extra = isset($result['hostKey']) ? ['hostKey' => $result['hostKey']] : [];

            return $this->jsonResponse($result['ok'], $result['message'], $result['ok'] ? 200 : 422, $extra);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to test the storage connection.'), 400, ['details' => $e->getMessage()]);
        }
    }

    public function forgetHostKey()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        try {
            $this->module('backup')->forgetHostKey();

            return $this->jsonResponse(true, t('The remembered server key is forgotten. It will be remembered again at the next successful connection.'), 200, ['storage' => $this->module('backup')->getStorageSettings()]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to forget the server key.'), 400, ['details' => $e->getMessage()]);
        }
    }

    public function uploadBackup()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        $filename = $this->param('file');

        if (!$filename) {
            return $this->jsonResponse(false, t('The backup file name is not specified.'), 400);
        }

        if (!$this->isValidBackupFilename($filename)) {
            return $this->jsonResponse(false, t('Invalid filename.'), 400);
        }

        try {
            $result = $this->module('backup')->uploadBackup($filename);

            return $this->runResponse($result, t('Upload queued. Waiting for a worker to pick it up...'));
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to queue the upload.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function getRemoteBackups()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        try {
            return $this->jsonResponse(true, t('Remote backups list loaded successfully'), 200, [
                'remoteBackups' => $this->module('backup')->getRemoteBackups(),
            ]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to load remote backups list.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function downloadRemoteBackup()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        $filename = $this->param('file');

        if (!$filename) {
            return $this->jsonResponse(false, t('The backup file name is not specified.'), 400);
        }

        if (!$this->isValidBackupFilename($filename)) {
            return $this->jsonResponse(false, t('Invalid filename.'), 400);
        }

        try {
            $result = $this->module('backup')->downloadRemoteBackup($filename);

            return $this->runResponse($result, t('Download queued. Waiting for a worker to pick it up...'));
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to download the backup from the storage.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function deleteRemoteBackup()
    {
        if (!$this->helper('acl')->isAllowed('backup/storage')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        $filename = $this->param('file');

        if (!$filename) {
            return $this->jsonResponse(false, t('The backup file name is not specified.'), 400);
        }

        if (!$this->isValidBackupFilename($filename)) {
            return $this->jsonResponse(false, t('Invalid filename.'), 400);
        }

        try {
            $this->module('backup')->deleteRemoteBackup($filename);

            return $this->jsonResponse(true, t('The copy has been deleted from the storage.'));
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to delete the backup from the storage.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function getSettings()
    {
        try {
            $settings = $this->module('backup')->getSettings();

            return $this->jsonResponse(true, t('Settings loaded successfully'), 200, $settings);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to load settings.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function checkTools()
    {
        $data = $this->app->request->body;

        if ($this->app->dataStorage->type !== 'mongodb') {
            return $this->jsonResponse(true, '', 200, ['mongoToolsStatus' => []]);
        }

        return $this->jsonResponse(true, '', 200, [
            'mongoToolsStatus' => [
                'mongodump_available' => (bool)$this->helper('backup')->getMongoToolBinary('mongodump', (string)($data['mongodumpPath'] ?? '')),
                'mongorestore_available' => (bool)$this->helper('backup')->getMongoToolBinary('mongorestore', (string)($data['mongorestorePath'] ?? '')),
            ],
        ]);
    }

    public function getBackups()
    {
        try {
            $backups = $this->module('backup')->getBackups();

            return $this->jsonResponse(true, t('Backup list loaded successfully'), 200, ['backups' => $backups]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to load backup list.'), 500, ['details' => $e->getMessage()]);
        }
    }

    protected function runResponse(array $result, string $queuedMessage): array
    {
        return $this->jsonResponse(true, $queuedMessage, 200, [
            'mode' => (string)($result['mode'] ?? 'worker'),
            'runId' => $result['runId'],
        ]);
    }

    public function runJob()
    {
        $runId = (string)$this->param('run');

        if (!preg_match('/^[0-9a-f]{16}$/', $runId)) {
            return $this->jsonResponse(false, t('The run identifier is not specified.'), 400);
        }

        try {
            $type = (string)($this->module('backup')->getRun($runId)['type'] ?? '');
            $permission = [
                'restore' => 'backup/restore',
                'upload' => 'backup/storage',
                'download' => 'backup/storage',
            ][$type] ?? null;

            if ($permission !== null && !$this->helper('acl')->isAllowed($permission)) {
                return $this->jsonResponse(false, t('Permission denied.'), 403);
            }

            $this->module('backup')->runSyncJob($runId);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, $e->getMessage(), 500);
        }

        $run = $this->module('backup')->getRun($runId) ?? [];
        $status = (string)($run['status'] ?? 'failed');
        $type = (string)($run['type'] ?? 'backup');
        $upload = is_array($run['upload'] ?? null) ? $run['upload'] : [];

        return $this->jsonResponse(true, $this->getRunMessage($status, $type, $upload, $run), 200, [
            'run' => $run,
            'runError' => (string)($run['error'] ?? ''),
            'runWarnings' => array_values(array_filter((array)($run['warnings'] ?? []), 'is_string')),
        ]);
    }

    public function createBackup()
    {
        try {
            return $this->runResponse($this->module('backup')->createBackup(), t('Backup queued. Waiting for a worker to pick it up...'));
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to create backup.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function restoreBackup()
    {
        if (!$this->helper('acl')->isAllowed('backup/restore')) {
            return $this->jsonResponse(false, t('Permission denied.'), 403);
        }

        $filename = $this->param('file');

        if (!$filename) {
            return $this->jsonResponse(false, t('The backup file name is not specified.'), 400);
        }

        if (!$this->isValidBackupFilename($filename)) {
            return $this->jsonResponse(false, t('Invalid filename.'), 400);
        }

        try {
            $result = $this->module('backup')->restoreBackup($filename);

            return $this->runResponse($result, t('Restore queued. Waiting for a worker to pick it up...'));
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to restore backup.'), 500, ['details' => t('Recovery error: ') . $e->getMessage()]);
        }
    }

    public function getBackupInfo()
    {
        $filename = $this->param('file');

        if (!$filename || !$this->isValidBackupFilename($filename)) {
            return $this->jsonResponse(false, t('Invalid filename.'), 400);
        }

        try {
            return $this->jsonResponse(true, t('Backup info loaded'), 200, ['info' => $this->module('backup')->getBackupInfo($filename)]);
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to read backup info.'), 500, ['details' => $e->getMessage()]);
        }
    }

    public function getRunStatus()
    {
        $runId = (string)$this->param('run');

        if (!preg_match('/^[0-9a-f]{16}$/', $runId)) {
            return $this->jsonResponse(false, t('The run identifier is not specified.'), 400);
        }

        $run = $this->module('backup')->getRun($runId);

        if ($run === null) {
            return $this->jsonResponse(false, t('No backup run found.'), 404);
        }

        $status = (string)($run['status'] ?? 'queued');
        $type = (string)($run['type'] ?? 'backup');
        $upload = is_array($run['upload'] ?? null) ? $run['upload'] : [];
        $message = $this->getRunMessage($status, $type, $upload, $run);

        if (!$this->helper('acl')->isAllowed('backup/storage') && is_array($run['upload'] ?? null)) {
            unset($run['upload']['target']);
        }

        return $this->jsonResponse(true, $message, 200, [
            'run' => $run,
            'runError' => (string)($run['error'] ?? ''),
            'runWarnings' => array_values(array_filter((array)($run['warnings'] ?? []), 'is_string')),
        ]);
    }

    protected function getRunMessage(string $status, string $type, array $upload, array $run): string
    {
        $uploadStatus = (string)($upload['status'] ?? '');

        if ($status === 'running' && $uploadStatus === 'running') {
            $bytes = (int)($upload['bytes'] ?? 0);
            $total = max(1, (int)($upload['total'] ?? 1));
            $percent = min(100, (int)floor($bytes / $total * 100));

            return $type === 'download'
                ? sprintf(t('Downloading the copy from the storage... %d%% (%s of %s)'), $percent, $this->formatSize($bytes), $this->formatSize($total))
                : sprintf(t('Uploading the backup to the storage... %d%% (%s of %s)'), $percent, $this->formatSize($bytes), $this->formatSize($total));
        }

        if ($type === 'download') {
            return match ($status) {
                'queued' => $this->getQueuedMessage($run, t('Download queued. Waiting for a worker to pick it up...'), t('Downloading the copy from the storage...')),
                'running' => t('Downloading the copy from the storage...'),
                'completed' => t('The copy has been downloaded to this server.'),
                'failed' => t('Failed to download the copy from the storage.'),
                'skipped' => t('The job was skipped because another backup, restore or upload is in progress.'),
                'interrupted' => t('The job was interrupted. Run it again.'),
                default => t('Downloading the copy from the storage...'),
            };
        }

        if ($type === 'upload') {
            return match ($status) {
                'queued' => $this->getQueuedMessage($run, t('Upload queued. Waiting for a worker to pick it up...'), t('Uploading the backup to the storage...')),
                'running' => t('Uploading the backup to the storage...'),
                'completed' => t('The backup has been uploaded to the storage.'),
                'failed' => t('Failed to upload the backup to the storage.'),
                'skipped' => t('The job was skipped because another backup, restore or upload is in progress.'),
                'interrupted' => t('The job was interrupted. Run it again.'),
                default => t('Uploading the backup to the storage...'),
            };
        }

        if ($type === 'restore') {
            $message = t('Restoring the backup... It may take a few minutes');

            if ($status === 'queued') {
                $message = $this->getQueuedMessage($run, t('Backup queued. Waiting for a worker to pick it up...'), t('Restoring the backup... It may take a few minutes'));
            } elseif ($status === 'completed') {
                $message = t('The backup has been restored.');
            } elseif ($status === 'failed') {
                $message = t('Failed to restore backup.');
            } elseif ($status === 'skipped') {
                $message = t('The job was skipped because another backup or restore is in progress.');
            } elseif ($status === 'interrupted') {
                $message = t('The job was interrupted. Run it again.');
            }

            return $message;
        }

        $message = t('Creating a backup... It may take a few minutes');

        if ($status === 'queued') {
            $message = $this->getQueuedMessage($run, t('Backup queued. Waiting for a worker to pick it up...'), $message);
        } elseif ($status === 'completed') {
            $message = match ($uploadStatus) {
                'completed' => t('The backup has been created and uploaded to the storage!'),
                'failed' => t('The backup has been created, but the upload to the storage failed.'),
                default => t('The backup has been created successfully!'),
            };
        } elseif ($status === 'failed') {
            $message = t('Failed to create backup.');
        } elseif ($status === 'skipped') {
            $message = t('The job was skipped because another backup or restore is in progress.');
        } elseif ($status === 'interrupted') {
            $message = t('The job was interrupted. Run it again.');
        }

        return $message;
    }

    protected function getQueuedMessage(array $run, string $default, string $sync): string
    {
        if (!empty($run['sync'])) {
            return $sync;
        }

        $noWorker = !$this->module('backup')->getWorkerState()['available'];

        if ($noWorker || time() - (int)($run['createdAt'] ?? time()) > self::QUEUED_WAIT_LIMIT) {
            return t('Backup is queued, but no worker seems to be processing it. Start the Cockpit worker (php tower app:worker:start) — see the Schedule tab.');
        }

        return $default;
    }

    protected function formatSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $value = (float)$bytes / 1024;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return rtrim(rtrim(number_format($value, 2), '0'), '.') . ' ' . $units[$unit];
    }

    public function deleteBackup()
    {
        $filename = $this->param('file');

        if (!$filename) {
            return $this->jsonResponse(false, t('The backup file name is not specified.'), 400);
        }

        if (!$this->isValidBackupFilename($filename)) {
            return $this->jsonResponse(false, t('Invalid filename.'), 400);
        }

        try {
            if (!$this->module('backup')->deleteBackup($filename)) {
                return $this->jsonResponse(false, t('Failed to delete backup. ') . t('Check the permissions on the backup folder.'), 500);
            }

            return $this->jsonResponse(true, t('The backup has been deleted.'));
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, t('Failed to delete backup. ') . $e->getMessage(), 500);
        }
    }

    public function downloadBackup()
    {
        $filename = $this->param('file');

        if (!$filename) {
            return $this->stop(404);
        }

        if (!$this->isValidBackupFilename($filename)) {
            return $this->stop(404);
        }

        $backupDir = $this->module('backup')->getBackupDir(false);
        $file = $backupDir . '/' . basename($filename);

        if (!file_exists($file)) {
            return $this->stop(404);
        }

        if (!$this->isFileInDirectory($file, $backupDir)) {
            return $this->stop(404);
        }

        $this->sendFile($file, 'application/gzip');

        return true;
    }

    public function downloadRestoreScript()
    {
        $scriptPath = $this->module('backup')->getRestoreScriptPath();
        $this->sendFile($scriptPath, 'application/x-php');

        return true;
    }

    protected function sendFile(string $filePath, string $mimeType): void
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            $this->stop(404);
        }

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        header('Content-Transfer-Encoding: binary');

        if (ob_get_level()) {
            ob_end_clean();
        }

        readfile($filePath);

        exit;
    }

    protected function jsonResponse(bool $success, string $message, int $statusCode = 200, array $data = []): array
    {
        $response = ['success' => $success];
        $response['message'] = $message;

        if (!$success && !empty($data['details'])) {
            $response['details'] = $data['details'];
        }

        if (!empty($data) && !isset($data['details'])) {
            $response = array_merge($response, $data);
        }

        $this->app->response->status = $statusCode;

        return $response;
    }

    protected function isValidBackupFilename(string $filename): bool
    {
        if (!preg_match('/^[a-zA-Z0-9._-]+\.tar\.gz$/', $filename)) {
            return false;
        }

        if (str_contains($filename, '..') || str_contains($filename, '/')) {
            return false;
        }

        return true;
    }

    protected function isFileInDirectory(string $filePath, string $directory): bool
    {
        $realFilePath = realpath($filePath);
        $realDirectory = realpath($directory);

        if ($realFilePath === false || $realDirectory === false) {
            return false;
        }

        $normalizedRealFilePath = str_replace('/', DIRECTORY_SEPARATOR, $realFilePath);
        $normalizedRealDirectory = str_replace('/', DIRECTORY_SEPARATOR, $realDirectory);

        return str_starts_with($normalizedRealFilePath, $normalizedRealDirectory);
    }
}
