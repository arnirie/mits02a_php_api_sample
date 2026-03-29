<?php
header('Content-Type: application/json');
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$uriParts = explode('/', $uri);

// Adjust this if your API is under a subfolder
$apiIndex = array_search('api', $uriParts);
$resource = $uriParts[$apiIndex + 1] ?? null;
$id = $uriParts[$apiIndex + 2] ?? null;

if ($resource !== 'student') {
    http_response_code(404);
    echo json_encode(['status' => 'fail', 'message' => 'Resource not found']);
    exit;
}

switch ($method) {
    case 'GET':
        if ($id) {
            // Get student by ID
            $stmt = $mysqli->prepare('SELECT * FROM students WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $student = $result->fetch_assoc();
            if ($student) {
                echo json_encode($student);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'fail', 'message' => 'Student not found']);
            }
            $stmt->close();
        } else {
            // Get all students
            $result = $mysqli->query('SELECT * FROM students');
            $students = [];
            while ($row = $result->fetch_assoc()) {
                $students[] = $row;
            }
            echo json_encode($students);
        }
        break;
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['first_name'], $input['last_name'], $input['age'])) {
            http_response_code(400);
            echo json_encode(['status' => 'fail', 'message' => 'Please provide first_name, last_name, and age']);
            exit;
        }
        $stmt = $mysqli->prepare('INSERT INTO students (first_name, last_name, age) VALUES (?, ?, ?)');
        $stmt->bind_param('ssi', $input['first_name'], $input['last_name'], $input['age']);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();
        $stmt = $mysqli->prepare('SELECT * FROM students WHERE id = ?');
        $stmt->bind_param('i', $new_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();
        http_response_code(201);
        echo json_encode(['status' => 'success', 'data' => ['student' => $student]]);
        break;
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['status' => 'fail', 'message' => 'Student ID required']);
            exit;
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $fields = [];
        $types = '';
        $values = [];
        foreach (['first_name', 'last_name', 'age'] as $field) {
            if (isset($input[$field])) {
                $fields[] = "$field = ?";
                $types .= ($field === 'age') ? 'i' : 's';
                $values[] = $input[$field];
            }
        }
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['status' => 'fail', 'message' => 'No fields to update']);
            exit;
        }
        // Check if student exists
        $stmt = $mysqli->prepare('SELECT * FROM students WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!$result->fetch_assoc()) {
            http_response_code(404);
            echo json_encode(['status' => 'fail', 'message' => 'Student not found']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        // Update student
        $set = implode(', ', $fields);
        $types .= 'i';
        $values[] = $id;
        $stmt = $mysqli->prepare('UPDATE students SET ' . $set . ' WHERE id = ?');
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        $stmt->close();
        // Return updated student
        $stmt = $mysqli->prepare('SELECT * FROM students WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();
        echo json_encode(['status' => 'success', 'data' => ['student' => $student]]);
        break;
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['status' => 'fail', 'message' => 'Student ID required']);
            exit;
        }
        // Check if student exists
        $stmt = $mysqli->prepare('SELECT * FROM students WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!$result->fetch_assoc()) {
            http_response_code(404);
            echo json_encode(['status' => 'fail', 'message' => 'Student not found']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        // Delete student
        $stmt = $mysqli->prepare('DELETE FROM students WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success', 'data' => null]);
        break;
    default:
        http_response_code(405);
        echo json_encode(['status' => 'fail', 'message' => 'Method not allowed']);
        break;
}
?>