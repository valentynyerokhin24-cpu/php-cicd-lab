<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;

class ConsoleLogger implements LoggerInterface
{
    public function log(string $message): void
    {
        echo '[CONSOLE LOG] '.htmlspecialchars($message, ENT_QUOTES, 'UTF-8').'<br>';
    }
}
