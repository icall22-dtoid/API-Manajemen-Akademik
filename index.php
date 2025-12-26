<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

include_once 'config/database.php';
include_once 'utils/JWT.php';

$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$urlParts = explode('/', $url);
$resource = $urlParts[0] ?? null;
$id = $urlParts[1] ?? null; // ID can be the second part

// Route Dispatcher
switch ($resource) {
    case 'api':
        $endpoint = $urlParts[1] ?? null;
        $param = $urlParts[2] ?? null;

        // Handle /api/login, /api/register
        if ($endpoint === 'login' || $endpoint === 'register') {
            include_once 'api/auth.php';
        }
        // Handle /api/students
        elseif ($endpoint === 'students') {
            $id = $param;
            include_once 'api/students.php';
        }
        // Handle /api/courses
        elseif ($endpoint === 'courses') {
            $id = $param;
            include_once 'api/courses.php';
        }
        // Handle /api/grades
        elseif ($endpoint === 'grades') {
            // Handle specialised routes like /api/grades/student/{id} or /api/grades/course/{id}
            if ($param === 'student' || $param === 'course') {
                // passing extra params to grade controller
                $filterType = $param;
                $filterId = $urlParts[3] ?? null;
                include_once 'api/grades.php';
            } else {
                $id = $param;
                include_once 'api/grades.php';
            }
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Endpoint not found."]);
        }
        break;
    default:
        echo json_encode(["message" => "Welcome to Academic System API"]);
        break;
}
?>