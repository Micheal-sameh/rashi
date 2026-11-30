<?php

namespace App\Exports\Concerns;

trait SanitizesCells
{
    protected function safeCell($value)
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    protected function safeRow(array $row): array
    {
        return array_map(fn ($cell) => $this->safeCell($cell), $row);
    }

    protected function safeRows(array $rows): array
    {
        return array_map(fn ($row) => $this->safeRow($row), $rows);
    }
}
