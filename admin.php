<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Poll Bot Admin</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .stats { background: #e7f3ff; padding: 15px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🤖 Poll Bot Administration</h1>
    
    <?php
    require_once 'database.php';
    $db = new Database();
    $pdo = $db->getPDO();
    
    // Общая статистика
    $stats = $pdo->query("
        SELECT 
            COUNT(DISTINCT u.user_id) as total_users,
            COUNT(DISTINCT p.id) as total_polls,
            COUNT(DISTINCT CASE WHEN p.status = 'active' THEN p.id END) as active_polls,
            COUNT(DISTINCT r.id) as total_responses
        FROM users u
        LEFT JOIN polls p ON u.user_id = p.creator_id
        LEFT JOIN responses r ON u.user_id = r.user_id
    ")->fetch(PDO::FETCH_ASSOC);
    ?>
    
    <div class="stats">
        <h3>📊 Общая статистика</h3>
        <p><strong>Всего пользователей:</strong> <?= $stats['total_users'] ?></p>
        <p><strong>Всего опросов:</strong> <?= $stats['total_polls'] ?></p>
        <p><strong>Активных опросов:</strong> <?= $stats['active_polls'] ?></p>
        <p><strong>Всего ответов:</strong> <?= $stats['total_responses'] ?></p>
    </div>
    
    <h3>📋 Последние опросы</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Создатель</th>
            <th>Статус</th>
            <th>Участников</th>
            <th>Создан</th>
            <th>Действия</th>
        </tr>
        <?php
        $polls = $pdo->query("
            SELECT 
                p.*,
                u.first_name,
                u.username,
                COUNT(DISTINCT pp.user_id) as participants
            FROM polls p
            LEFT JOIN users u ON p.creator_id = u.user_id
            LEFT JOIN poll_participants pp ON p.id = pp.poll_id
            GROUP BY p.id
            ORDER BY p.created_at DESC
            LIMIT 20
        ");
        
        while ($poll = $polls->fetch(PDO::FETCH_ASSOC)): ?>
        <tr>
            <td><?= $poll['id'] ?></td>
            <td><?= htmlspecialchars($poll['title']) ?></td>
            <td><?= htmlspecialchars($poll['first_name'] ?: $poll['username'] ?: 'Unknown') ?></td>
            <td><?= $poll['status'] ?></td>
            <td><?= $poll['participants'] ?></td>
            <td><?= date('d.m.Y H:i', strtotime($poll['created_at'])) ?></td>
            <td>
                <a href="?view_poll=<?= $poll['id'] ?>">Просмотреть</a> |
                <a href="?export_poll=<?= $poll['id'] ?>">Экспорт</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    
    <?php
    // Просмотр конкретного опроса
    if (isset($_GET['view_poll'])) {
        $poll_id = (int)$_GET['view_poll'];
        $poll = $pdo->prepare("SELECT * FROM polls WHERE id = ?");
        $poll->execute([$poll_id]);
        $poll_data = $poll->fetch(PDO::FETCH_ASSOC);
        
        if ($poll_data) {
            echo "<h3>📋 Опрос: " . htmlspecialchars($poll_data['title']) . "</h3>";
            
            // Вопросы
            $questions = $pdo->prepare("SELECT * FROM questions WHERE poll_id = ? ORDER BY question_order");
            $questions->execute([$poll_id]);
            
            while ($question = $questions->fetch(PDO::FETCH_ASSOC)) {
                echo "<h4>❓ " . htmlspecialchars($question['question_text']) . "</h4>";
                
                if ($question['question_type'] === 'text') {
                    // Текстовые ответы
                    $responses = $pdo->prepare("
                        SELECT r.answer, u.first_name, u.username, r.created_at
                        FROM responses r
                        JOIN users u ON r.user_id = u.user_id
                        WHERE r.question_id = ?
                        ORDER BY r.created_at DESC
                    ");
                    $responses->execute([$question['id']]);
                    
                    echo "<ul>";
                    while ($response = $responses->fetch(PDO::FETCH_ASSOC)) {
                        echo "<li><strong>" . htmlspecialchars($response['first_name'] ?: $response['username']) . ":</strong> " . htmlspecialchars($response['answer']) . "</li>";
                    }
                    echo "</ul>";
                } else {
                    // Варианты ответов со статистикой
                    $options = json_decode($question['options'], true);
                    $responses = $pdo->prepare("
                        SELECT answer, COUNT(*) as count
                        FROM responses
                        WHERE question_id = ?
                        GROUP BY answer
                        ORDER BY count DESC
                    ");
                    $responses->execute([$question['id']]);
                    
                    echo "<ul>";
                    while ($response = $responses->fetch(PDO::FETCH_ASSOC)) {
                        $answer_index = (int)$response['answer'];
                        $option_text = $options[$answer_index] ?? 'Unknown';
                        echo "<li>" . htmlspecialchars($option_text) . ": <strong>" . $response['count'] . " голосов</strong></li>";
                    }
                    echo "</ul>";
                }
            }
        }
    }
    
    // Экспорт результатов в CSV
    if (isset($_GET['export_poll'])) {
        $poll_id = (int)$_GET['export_poll'];
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="poll_' . $poll_id . '_results.csv"');
        
        $output = fopen('php://output', 'w');
        
        // BOM для правильного отображения UTF-8 в Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Заголовки
        fputcsv($output, ['Пользователь', 'Вопрос', 'Ответ', 'Дата'], ';');
        
        // Данные
        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(u.first_name, u.username, u.user_id) as user_name,
                q.question_text,
                r.answer,
                r.created_at
            FROM responses r
            JOIN users u ON r.user_id = u.user_id
            JOIN questions q ON r.question_id = q.id
            WHERE r.poll_id = ?
            ORDER BY r.user_id, q.question_order
        ");
        $stmt->execute([$poll_id]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['user_name'],
                $row['question_text'],
                $row['answer'],
                $row['created_at']
            ], ';');
        }
        
        fclose($output);
        exit;
    }
    ?>
</body>
</html>