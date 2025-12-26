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

// GET: Get all courses or single course
if ($method === 'GET') {
    if ($id) {
        $query = "SELECT * FROM courses WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        $course = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($course) {
            echo json_encode($course);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Course not found."]);
        }
    } else {
        $query = "SELECT * FROM courses ORDER BY created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($courses);
    }
}

// POST: Create Course
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->code) || !isset($data->name) || !isset($data->credits) || !isset($data->lecturer)) {
        http_response_code(400);
        echo json_encode(["message" => "Incomplete data."]);
        exit;
    }

    $query = "INSERT INTO courses SET code=:code, name=:name, credits=:credits, lecturer=:lecturer";
    $stmt = $db->prepare($query);

    $code = htmlspecialchars(strip_tags($data->code));
    $name = htmlspecialchars(strip_tags($data->name));
    $credits = htmlspecialchars(strip_tags($data->credits));
    $lecturer = htmlspecialchars(strip_tags($data->lecturer));

    $stmt->bindParam(":code", $code);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":credits", $credits);
    $stmt->bindParam(":lecturer", $lecturer);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Course created."]);
        }
    } catch (PDOException $e) {
        http_response_code(503);
        echo json_encode(["message" => "Unable to create course. " . $e->getMessage()]);
    }
}

// PUT: Update Course
elseif ($method === 'PUT') {
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required."]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"));

    $query = "UPDATE courses SET code=:code, name=:name, credits=:credits, lecturer=:lecturer WHERE id=:id";
    $stmt = $db->prepare($query);

    $code = htmlspecialchars(strip_tags($data->code));
    $name = htmlspecialchars(strip_tags($data->name));
    $credits = htmlspecialchars(strip_tags($data->credits));
    $lecturer = htmlspecialchars(strip_tags($data->lecturer));

    $stmt->bindParam(":code", $code);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":credits", $credits);
    $stmt->bindParam(":lecturer", $lecturer);
    $stmt->bindParam(":id", $id);

    try {
        if ($stmt->execute()) {
            echo json_encode(["message" => "Course updated."]);
        }
    } catch (PDOException $e) {
        http_response_code(503);
        echo json_encode(["message" => "Unable to update course. " . $e->getMessage()]);
    }
}

// DELETE: Delete Course
elseif ($method === 'DELETE') {
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required."]);
        exit;
    }

    $query = "DELETE FROM courses WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Course deleted."]);
    } else {
        http_response_code(503);
        echo json_encode(["message" => "Unable to delete course."]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
}
?>