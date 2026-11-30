<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Core\EntityFactory;
use App\Models\Product;
use App\Services\EntityService;
use App\Services\FileLogger;
use App\Tasks\ExamAssessment;
use App\Tasks\FinalExamAssessment;
use App\Tasks\Group;
use App\Tasks\Student;
use App\Tasks\TestAssessment;
use App\Tasks\Triangle;
use PHPUnit\Framework\TestCase;

class OopArchitectureTest extends TestCase
{
    public function test_singleton_returns_same_instance(): void
    {
        ob_start();
        $db1 = Database::getInstance();
        $db2 = Database::getInstance();
        ob_end_clean();

        $this->assertSame($db1, $db2);
    }

    public function test_factory_and_json_export(): void
    {
        $factory = new EntityFactory();
        $product = $factory->createEntity('product', [
            'id' => 'P-100',
            'createdAt' => '2026-11-30',
            'name' => 'SSD 1TB',
            'price' => 3200.0,
        ]);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertStringContainsString('SSD 1TB', $product->exportToJson());
    }

    public function test_dependency_injection_in_entity_service(): void
    {
        $factory = new EntityFactory();
        $user = $factory->createEntity('user', [
            'id' => 'U-10',
            'createdAt' => '2026-11-30',
            'fullName' => 'Валентин Єрохін',
            'email' => 'valentyn@example.com',
        ]);

        $service = new EntityService(new FileLogger());
        ob_start();
        $details = $service->processEntity($user);
        $output = (string) ob_get_clean();

        $this->assertStringContainsString('Валентин Єрохін', $details);
        $this->assertStringContainsString('[FILE LOG]', $output);
    }

    public function test_variant_12_tasks(): void
    {
        $group = new Group(41, 'КН-41');
        $group->addStudent(new Student(1, 'Валентин', 'Єрохін', '2005-05-12'));
        $this->assertNotNull($group->searchStudent('Єрохін'));

        $test = new TestAssessment('PHP');
        $exam = new ExamAssessment('PHP');
        $final = new FinalExamAssessment('PHP');
        $this->assertSame(60, $test->getPassingScore());
        $this->assertSame(75, $exam->getPassingScore());
        $this->assertSame(90, $final->getPassingScore());

        $triangle = new Triangle(3.0, 4.0, 5.0);
        $this->assertSame(12.0, $triangle->getPerimeter());
        $this->assertSame(6.0, $triangle->getArea());
    }
}