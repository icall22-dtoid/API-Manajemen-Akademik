<?php
$database = new Database();
$db = $database->getConnection();

// JWT Validation
$headers = getallheaders();
$jwt = new JWT();
$authHeader = $headers['Authorization'] ?? '';
$arr = explode(" ", $authHeader);
$token = $arr[1] ?? '';

$userData = $jwt->decode($token);

if (!$userData) {
    http_response_code(401);
    echo json_encode(["message" => "Unauthorized. Invalid Token."]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// GET: Get all students or single student
if ($method === 'GET') {
    if ($id) {
        // Get Single Student
        $query = "SELECT * FROM students WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student) {
            echo json_encode($student);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Student not found."]);
        }
    } else {
        // Get All Students
        $query = "SELECT * FROM students ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($students);
    }
}

// POST: Create Student
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->nim) || !isset($data->name) || !isset($data->email)) {
        http_response_code(400);
        echo json_encode(["message" => "Incomplete data."]);
        exit;
    }

    $query = "INSERT INTO students SET nim=:nim, name=:name, email=:email";
    $stmt = $db->prepare($query);

    $nim = htmlspecialchars(strip_tags($data->nim));
    $name = htmlspecialchars(strip_tags($data->name));
    $email = htmlspecialchars(strip_tags($data->email));

    $stmt->bindParam(":nim", $nim);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":email", $email);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Student created."]);
        }
    } catch (PDOException $e) {
        http_response_code(503);
        echo json_encode(["message" => "Unable to create student. " . $e->getMessage()]);
    }
}

// PUT: Update Student
elseif ($method === 'PUT') {
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required."]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"));

    $query = "UPDATE students SET nim=:nim, name=:name, email=:email WHERE id=:id";
    $stmt = $db->prepare($query);

    $nim = htmlspecialchars(strip_tags($data->nim));
    $name = htmlspecialchars(strip_tags($data->name));
    $email = htmlspecialchars(strip_tags($data->email));

    $stmt->bindParam(":nim", $nim);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":id", $id);

    try {
        if ($stmt->execute()) {
            echo json_encode(["message" => "Student updated."]);
        }
    } catch (PDOException $e) {
        http_response_code(503);
        echo json_encode(["message" => "Unable to update student. " . $e->getMessage()]);
    }
}

// DELETE: Delete Student
elseif ($method === 'DELETE') {
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required."]);
        exit;
    }

    $query = "DELETE FROM students WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Student deleted."]);
    } else {
        http_response_code(503);
        echo json_encode(["message" => "Unable to delete student."]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
}
?>