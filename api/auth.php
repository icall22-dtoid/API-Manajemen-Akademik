<?php
$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if ($endpoint === 'register') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        exit;
    }

    if (!isset($data->username) || !isset($data->password)) {
        http_response_code(400);
        echo json_encode(["message" => "Incomplete data."]);
        exit;
    }

    $query = "INSERT INTO users SET username=:username, password=:password, role=:role";
    $stmt = $db->prepare($query);

    $username = htmlspecialchars(strip_tags($data->username));
    $password = password_hash($data->password, PASSWORD_BCRYPT);
    $role = isset($data->role) ? $data->role : 'lecturer'; // Default role

    $stmt->bindParam(":username", $username);
    $stmt->bindParam(":password", $password);
    $stmt->bindParam(":role", $role);

    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(["message" => "User created successfully."]);
    } else {
        http_response_code(503);
        echo json_encode(["message" => "Unable to create user."]);
    }
} elseif ($endpoint === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        exit;
    }

    if (!isset($data->username) || !isset($data->password)) {
        http_response_code(400);
        echo json_encode(["message" => "Incomplete data."]);
        exit;
    }

    $query = "SELECT id, username, password, role FROM users WHERE username = ? LIMIT 0,1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $data->username);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($data->password, $row['password'])) {
            $jwt = new JWT();
            $payload = [
                "iat" => time(),
                "exp" => time() + 3600, // 1 hour
                "data" => [
                        "id" => $row['id'],
                        "username" => $row['username'],
                        "role" => $row['role']
                    ]
            ];
            $token = $jwt->encode($payload);

            http_response_code(200);
            echo json_encode([
                "message" => "Successful login.",
                "token" => $token,
                "role" => $row['role'],
                "username" => $row['username']
            ]);
        } else {
            http_response_code(401);
            echo json_encode(["message" => "Login failed. Wrong password."]);
        }
    } else {
        http_response_code(401);
        echo json_encode(["message" => "Login failed. User not found."]);
    }
}
?>