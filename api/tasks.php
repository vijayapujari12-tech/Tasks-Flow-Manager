<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';

function sendJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = getDbConnection();
} catch (PDOException $e) {
    sendJson(500, [
        'success' => false,
        'error'   => 'Database connection failed. Verify MySQL service and .env settings.'
    ]);
}

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

const ALLOWED_CATEGORIES = ['Development', 'Design', 'Testing', 'Deployment'];
const ALLOWED_PRIORITIES = ['Low', 'Medium', 'High'];
const ALLOWED_STATUSES   = ['Pending', 'In Progress', 'Completed'];

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $task = $stmt->fetch();
            if (!$task) {
                sendJson(404, ['success' => false, 'error' => 'Task not found']);
            }
            sendJson(200, ['success' => true, 'data' => $task]);
        }

        $statusFilter = $_GET['status'] ?? '';
        $searchQuery  = trim($_GET['q'] ?? '');

        $sql = 'SELECT * FROM tasks WHERE 1=1';
        $params = [];

        if ($statusFilter !== '' && in_array($statusFilter, ALLOWED_STATUSES, true)) {
            $sql .= ' AND status = :status';
            $params[':status'] = $statusFilter;
        }

        if ($searchQuery !== '') {
            $sql .= ' AND (title LIKE :search OR description LIKE :search)';
            $params[':search'] = '%' . $searchQuery . '%';
        }

        $sql .= ' ORDER BY created_at DESC, id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $tasks = $stmt->fetchAll();

        sendJson(200, [
            'success' => true,
            'count'   => count($tasks),
            'data'    => $tasks
        ]);

    case 'POST':
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);

        if (!is_array($input)) {
            sendJson(400, ['success' => false, 'error' => 'Invalid JSON request body']);
        }

        $title       = trim((string)($input['title'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $category    = (string)($input['category'] ?? 'Development');
        $priority    = (string)($input['priority'] ?? 'Medium');
        $status      = (string)($input['status'] ?? 'Pending');

        if ($title === '' || mb_strlen($title) > 150) {
            sendJson(422, ['success' => false, 'error' => 'Title is required and must be under 150 characters']);
        }
        if (!in_array($category, ALLOWED_CATEGORIES, true)) {
            sendJson(422, ['success' => false, 'error' => 'Invalid category']);
        }
        if (!in_array($priority, ALLOWED_PRIORITIES, true)) {
            sendJson(422, ['success' => false, 'error' => 'Invalid priority']);
        }
        if (!in_array($status, ALLOWED_STATUSES, true)) {
            sendJson(422, ['success' => false, 'error' => 'Invalid status']);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, category, priority, status)
             VALUES (:title, :description, :category, :priority, :status)'
        );
        $stmt->execute([
            ':title'       => $title,
            ':description' => $description,
            ':category'    => $category,
            ':priority'    => $priority,
            ':status'      => $status
        ]);

        $newId = (int)$pdo->lastInsertId();
        $fetch = $pdo->prepare('SELECT * FROM tasks WHERE id = :id');
        $fetch->execute([':id' => $newId]);

        sendJson(201, [
            'success' => true,
            'message' => 'Task created successfully',
            'data'    => $fetch->fetch()
        ]);

    case 'PUT':
        if (!$id) {
            sendJson(400, ['success' => false, 'error' => 'Valid task ID query parameter is required']);
        }

        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input)) {
            sendJson(400, ['success' => false, 'error' => 'Invalid JSON request body']);
        }

        $check = $pdo->prepare('SELECT * FROM tasks WHERE id = :id');
        $check->execute([':id' => $id]);
        $existing = $check->fetch();
        if (!$existing) {
            sendJson(404, ['success' => false, 'error' => 'Task not found']);
        }

        $title       = isset($input['title']) ? trim((string)$input['title']) : $existing['title'];
        $description = isset($input['description']) ? trim((string)$input['description']) : (string)$existing['description'];
        $category    = $input['category'] ?? $existing['category'];
        $priority    = $input['priority'] ?? $existing['priority'];
        $status      = $input['status'] ?? $existing['status'];

        if ($title === '' || mb_strlen($title) > 150) {
            sendJson(422, ['success' => false, 'error' => 'Title is required and must be under 150 characters']);
        }
        if (!in_array($category, ALLOWED_CATEGORIES, true) ||
            !in_array($priority, ALLOWED_PRIORITIES, true) ||
            !in_array($status, ALLOWED_STATUSES, true)) {
            sendJson(422, ['success' => false, 'error' => 'Invalid enum value provided']);
        }

        $stmt = $pdo->prepare(
            'UPDATE tasks
             SET title = :title, description = :description, category = :category, priority = :priority, status = :status
             WHERE id = :id'
        );
        $stmt->execute([
            ':title'       => $title,
            ':description' => $description,
            ':category'    => $category,
            ':priority'    => $priority,
            ':status'      => $status,
            ':id'          => $id
        ]);

        $fetch = $pdo->prepare('SELECT * FROM tasks WHERE id = :id');
        $fetch->execute([':id' => $id]);

        sendJson(200, [
            'success' => true,
            'message' => 'Task updated successfully',
            'data'    => $fetch->fetch()
        ]);

    case 'DELETE':
        if (!$id) {
            sendJson(400, ['success' => false, 'error' => 'Valid task ID query parameter is required']);
        }

        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            sendJson(404, ['success' => false, 'error' => 'Task not found']);
        }

        sendJson(200, [
            'success' => true,
            'message' => 'Task deleted successfully'
        ]);

    default:
        sendJson(405, ['success' => false, 'error' => 'Method Not Allowed']);
}
