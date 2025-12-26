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

// Helper for Grade Points
function getGradePoints($grade)
{
    switch ($grade) {
        case 'A':
            return 4.0;
        case 'B':
            return 3.0;
        case 'C':
            return 2.0;
        case 'D':
            return 1.0;
        case 'E':
            return 0.0;
        default:
            return 0.0;
    }
}

// GET: Filter Grades or Specific Grade
if ($method === 'GET') {
    // 1. Get Single Grade by ID
    if ($id && !$filterType) {
        $query = "SELECT g.id, g.grade, g.semester, s.name as student_name, c.name as course_name 
                  FROM grades g
                  JOIN students s ON g.student_id = s.id
                  JOIN courses c ON g.course_id = c.id
                  WHERE g.id = ?";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        $grade = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($grade) {
            echo json_encode($grade);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Grade not found."]);
        }
    }
    // 2. Filter by Student
    elseif ($filterType === 'student' && $filterId) {
        // Fetch grades
        $query = "SELECT g.*, c.name as course_name, c.code as course_code, c.credits 
                  FROM grades g
                  JOIN courses c ON g.course_id = c.id
                  WHERE g.student_id = ?
                  ORDER BY g.semester DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $filterId);
        $stmt->execute();
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate GPA
        $totalPoints = 0;
        $totalCredits = 0;
        foreach ($grades as $g) {
            $points = getGradePoints($g['grade']);
            $credits = $g['credits'];
            $totalPoints += ($points * $credits);
            $totalCredits += $credits;
        }
        $gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.00;

        echo json_encode([
            "student_id" => $filterId,
            "grades" => $grades,
            "gpa" => $gpa
        ]);
    }
    // 3. Filter by Course
    elseif ($filterType === 'course' && $filterId) {
        $query = "SELECT g.*, s.name as student_name, s.nim 
                  FROM grades g
                  JOIN students s ON g.student_id = s.id
                  WHERE g.course_id = ?
                  ORDER BY g.semester DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $filterId);
        $stmt->execute();
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($grades);
    }
    // 4. Get All Grades
    else {
        $query = "SELECT g.*, s.name as student_name, c.name as course_name 
                  FROM grades g
                  JOIN students s ON g.student_id = s.id
                  JOIN courses c ON g.course_id = c.id
                  ORDER BY g.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($grades);
    }
}

// POST: Add Grade
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->student_id) || !isset($data->course_id) || !isset($data->grade) || !isset($data->semester)) {
        http_response_code(400);
        echo json_encode(["message" => "Incomplete data."]);
        exit;
    }

    if (!in_array($data->grade, ['A', 'B', 'C', 'D', 'E'])) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid grade. Must be A, B, C, D, or E."]);
        exit;
    }

    // Check if student exists
    $checkStudent = $db->prepare("SELECT id FROM students WHERE id = ?");
    $checkStudent->execute([$data->student_id]);
    if ($checkStudent->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(["message" => "Student not found."]);
        exit;
    }

    // Check if course exists
    $checkCourse = $db->prepare("SELECT id FROM courses WHERE id = ?");
    $checkCourse->execute([$data->course_id]);
    if ($checkCourse->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(["message" => "Course not found."]);
        exit;
    }

    $query = "INSERT INTO grades SET student_id=:student_id, course_id=:course_id, grade=:grade, semester=:semester";
    $stmt = $db->prepare($query);

    $student_id = htmlspecialchars(strip_tags($data->student_id));
    $course_id = htmlspecialchars(strip_tags($data->course_id));
    $grade = htmlspecialchars(strip_tags($data->grade));
    $semester = htmlspecialchars(strip_tags($data->semester));

    $stmt->bindParam(":student_id", $student_id);
    $stmt->bindParam(":course_id", $course_id);
    $stmt->bindParam(":grade", $grade);
    $stmt->bindParam(":semester", $semester);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Grade added."]);
        }
    } catch (PDOException $e) {
        http_response_code(503);
        echo json_encode(["message" => "Unable to add grade. " . $e->getMessage()]);
    }
}

// PUT: Update Grade
elseif ($method === 'PUT') {
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required."]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"));

    // We only update grade and semester, usually student and course are fixed for a grade entry.
    // If needed they could be updated too but typically you'd delete and re-add.
    // Let's allow updating grade and semester.

    $query = "UPDATE grades SET grade=:grade, semester=:semester WHERE id=:id";
    $stmt = $db->prepare($query);

    $grade = htmlspecialchars(strip_tags($data->grade));
    $semester = htmlspecialchars(strip_tags($data->semester));

    if (!in_array($grade, ['A', 'B', 'C', 'D', 'E'])) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid grade. Must be A, B, C, D, or E."]);
        exit;
    }

    $stmt->bindParam(":grade", $grade);
    $stmt->bindParam(":semester", $semester);
    $stmt->bindParam(":id", $id);

    try {
        if ($stmt->execute()) {
            echo json_encode(["message" => "Grade updated."]);
        }
    } catch (PDOException $e) {
        http_response_code(503);
        echo json_encode(["message" => "Unable to update grade. " . $e->getMessage()]);
    }
}

// DELETE: Delete Grade
elseif ($method === 'DELETE') {
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required."]);
        exit;
    }

    $query = "DELETE FROM grades WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $id);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Grade deleted."]);
    } else {
        http_response_code(503);
        echo json_encode(["message" => "Unable to delete grade."]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
}
?>