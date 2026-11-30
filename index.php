<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\EntityFactory;
use App\Models\Product;
use App\Services\ConsoleLogger;
use App\Services\EntityService;
use App\Tasks\ExamAssessment;
use App\Tasks\FinalExamAssessment;
use App\Tasks\Group;
use App\Tasks\Student;
use App\Tasks\TestAssessment;
use App\Tasks\Triangle;
use Faker\Factory;

use function App\Services\applyDiscount;
use function App\Services\calculateLineTotal;
use function App\Services\countCyrillicALetters;
use function App\Services\lastThreeWords;
use function App\Services\shiftArrayRight;

require_once __DIR__.'/vendor/autoload.php';

$faker = Factory::create();
$prices = [];

for ($index = 0; $index < 10; $index++) {
    $prices[] = $faker->randomFloat(2, 100, 5000);
}

$minThreshold = 1000.0;
$filteredPrices = array_values(array_filter(
    $prices,
    static function (float $price) use ($minThreshold): bool {
        return $price >= $minThreshold;
    }
));

$lineTotal = calculateLineTotal(749.99, 2);
$numbers = [12, 4, 9, 1];
$shiftedNumbers = shiftArrayRight($numbers);
$text = 'Монітор, клавіатура, миша, відеокарта';
$lastThreeWords = lastThreeWords($text);
$letterSample = 'Аа, аксесуари';
$letterCount = countCyrillicALetters($letterSample);

$factory = new EntityFactory();
$productEntity = $factory->createEntity('product', [
    'id' => 'GPU-5070',
    'createdAt' => '2026-11-30',
    'name' => 'Відеокарта RTX 5070',
    'price' => 31999.0,
]);
$userEntity = $factory->createEntity('user', [
    'id' => 'USR-12',
    'createdAt' => '2026-11-30',
    'fullName' => 'Валентин Єрохін',
    'email' => 'valentyn@example.com',
]);

$entityService = new EntityService(new ConsoleLogger());

$group = new Group(41, 'КН-41');
$group->addStudent(new Student(1, 'Валентин', 'Єрохін', '2005-05-12'));
$group->addStudent(new Student(2, 'Анастасія', 'Ковальчук', '2005-08-20'));
$foundStudent = $group->searchStudent('Єрохін');

$testAssessment = new TestAssessment('Основи PHP');
$examAssessment = new ExamAssessment('ООП у PHP');
$finalExamAssessment = new FinalExamAssessment('Вебпрограмування');

$triangle = new Triangle(3.0, 4.0, 5.0);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ООП та патерни проєктування у PHP — Лабораторна робота №4</title>
</head>
<body>
    <main>
        <h1>Лабораторна робота №4: ООП у PHP та патерни проєктування (Варіант 12)</h1>

        <section>
            <h2>1. Патерн Singleton (Database)</h2>
            <p>
                <?php
                $db1 = Database::getInstance();
$db2 = Database::getInstance();
echo 'Один і той самий екземпляр підключення: '.($db1 === $db2 ? 'Так (true)' : 'Ні (false)');
?>
            </p>
        </section>

        <section>
            <h2>2. Патерн Factory, Наслідування, Інтерфейс та Трейт</h2>
            <p><?= htmlspecialchars($productEntity->getDetails(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p><?= htmlspecialchars($userEntity->getDetails(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php if ($productEntity instanceof Product) { ?>
                <h3>Експорт товару у JSON (JsonExportTrait):</h3>
                <pre><?= htmlspecialchars($productEntity->exportToJson(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>
            <?php } ?>
        </section>

        <section>
            <h2>3. Патерн Dependency Injection (EntityService + ConsoleLogger)</h2>
            <p><?php $entityService->processEntity($productEntity); ?></p>
            <p><?php $entityService->processEntity($userEntity); ?></p>
        </section>

        <section>
            <h2>4. Індивідуальне завдання — Варіант 12</h2>
            <h3>Композиція класів (Group та Student)</h3>
            <p><?= htmlspecialchars($group->getGroupInfo(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <p>
                Знайдений студент:
                <?= $foundStudent !== null
                    ? htmlspecialchars("{$foundStudent->surname} {$foundStudent->name} (д.н. {$foundStudent->birthday})", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    : 'Не знайдено' ?>
            </p>

            <h3>Ієрархія класів (Випробування → Тест → Іспит → Випускний іспит)</h3>
            <ul>
                <li><?= htmlspecialchars($testAssessment->getDescription(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                <li><?= htmlspecialchars($examAssessment->getDescription(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                <li><?= htmlspecialchars($finalExamAssessment->getDescription(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
            </ul>

            <h3>Інкапсуляція алгоритмів (Triangle з readonly властивостями)</h3>
            <p>
                Сторони трикутника: a = <?= $triangle->a ?>, b = <?= $triangle->b ?>, c = <?= $triangle->c ?> |
                Периметр: <?= number_format($triangle->getPerimeter(), 2, ',', ' ') ?> |
                Площа (формула Герона): <?= number_format($triangle->getArea(), 2, ',', ' ') ?>
            </p>
        </section>

        <hr>

        <h2>Базові операції (Лабораторна робота №3)</h2>

        <?php require __DIR__.'/app/Models/EntityArray.php'; ?>

        <section>
            <h3>Типізовані операції</h3>
            <p>Вартість 2 товарів по 749,99: <?= number_format($lineTotal, 2, ',', ' ') ?> грн</p>
            <?php
try {
    applyDiscount(749.99, 150);
} catch (Throwable $exception) {
    echo '<p>Помилка знижки: '
        .htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        .'</p>';
} finally {
    echo '<p>Завершення спроби розрахунку.</p>';
}
?>
        </section>

        <section>
            <h3>Тестові ціни Faker</h3>
            <p>Згенеровано 10 цін; поріг відбору: <?= number_format($minThreshold, 2, ',', ' ') ?> грн.</p>
            <ul>
                <?php foreach ($filteredPrices as $price) { ?>
                    <li><?= number_format($price, 2, ',', ' ') ?> грн</li>
                <?php } ?>
            </ul>
        </section>

        <section>
            <h3>Алгоритмічні завдання — варіант 12</h3>
            <p>
                Циклічний зсув вправо:
                [<?= implode(', ', $numbers) ?>] →
                [<?= implode(', ', $shiftedNumbers) ?>]
            </p>
            <p>
                Три останні слова:
                <?= htmlspecialchars(implode(', ', $lastThreeWords), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>
            <p>
                Кількість кириличних літер «а» у «<?= htmlspecialchars($letterSample, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>»:
                <?= $letterCount ?>
            </p>
        </section>
    </main>
</body>
</html>