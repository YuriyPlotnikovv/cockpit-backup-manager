<?php

namespace Backup\Helper\Storage;

use Backup\Helper\StorageSettings;

class FtpStorage extends AbstractStorage
{
    public const TIMEOUT = 30;

    protected $connection = null;
    protected string $host;
    protected int $port;
    protected string $user;
    protected string $password;
    protected bool $ssl;
    protected bool $passive;
    protected string $home = '';

    public function __construct(array $config)
    {
        parent::__construct($config);

        $this->host = (string)($config['host'] ?? '');
        $this->port = (int)($config['port'] ?? StorageSettings::DEFAULT_FTP_PORT);
        $this->user = (string)($config['user'] ?? '');
        $this->password = (string)($config['password'] ?? '');
        $this->ssl = ($config['secure'] ?? '') === StorageSettings::SECURE_SSL;
        $this->passive = (bool)($config['passive'] ?? true);
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    public function getLabel(): string
    {
        return $this->ssl ? 'FTPS' : 'FTP';
    }

    protected function connect()
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $connection = $this->ssl
            ? $this->quiet(fn() => ftp_ssl_connect($this->host, $this->port, self::TIMEOUT))
            : $this->quiet(fn() => ftp_connect($this->host, $this->port, self::TIMEOUT));

        if ($connection === false) {
            throw new StorageException(sprintf(t('Failed to connect to %s:%d.'), $this->host, $this->port));
        }

        if (!$this->quiet(fn() => ftp_login($connection, $this->user, $this->password))) {
            $this->quiet(fn() => ftp_close($connection));
            throw new StorageException(t('FTP login failed.'));
        }

        $home = $this->quiet(fn() => ftp_pwd($connection));

        if (!is_string($home) || $home === '') {
            $this->quiet(fn() => ftp_close($connection));
            throw new StorageException(t('Failed to read the current directory on the FTP server.'));
        }

        if (!$this->quiet(fn() => ftp_pasv($connection, $this->passive))) {
            $this->quiet(fn() => ftp_close($connection));
            throw new StorageException(t('Failed to set the FTP transfer mode.'));
        }

        $this->home = rtrim($home, '/');

        return $this->connection = $connection;
    }

    protected function disconnect(): void
    {
        if ($this->connection !== null) {
            $this->quiet(fn() => ftp_close($this->connection));
            $this->connection = null;
        }
    }

    protected function ensureDirectory(): void
    {
        $connection = $this->connect();

        if ($this->path === '') {
            return;
        }

        $current = $this->home;

        foreach (explode('/', $this->path) as $segment) {
            $current .= '/' . $segment;

            if ($this->quiet(fn() => ftp_chdir($connection, $current))) {
                continue;
            }

            if (!$this->quiet(fn() => ftp_mkdir($connection, $current)) || !$this->quiet(fn() => ftp_chdir($connection, $current))) {
                throw new StorageException(sprintf(t('Failed to create the directory on the %s server: %s'), 'FTP', $current));
            }
        }
    }

    protected function put(string $localFile, string $remotePath, ?callable $report): void
    {
        $name = basename($remotePath);

        if (!$this->quiet(fn() => ftp_put($this->connection, $name, $localFile, FTP_BINARY))) {
            throw new StorageException(sprintf(t('Failed to upload the file to the %s server.'), 'FTP'));
        }
    }

    protected function get(string $remotePath, string $localFile, ?callable $report): void
    {
        if (!$this->quiet(fn() => ftp_get($this->connection, $localFile, basename($remotePath), FTP_BINARY))) {
            throw new StorageException(sprintf(t('Failed to download the file from the %s server.'), 'FTP'));
        }
    }

    protected function getRemoteSize(string $remotePath): ?int
    {
        $size = $this->quiet(fn() => ftp_size($this->connection, basename($remotePath)));

        return $size === -1 || $size === false ? null : $size;
    }

    protected function remove(string $remotePath): void
    {
        $this->connect();

        if (!$this->quiet(fn() => ftp_delete($this->connection, basename($remotePath)))) {
            throw new StorageException(sprintf(t('Failed to delete the file on the %s server.'), 'FTP'));
        }
    }

    protected function listDirectory(): array
    {
        $listing = $this->quiet(fn() => ftp_nlist($this->connection, '.'));

        if ($listing === false) {
            throw new StorageException(sprintf(t('Failed to read the directory listing on the %s server.'), 'FTP'));
        }

        $files = [];

        foreach ($listing as $entry) {
            $name = basename($entry);

            if (str_starts_with($name, '.')) {
                continue;
            }

            $size = $this->quiet(fn() => ftp_size($this->connection, $name));
            $time = $this->quiet(fn() => ftp_mdtm($this->connection, $name));

            if ($size === false || $size === -1) {
                continue;
            }

            $files[$name] = ['size' => $size, 'time' => ($time === false || $time === -1) ? 0 : $time];
        }

        return $files;
    }
}
