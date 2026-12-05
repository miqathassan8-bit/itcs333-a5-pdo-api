<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

$id = null;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

if ($method == 'GET') {
    if ($id === null) {
        // list all products
        $stmt = $pdo->prepare('SELECT * FROM products');
        $stmt->execute();
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        // get one product
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            echo json_encode($row);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        }
    }
    exit;
}

if ($method == 'POST') {
    
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        $data = [];
    }

    $name = $data['name'] ?? null;
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $fields = [];

    if (!is_string($name) || strlen(trim($name)) < 1 || strlen($name) > 100) {
        $fields['name'] = 'name is required (1 to 100 characters)';
    }
    if (!is_numeric($price) || $price < 0) {
        $fields['price'] = 'price must be a number 0 or more';
    }
    if (!is_numeric($stock) || (int) $stock != $stock || $stock < 0) {
        $fields['stock'] = 'stock must be a whole number 0 or more';
    }

    if (count($fields) > 0) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $fields]);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
    $stmt->execute([trim($name), (float) $price, (int) $stock]);
    $newId = (int) $pdo->lastInsertId();

    http_response_code(201);
    echo json_encode([
        'id' => $newId,
        'name' => trim($name),
        'price' => (float) $price,
        'stock' => (int) $stock
    ]);
    exit;
}

if ($method == 'PUT') {
    
    if ($id === null) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $old = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$old) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        $data = [];
    }

    $name = $data['name'] ?? null;
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? $old['stock'];

    $fields = [];

    if (!is_string($name) || strlen(trim($name)) < 1 || strlen($name) > 100) {
        $fields['name'] = 'name is required (1 to 100 characters)';
    }
    if (!is_numeric($price) || $price < 0) {
        $fields['price'] = 'price must be a number 0 or more';
    }
    if (!is_numeric($stock) || (int) $stock != $stock || $stock < 0) {
        $fields['stock'] = 'stock must be a whole number 0 or more';
    }

    if (count($fields) > 0) {
        http_response_code(422);
        echo json_encode(['error' => 'validation', 'fields' => $fields]);
        exit;
    }

    $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
    $stmt->execute([trim($name), (float) $price, (int) $stock, $id]);

    echo json_encode([
        'id' => $id,
        'name' => trim($name),
        'price' => (float) $price,
        'stock' => (int) $stock
    ]);
    exit;
}

if ($method == 'DELETE') {
    if ($id === null) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }

    echo json_encode(['deleted' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method not allowed']);
