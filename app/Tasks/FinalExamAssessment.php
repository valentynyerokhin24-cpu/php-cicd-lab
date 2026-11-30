<?php

declare(strict_types=1);

namespace App\Tasks;

class FinalExamAssessment extends ExamAssessment
{
    public function getPassingScore(): int
    {
        return parent::getPassingScore() + 15;
    }

    public function getDescription(): string
    {
        return 'Випускний іспит — '.parent::getDescription();
    }
}
