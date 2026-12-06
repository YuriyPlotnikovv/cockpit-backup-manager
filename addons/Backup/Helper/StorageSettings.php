<?php

namespace Backup\Helper;

use Exception;

class StorageSettings
{
    public const TYPE_NONE = 'none';
    public const TYPE_S3 = 's3';
    public const TYPE_FTP = 'ftp';
    public const TYPES = [self::TYPE_NONE, self::TYPE_S3, self::TYPE_FTP];
    public const SECURE_NONE = 'none';
    public const SECURE_SSL = 'ssl';
    public const SECURE_SFTP = 'sftp';
    public const SECURE_TYPES = [self::SECURE_NONE, self::SECURE_SSL, self::SECURE_SFTP];
    public const MIN_PORT = 1;
    public const MAX_PORT = 65535;
    public const DEFAULT_FTP_PORT = 21;
    public const DEFAULT_SFTP_PORT = 22;
    public const DEFAULTS = [
        'type' => self::TYPE_NONE,
        'autoUploadScheduled' => true,
        'autoUploadManual' => false,
        's3' => [
            'endpoint' => '',
            'region' => 'us-east-1',
            'bucket' => '',
            'accessKey' => '',
            'secretKey' => '',
            'prefix' => '',
        ],
        'ftp' => [
            'secure' => self::SECURE_NONE,
            'host' => '',
            'port' => self::DEFAULT_FTP_PORT,
            'user' => '',
            'password' => '',
            'hostKey' => '',
            'path' => '',
            'passive' => true,
        ],
    ];

    protected const SECRET_FIELDS = [
        's3' => ['accessKey', 'secretKey'],
        'ftp' => ['password'],
    ];
    protected const REQUIRED_FIELDS = [
        self::TYPE_S3 => ['s3' => ['endpoint', 'region', 'bucket', 'accessKey', 'secretKey']],
        self::TYPE_FTP => ['ftp' => ['host', 'user', 'password']],
    ];

    public static function getDefaultPort(string $secure): int
    {
        return $secure === self::SECURE_SFTP ? self::DEFAULT_SFTP_PORT : self::DEFAULT_FTP_PORT;
    }

    public function mergeSecrets(array $input, array $current): array
    {
        foreach (self::SECRET_FIELDS as $section => $fields) {
            foreach ($fields as $field) {
                $submitted = $input[$section][$field] ?? null;

                if (is_string($submitted) && trim($submitted) !== '') {
                    continue;
                }

                $stored = $current[$section][$field] ?? null;

                if (is_string($stored) && $stored !== '') {
                    $input[$section][$field] = $stored;
                }
            }
        }

        return $input;
    }

    public function mergeHostKey(array $input, array $current): array
    {
        $submitted = trim((string)($input['ftp']['hostKey'] ?? ''));
        $stored = (string)($current['ftp']['hostKey'] ?? '');

        if ($submitted === '') {
            $submitted = $stored;
        }

        $sameServer = ($input['ftp']['host'] ?? '') === ($current['ftp']['host'] ?? '')
            && (int)($input['ftp']['port'] ?? 0) === (int)($current['ftp']['port'] ?? 0);

        $input['ftp']['hostKey'] = $sameServer ? $submitted : ($submitted === $stored ? '' : $submitted);

        return $input;
    }

    public function normalizeStored(array $settings): array
    {
        unset($settings['autoUpload']);

        $settings = array_merge(self::DEFAULTS, $settings);
        $settings['ftp'] = array_merge(self::DEFAULTS['ftp'], (array)$settings['ftp']);

        return $settings;
    }

    public function normalizeSettings(array $input): array
    {
        $settings = array_merge(self::DEFAULTS, array_intersect_key($input, self::DEFAULTS));

        if (!in_array($settings['type'], self::TYPES, true)) {
            throw new Exception(sprintf(t('Unknown storage type: %s'), is_scalar($settings['type']) ? (string)$settings['type'] : gettype($settings['type'])));
        }

        $settings['autoUploadScheduled'] = filter_var($settings['autoUploadScheduled'], FILTER_VALIDATE_BOOLEAN);
        $settings['autoUploadManual'] = filter_var($settings['autoUploadManual'], FILTER_VALIDATE_BOOLEAN);
        $settings['s3'] = $this->normalizeSection($settings['s3'], self::DEFAULTS['s3']);
        $settings['ftp'] = $this->normalizeSection($settings['ftp'], ['port' => ''] + self::DEFAULTS['ftp']);

        if (!in_array($settings['ftp']['secure'], self::SECURE_TYPES, true)) {
            throw new Exception(sprintf(t('Unknown connection security: %s'), is_scalar($settings['ftp']['secure']) ? (string)$settings['ftp']['secure'] : gettype($settings['ftp']['secure'])));
        }

        $settings['ftp']['port'] = $this->normalizePort($settings['ftp']['port'], self::getDefaultPort($settings['ftp']['secure']));
        $settings['ftp']['passive'] = filter_var($settings['ftp']['passive'], FILTER_VALIDATE_BOOLEAN);

        $settings['s3']['prefix'] = $this->normalizePath($settings['s3']['prefix']);
        $settings['ftp']['path'] = $this->normalizePath($settings['ftp']['path']);

        $settings['savedAt'] = time();

        $this->assertRequiredFields($settings);

        return $settings;
    }

    public function getSecretFields(): array
    {
        return self::SECRET_FIELDS;
    }

    protected function normalizeSection(mixed $value, array $defaults): array
    {
        if (!is_array($value)) {
            return $defaults;
        }

        $section = [];

        foreach ($defaults as $field => $default) {
            $fieldValue = $value[$field] ?? $default;
            $section[$field] = is_scalar($fieldValue) ? trim((string)$fieldValue) : $default;
        }

        return $section;
    }

    protected function normalizePort(mixed $value, int $default): int
    {
        if ($value === '' || $value === null) {
            return $default;
        }

        $port = filter_var($value, FILTER_VALIDATE_INT);

        if ($port === false || $port < self::MIN_PORT || $port > self::MAX_PORT) {
            throw new Exception(sprintf(t('Invalid port: %s'), is_scalar($value) ? (string)$value : gettype($value)));
        }

        return $port;
    }

    protected function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = trim(preg_replace('#/+#', '/', $path), '/');

        return $path;
    }

    protected function normalizeInteger(mixed $value, int $min, int $max): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        if ($integer === false) {
            return $min;
        }

        return min(max($integer, $min), $max);
    }

    protected function assertRequiredFields(array $settings): void
    {
        $required = self::REQUIRED_FIELDS[$settings['type']] ?? [];

        foreach ($required as $section => $fields) {
            foreach ($fields as $field) {
                if (($settings[$section][$field] ?? '') === '') {
                    throw new Exception(sprintf(t('The field "%s" is required for the storage type "%s".'), $section . '.' . $field, $settings['type']));
                }
            }
        }
    }
}
