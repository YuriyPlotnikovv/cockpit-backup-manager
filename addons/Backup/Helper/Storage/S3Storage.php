<?php

namespace Backup\Helper\Storage;

use Aws\Exception\AwsException;
use Aws\S3\Exception\S3MultipartUploadException;
use Aws\S3\S3Client;
use GuzzleHttp\Psr7\Utils;

class S3Storage extends AbstractStorage
{
    public const CONNECT_TIMEOUT = 10;
    public const REQUEST_TIMEOUT = 1800;
    public const RETRIES = 3;
    public const LIST_PAGE_SIZE = 1000;
    public const CONTENT_TYPE = 'application/gzip';
    public const MULTIPART_PART_SIZE = 16777216;
    public const MULTIPART_CONCURRENCY = 3;

    protected S3Client $client;
    protected string $bucket;

    public function __construct(array $config)
    {
        parent::__construct($config);

        $this->bucket = (string)($config['bucket'] ?? '');
        $clientConfig = [
            'region' => (string)($config['region'] ?? ''),
            'version' => 'latest',
            'endpoint' => trim((string)($config['endpoint'] ?? '')),
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => (string)($config['accessKey'] ?? ''),
                'secret' => (string)($config['secretKey'] ?? ''),
            ],
            'http' => [
                'connect_timeout' => self::CONNECT_TIMEOUT,
                'timeout' => self::REQUEST_TIMEOUT,
            ],
            'retries' => self::RETRIES,
        ];

        try {
            $this->client = new S3Client($clientConfig);
        } catch (\InvalidArgumentException $e) {
            throw new StorageException(sprintf(t('Invalid S3 configuration: %s'), $e->getMessage()), 0, $e);
        }
    }

    public function getLabel(): string
    {
        return 'S3';
    }

    protected function ensureDirectory(): void
    {
        // S3 has no directories: a prefix is created by the first object
    }

    protected function put(string $localFile, string $remotePath, ?callable $report): void
    {
        $stream = $this->openStream($localFile, $report);

        try {
            $this->client->upload($this->bucket, $remotePath, $stream, 'private', [
                'params' => ['ContentType' => self::CONTENT_TYPE],
                'part_size' => self::MULTIPART_PART_SIZE,
                'concurrency' => self::MULTIPART_CONCURRENCY,
            ]);
        } catch (S3MultipartUploadException $e) {
            $this->abortUpload($remotePath, $e);
            throw $this->toStorageException($e);
        } catch (AwsException $e) {
            throw $this->toStorageException($e);
        } finally {
            $stream->close();
        }
    }

    protected function get(string $remotePath, string $localFile, ?callable $report): void
    {
        $params = [
            'Bucket' => $this->bucket,
            'Key' => $remotePath,
            'SaveAs' => $localFile,
        ];

        if ($report !== null) {
            $params['@http'] = [
                'progress' => static function ($downloadTotal, $downloaded) use ($report): void {
                    $report((int)$downloaded);
                },
            ];
        }

        try {
            $this->client->getObject($params);
        } catch (AwsException $e) {
            throw $this->toStorageException($e);
        }
    }

    protected function openStream(string $localFile, ?callable $report): ProgressStream
    {
        $resource = fopen($localFile, 'rb');

        if ($resource === false) {
            throw new StorageException(sprintf(t('Failed to open the file for reading: %s'), $localFile));
        }

        return new ProgressStream(Utils::streamFor($resource), $report);
    }

    protected function abortUpload(string $remotePath, S3MultipartUploadException $e): void
    {
        $uploadId = (string)($e->getState()->getId()['upload_id'] ?? $e->getState()->getId()['UploadId'] ?? '');

        if ($uploadId === '') {
            return;
        }

        try {
            $this->client->abortMultipartUpload([
                'Bucket' => $this->bucket,
                'Key' => $remotePath,
                'UploadId' => $uploadId,
            ]);
        } catch (AwsException $abortException) {
            // The cleanup is best-effort: the original error matters more
        }
    }

    protected function toStorageException(\Throwable $e): StorageException
    {
        if ($e instanceof StorageException) {
            return $e;
        }

        if ($e instanceof AwsException) {
            $message = $e->getAwsErrorMessage() ?: $e->getAwsErrorCode() ?: $e->getMessage();

            return new StorageException(sprintf(t('S3: %s'), $message), 0, $e);
        }

        return new StorageException(sprintf(t('S3: %s'), $e->getMessage()), 0, $e);
    }

    protected function getRemoteSize(string $remotePath): ?int
    {
        try {
            $result = $this->client->headObject(['Bucket' => $this->bucket, 'Key' => $remotePath]);

            return isset($result['ContentLength']) ? (int)$result['ContentLength'] : null;
        } catch (AwsException $e) {
            throw $this->toStorageException($e);
        }
    }

    protected function remove(string $remotePath): void
    {
        try {
            $this->client->deleteObject(['Bucket' => $this->bucket, 'Key' => $remotePath]);
        } catch (AwsException $e) {
            throw $this->toStorageException($e);
        }
    }

    protected function listDirectory(): array
    {
        $files = [];
        $params = [
            'Bucket' => $this->bucket,
            'MaxKeys' => self::LIST_PAGE_SIZE,
        ];

        if ($this->path !== '') {
            $params['Prefix'] = $this->path . '/';
        }

        try {
            do {
                $result = $this->client->listObjectsV2($params);
                $contents = $result['Contents'] ?? [];

                foreach ($contents as $object) {
                    $key = (string)($object['Key'] ?? '');

                    if ($key === '' || substr_count($key, '/') > substr_count($this->path . '/', '/')) {
                        continue;
                    }

                    $files[basename($key)] = [
                        'size' => (int)($object['Size'] ?? 0),
                        'time' => isset($object['LastModified']) ? (int)($object['LastModified']->getTimestamp()) : 0,
                    ];
                }

                $token = (string)($result['NextContinuationToken'] ?? '');
                $params['ContinuationToken'] = $token;
            } while ($token !== '');
        } catch (AwsException $e) {
            throw $this->toStorageException($e);
        }

        return $files;
    }
}
