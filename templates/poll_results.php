<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты опроса</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <div class="poll-results">
        <h1>Результаты опроса</h1>
        <?php if (!empty($stats)): ?>
            <h2><?= htmlspecialchars($stats['title'] ?? '') ?></h2>
            <p><b>Статус:</b> <?= htmlspecialchars($stats['status'] ?? '') ?></p>
            <p><b>Участников:</b> <?= (int)($stats['total_participants'] ?? 0) ?>, <b>Завершили:</b> <?= (int)($stats['completed_participants'] ?? 0) ?></p>
            <p><b>Вопросов:</b> <?= (int)($stats['total_questions'] ?? 0) ?>, <b>Ответов:</b> <?= (int)($stats['total_responses'] ?? 0) ?></p>
            <p><b>Процент завершения:</b> <?= (float)($stats['completion_rate'] ?? 0) ?>%</p>
            <p><b>Среднее время прохождения:</b> <?= (int)($stats['avg_completion_time'] ?? 0) ?> сек.</p>
        <?php else: ?>
            <div>Нет данных для отображения результатов.</div>
        <?php endif; ?>
        <a href="admin.php">Назад к списку опросов</a>
    </div>
</body>
</html>