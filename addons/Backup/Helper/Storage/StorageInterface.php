<?php

namespace Backup\Helper\Storage;

interface StorageInterface
{
    public function test(): array;

    public function upload(string $localFile, string $remoteName, ?callable $progress = null): int;

    public function download(string $remoteName, string $localFile, ?callable $progress = null): int;

    public function listFiles(): array;

    public function delete(string $name): void;

    public function getLabel(): string;
}
