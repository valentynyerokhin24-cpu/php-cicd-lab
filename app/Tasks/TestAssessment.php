<?php

declare(strict_types=1);

namespace App\Tasks;

class TestAssessment extends Assessment
{
    public function getPassingScore(): int
    {
        return 60;
    }

    public function getDescription(): string
    {
        return 'Тест — '.parent::getDescription();
    }
}
