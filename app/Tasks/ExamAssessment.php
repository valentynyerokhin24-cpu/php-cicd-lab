<?php

declare(strict_types=1);

namespace App\Tasks;

class ExamAssessment extends TestAssessment
{
    public function getPassingScore(): int
    {
        return parent::getPassingScore() + 15;
    }

    public function getDescription(): string
    {
        return 'Іспит — '.parent::getDescription();
    }
}
