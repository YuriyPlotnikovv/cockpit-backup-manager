<?php

namespace Backup\Helper\Storage;

use Backup\Helper\StorageSettings;

class StorageFactory
{
    public function getAvailability(): array
    {
        $ftp = extension_loaded('ftp');

        return [
            's3' => class_exists(\Aws\S3\S3Client::class),
            'ftp' => $ftp,
            'ftps' => $ftp && extension_loaded('openssl'),
            'sftp' => class_exists(\phpseclib3\Net\SFTP::class),
        ];
    }

    public function create(array $settings, ?callable $onHostKeyPinned = null): StorageInterface
    {
        $type = (string)($settings['type'] ?? StorageSettings::TYPE_NONE);
        $availability = $this->getAvailability();

        if ($type === StorageSettings::TYPE_NONE) {
            throw new StorageException(t('The remote storage is not configured.'));
        }

        if (!isset($availability[$type]) || !$availability[$type]) {
            throw new StorageException(sprintf(t('The storage type "%s" is not available on this server.'), $type));
        }

        $config = $this->buildConfig($type, $settings);

        return match ($type) {
            StorageSettings::TYPE_S3 => new S3Storage($config),
            default => $this->createFtpStorage($config, $availability, $onHostKeyPinned),
        };
    }

    protected function createFtpStorage(array $config, array $availability, ?callable $onHostKeyPinned): StorageInterface
    {
        $secure = (string)($config['secure'] ?? StorageSettings::SECURE_NONE);
        $mode = $secure === StorageSettings::SECURE_SFTP ? 'sftp' : ($secure === StorageSettings::SECURE_SSL ? 'ftps' : 'ftp');

        if (empty($availability[$mode])) {
            throw new StorageException(sprintf(t('The storage type "%s" is not available on this server.'), $mode));
        }

        return $secure === StorageSettings::SECURE_SFTP
            ? new SftpStorage($config, $onHostKeyPinned)
            : new FtpStorage($config);
    }

    protected function buildConfig(string $type, array $settings): array
    {
        $config = (array)($settings[$type === StorageSettings::TYPE_S3 ? 's3' : 'ftp'] ?? []);
        $config['path'] = $type === StorageSettings::TYPE_S3
            ? (string)($config['prefix'] ?? '')
            : (string)($config['path'] ?? '');

        return $config;
    }
}
