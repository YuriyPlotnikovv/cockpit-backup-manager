<?php

namespace Backup\Helper\Storage;

class Retention
{
    public const SECONDS_PER_DAY = 86400;

    public function select(array $files, int $keepCount, int $keepDays, int $now): array
    {
        if ($keepCount < 1 && $keepDays < 1) {
            return [];
        }

        $files = array_values($files);
        $toDelete = [];

        foreach ($files as $file) {
            if ($this->getTime($file) > 0 && $keepDays > 0 && ($now - $this->getTime($file)) > $keepDays * self::SECONDS_PER_DAY) {
                $toDelete[] = $file['name'];
            }
        }

        if ($keepCount > 0) {
            $known = array_filter($files, fn(array $file): bool => $this->getTime($file) > 0);
            usort($known, static fn(array $a, array $b): int => $b['time'] <=> $a['time']);

            foreach (array_slice($known, $keepCount) as $file) {
                $toDelete[] = $file['name'];
            }
        }

        return array_values(array_unique($toDelete));
    }

    protected function getTime(array $file): int
    {
        return (int)($file['time'] ?? 0);
    }
}
