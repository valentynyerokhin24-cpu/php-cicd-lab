<?php

declare(strict_types=1);

namespace App\Tasks;

class Group
{
    /**
     * @param  array<int, Student>  $students
     */
    public function __construct(
        private int $group_id,
        private string $name,
        private array $students = []
    )
    {
    }

    public function addStudent(Student $student): void
    {
        $this->students[$student->id] = $student;
    }

    public function removeStudent(int $id): bool
    {
        if (!isset($this->students[$id])) {
            return false;
        }

        unset($this->students[$id]);

        return true;
    }

    public function searchStudent(string $query): ?Student
    {
        foreach ($this->students as $student) {
            if (mb_stripos($student->name, $query) !== false || mb_stripos($student->surname, $query) !== false) {
                return $student;
            }
        }

        return null;
    }

    /**
     * @return array<int, Student>
     */
    public function getStudents(): array
    {
        return array_values($this->students);
    }

    public function getGroupInfo(): string
    {
        return "Група #{$this->group_id} ({$this->name}), студентів: ".count($this->students);
    }
}
