<?php

namespace Backup\Helper\Storage;

use Psr\Http\Message\StreamInterface;

class ProgressStream implements StreamInterface
{
    protected int $sent = 0;
    protected float $lastReportedAt = 0.0;

    protected $progress;

    public function __construct(
        protected readonly StreamInterface $stream,
        ?callable                          $progress = null,
        protected readonly int             $throttleMicroseconds = 1000000,
    )
    {
        $this->progress = $progress;
    }

    public function __toString(): string
    {
        return $this->stream->__toString();
    }

    public function close(): void
    {
        $this->stream->close();
    }

    public function detach()
    {
        return $this->stream->detach();
    }

    public function getSize(): ?int
    {
        return $this->stream->getSize();
    }

    public function tell(): int
    {
        return $this->stream->tell();
    }

    public function eof(): bool
    {
        return $this->stream->eof();
    }

    public function isSeekable(): bool
    {
        return $this->stream->isSeekable();
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function rewind(): void
    {
        $this->seek(0);
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        $this->stream->seek($offset, $whence);

        if ($this->stream->tell() === 0) {
            $this->sent = 0;
        }
    }

    public function isReadable(): bool
    {
        return $this->stream->isReadable();
    }

    public function write(string $string): int
    {
        throw new \RuntimeException('The upload stream is read-only.');
    }

    public function read(int $length): string
    {
        $chunk = $this->stream->read($length);

        if ($chunk === '') {
            return '';
        }

        $this->sent += strlen($chunk);
        $total = $this->getTotal();
        $now = microtime(true);

        if ($this->progress !== null && ($this->sent >= $total || $now - $this->lastReportedAt >= $this->throttleMicroseconds / 1000000)) {
            $this->lastReportedAt = $now;
            ($this->progress)($this->sent, $total);
        }

        return $chunk;
    }

    public function getContents(): string
    {
        return $this->read($this->getTotal() - $this->tell());
    }

    public function getMetadata(?string $key = null)
    {
        return $this->stream->getMetadata($key);
    }

    public function getSent(): int
    {
        return $this->sent;
    }

    protected function getTotal(): int
    {
        return (int)$this->getSize();
    }
}
