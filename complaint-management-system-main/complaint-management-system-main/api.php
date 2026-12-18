
<?php
require "db.php";

header("Content-Type: application/json");

function send($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? "";

$data = json_decode(file_get_contents("php://input"), true) ?? [];

// Check login
function checkLogin() {
    if (!isset($_SESSION["user_id"])) {
        send(["message" => "Please login first"], 401);
    }
}

// Check admin
function checkAdmin() {
    checkLogin();

    if ($_SESSION["role"] != "admin") {
        send(["message" => "Admin access required"], 403);
    }
}

// REGISTER
if ($action == "register" && $method == "POST") {

    $name = trim($data["name"] ?? "");
    $email = trim($data["email"] ?? "");
    $password = $data["password"] ?? "";

    if ($name == "" || $email == "" || $password == "") {
        send(["message" => "All fields are required"], 400);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO users (name,email,password) VALUES (?,?,?)"
    );

    $stmt->bind_param("sss", $name, $email, $hash);

    if ($stmt->execute()) {
        send(["message" => "Registration successful"]);
    } else {
        send(["message" => "Email already registered"], 400);
    }
}

// LOGIN
elseif ($action == "login" && $method == "POST") {

    $email = trim($data["email"] ?? "");
    $password = $data["password"] ?? "";

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user["password"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["name"] = $user["name"];
        $_SESSION["role"] = $user["role"];

        send([
            "message" => "Login successful",
            "name" => $user["name"],
            "role" => $user["role"]
        ]);
    }

    send(["message" => "Invalid email or password"], 401);
}

// LOGOUT
elseif ($action == "logout" && $method == "POST") {

    $_SESSION = [];
    session_destroy();

    send(["message" => "Logged out"]);
}

// CHECK CURRENT USER
elseif ($action == "me" && $method == "GET") {

    checkLogin();

    send([
        "id" => $_SESSION["user_id"],
        "name" => $_SESSION["name"],
        "role" => $_SESSION["role"]
    ]);
}

// SUBMIT COMPLAINT
elseif ($action == "submit" && $method == "POST") {

    checkLogin();

    $category = trim($data["category"] ?? "");
    $description = trim($data["description"] ?? "");

    $allowed = ["Electricity", "Water", "Internet", "Other"];

    if (!in_array($category, $allowed) || $description == "") {
        send(["message" => "Enter valid complaint details"], 400);
    }

    $user_id = $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "INSERT INTO complaints (user_id,category,description)
         VALUES (?,?,?)"
    );

    $stmt->bind_param("iss", $user_id, $category, $description);
    $stmt->execute();

    $id = $conn->insert_id;
    $complaint_code = "CMP" . str_pad($id, 5, "0", STR_PAD_LEFT);

    $stmt = $conn->prepare(
        "UPDATE complaints SET complaint_code=? WHERE id=?"
    );

    $stmt->bind_param("si", $complaint_code, $id);
    $stmt->execute();

    send([
        "message" => "Complaint submitted successfully",
        "complaint_id" => $complaint_code
    ]);
}

// USER: VIEW OWN COMPLAINTS
elseif ($action == "mycomplaints" && $method == "GET") {

    checkLogin();

    $id = $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "SELECT complaint_code,category,description,status,created_at
         FROM complaints WHERE user_id=? ORDER BY id DESC"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();
    $complaints = [];

    while ($row = $result->fetch_assoc()) {
        $complaints[] = $row;
    }

    send($complaints);
}

// ADMIN: VIEW ALL COMPLAINTS
elseif ($action == "all" && $method == "GET") {

    checkAdmin();

    $sql = "SELECT complaints.*, users.name, users.email
            FROM complaints
            JOIN users ON complaints.user_id = users.id
            ORDER BY complaints.id DESC";

    $result = $conn->query($sql);
    $complaints = [];

    while ($row = $result->fetch_assoc()) {
        $complaints[] = $row;
    }

    send($complaints);
}

// ADMIN: UPDATE STATUS
elseif ($action == "update" && $method == "PUT") {

    checkAdmin();

    $id = (int)($data["id"] ?? 0);
    $status = $data["status"] ?? "";

    $allowed = ["Pending", "In Progress", "Resolved"];

    if ($id <= 0 || !in_array($status, $allowed)) {
        send(["message" => "Invalid complaint or status"], 400);
    }

    $stmt = $conn->prepare(
        "UPDATE complaints SET status=? WHERE id=?"
    );

    $stmt->bind_param("si", $status, $id);
    $stmt->execute();

    send(["message" => "Complaint status updated"]);
}

else {
    send(["message" => "Invalid API request"], 404);
}

?>
