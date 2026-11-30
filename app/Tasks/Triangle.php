<?php

declare(strict_types=1);

namespace App\Tasks;

use InvalidArgumentException;

class Triangle
{
    public readonly float $a;

    public readonly float $b;

    public readonly float $c;

    public function __construct(float $a, float $b, float $c)
    {
        if ($a <= 0 || $b <= 0 || $c <= 0 || ($a + $b <= $c) || ($a + $c <= $b) || ($b + $c <= $a)) {
            throw new InvalidArgumentException('Задані сторони не утворюють коректний трикутник.');
        }

        $this->a = $a;
        $this->b = $b;
        $this->c = $c;
    }

    public function getPerimeter(): float
    {
        return $this->a + $this->b + $this->c;
    }

    public function getArea(): float
    {
        $halfPerimeter = $this->getPerimeter() / 2;

        return sqrt(
            $halfPerimeter
            * ($halfPerimeter - $this->a)
            * ($halfPerimeter - $this->b)
            * ($halfPerimeter - $this->c)
        );
    }
}
