<?php

namespace Backup\Helper\Storage;

use Backup\Helper\StorageSettings;
use phpseclib3\Net\SFTP;

class SftpStorage extends AbstractStorage
{
    public const TIMEOUT = 30;

    protected SFTP $client;
    protected string $host;
    protected int $port;
    protected string $user;
    protected string $password;
    protected string $hostKeyFingerprint = '';
    protected string $serverFingerprint = '';
    protected $onHostKeyPinned = null;
    protected bool $connected = false;

    public function __construct(array $config, ?callable $onHostKeyPinned = null)
    {
        parent::__construct($config);

        $this->host = (string)($config['host'] ?? '');
        $this->port = (int)($config['port'] ?? StorageSettings::DEFAULT_SFTP_PORT);
        $this->user = (string)($config['user'] ?? '');
        $this->password = (string)($config['password'] ?? '');
        $this->hostKeyFingerprint = self::normalizeFingerprint((string)($config['hostKey'] ?? ''));
        $this->onHostKeyPinned = $onHostKeyPinned;
    }

    public function __destruct()
    {
        if ($this->connected) {
            $this->client->disconnect();
        }
    }

    public function getLabel(): string
    {
        return 'SFTP';
    }

    public function getServerFingerprint(): string
    {
        return $this->serverFingerprint === '' ? '' : 'SHA256:' . $this->serverFingerprint;
    }

    protected function connect(): SFTP
    {
        if ($this->connected) {
            return $this->client;
        }

        if (!class_exists(SFTP::class)) {
            throw new StorageException(t('The phpseclib library is not available in this Cockpit installation.'));
        }

        try {
            $client = new SFTP($this->host, $this->port, self::TIMEOUT);
        } catch (\Throwable $e) {
            throw new StorageException(sprintf(t('Failed to connect to %s:%d.'), $this->host, $this->port), 0, $e);
        }

        $serverFingerprint = self::getFingerprint($client);

        if ($serverFingerprint === '') {
            $client->disconnect();
            throw new StorageException(t('Failed to read the host key of the SFTP server.'));
        }

        if ($this->hostKeyFingerprint !== '' && !hash_equals($this->hostKeyFingerprint, $serverFingerprint)) {
            $client->disconnect();
            throw new StorageException(t('SFTP host key verification failed: the server key differs from the remembered one. Forget the remembered key in the storage settings if the key of the server was changed on purpose.'));
        }

        try {
            $loggedIn = $client->login($this->user, $this->password);
        } catch (\Throwable $e) {
            $client->disconnect();
            throw new StorageException(sprintf(t('%s connection failed: %s'), 'SFTP', $e->getMessage()), 0, $e);
        }

        if (!$loggedIn) {
            $client->disconnect();
            throw new StorageException(t('SFTP login failed.'));
        }

        $this->client = $client;
        $this->connected = true;
        $this->serverFingerprint = $serverFingerprint;

        if ($this->hostKeyFingerprint === '') {
            $this->hostKeyFingerprint = $serverFingerprint;

            if ($this->onHostKeyPinned !== null) {
                ($this->onHostKeyPinned)($this->getServerFingerprint());
            }
        }

        return $client;
    }

    protected static function normalizeFingerprint(string $fingerprint): string
    {
        return rtrim(str_replace('=', '', trim((string)preg_replace('/^sha256:/i', '', $fingerprint))), '');
    }

    protected static function getFingerprint(SFTP $client): string
    {
        $serverKey = $client->getServerPublicHostKey();

        if (!is_string($serverKey) || strpos($serverKey, ' ') === false) {
            return '';
        }

        [, $encoded] = explode(' ', $serverKey, 2);
        $key = (string)base64_decode($encoded, true);

        return $key === '' ? '' : rtrim(strtr(base64_encode(hash('sha256', $key, true)), '+/', '-_'), '=');
    }

    protected function ensureDirectory(): void
    {
        $client = $this->connect();

        if ($this->path === '') {
            return;
        }

        if (!$client->is_dir($this->path) && !$client->mkdir($this->path, -1, true)) {
            throw new StorageException(sprintf(t('Failed to create the directory on the %s server: %s'), 'SFTP', $this->path));
        }
    }

    protected function put(string $localFile, string $remotePath, ?callable $report): void
    {
        $client = $this->connect();
        $callback = $report === null ? null : static function (int $sent) use ($report): void {
            $report($sent);
        };

        if (!$client->put($remotePath, $localFile, SFTP::SOURCE_LOCAL_FILE, -1, -1, $callback)) {
            throw new StorageException(sprintf(t('Failed to upload the file to the %s server.'), 'SFTP'));
        }
    }

    protected function get(string $remotePath, string $localFile, ?callable $report): void
    {
        $client = $this->connect();
        $callback = $report === null ? null : static function (int $received) use ($report): void {
            $report($received);
        };

        if (!$client->get($remotePath, $localFile, 0, -1, $callback)) {
            throw new StorageException(sprintf(t('Failed to download the file from the %s server.'), 'SFTP'));
        }
    }

    protected function getRemoteSize(string $remotePath): ?int
    {
        $stat = $this->connect()->stat($remotePath);

        return isset($stat['size']) ? (int)$stat['size'] : null;
    }

    protected function listDirectory(): array
    {
        $client = $this->connect();
        $listing = $client->nlist($this->path === '' ? '.' : $this->path);

        if ($listing === false) {
            throw new StorageException(sprintf(t('Failed to read the directory listing on the %s server.'), 'SFTP'));
        }

        $files = [];

        foreach ($listing as $name) {
            $remotePath = $this->path === '' ? $name : $this->path . '/' . $name;

            if (str_starts_with($name, '.') || !$client->is_file($remotePath)) {
                continue;
            }

            $stat = $client->stat($remotePath);

            $files[basename($name)] = [
                'size' => (int)($stat['size'] ?? 0),
                'time' => (int)($stat['mtime'] ?? 0),
            ];
        }

        return $files;
    }

    protected function remove(string $remotePath): void
    {
        if (!$this->connect()->delete($remotePath)) {
            throw new StorageException(sprintf(t('Failed to delete the file on the %s server.'), 'SFTP'));
        }
    }
}
