<?php

declare(strict_types=1);

namespace App\Tasks;

abstract class Assessment
{
    public function __construct(
        protected string $title
    )
    {
    }

    abstract public function getPassingScore(): int;

    public function getDescription(): string
    {
        return "{$this->title} (мінімальний прохідний бал: {$this->getPassingScore()})";
    }
}
