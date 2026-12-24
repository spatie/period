<?php

namespace Spatie\Period;

trait IterableImplementation
{
    protected $position = 0;

    public function offsetGet(mixed $offset): mixed
    {
        return $this->periods[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (is_null($offset)) {
            $this->periods[] = $value;

            return;
        }

        $this->periods[$offset] = $value;
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->periods);
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->periods[$offset]);
    }

    public function next(): void
    {
        $this->position++;
    }

    public function key(): mixed
    {
        return $this->position;
    }

    public function valid(): bool
    {
        if (array_key_exists($this->position, $this->periods)) {
            return true;
        }

        if (array_is_list($this->periods)) {
            return false;
        }

        if ($this->position < PHP_INT_MAX && array_key_exists($this->position + 1, $this->periods)) {
            $this->position++;

            return true;
        }

        // Keys can be inserted out of order. Find the smallest remaining integer key.
        $next = null;

        foreach ($this->periods as $key => $_) {
            if (is_int($key) && $key > $this->position && ($next === null || $key < $next)) {
                $next = $key;
            }
        }

        if ($next === null) {
            return false;
        }

        $this->position = $next;

        return true;
    }

    public function rewind(): void
    {
        $this->position = 0;
    }

    public function count(): int
    {
        return count($this->periods);
    }
}
