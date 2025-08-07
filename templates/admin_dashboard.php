<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель | ОпросМастер</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <div class="admin-dashboard">
        <h1>Админ-панель</h1>
        <a href="admin.php?action=logout" class="btn">Выйти</a>
        <h2>Список опросов</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Статус</th>
                <th>Создан</th>
                <th>Действия</th>
            </tr>
            <?php if (!empty($polls)): ?>
                <?php foreach ($polls as $poll): ?>
                    <tr>
                        <td><?= (int)$poll['id'] ?></td>
                        <td><?= htmlspecialchars($poll['title']) ?></td>
                        <td><?= htmlspecialchars($poll['status']) ?></td>
                        <td><?= htmlspecialchars($poll['created_at']) ?></td>
                        <td>
                            <a href="admin.php?action=results&poll_id=<?= (int)$poll['id'] ?>">Статистика</a> |
                            <a href="admin.php?action=export_csv&poll_id=<?= (int)$poll['id'] ?>">CSV</a> |
                            <a href="admin.php?action=export_json&poll_id=<?= (int)$poll['id'] ?>">JSON</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">Опросов нет</td></tr>
            <?php endif; ?>
        </table>
    </div>
</body>
</html>