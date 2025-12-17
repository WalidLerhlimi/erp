<?php
// db.php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "erp";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Erreur connexion DB: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// helper simple pour exécuter prepared statements et fetch assoc
function fetchAll($conn, $sql, $types = null, $params = []) {
    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}
function fetchOne($conn, $sql, $types = null, $params = []) {
    $rows = fetchAll($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}
// Function to fetch single row (MySQLi version)
function fetchSingle($conn, $sql, $params = []) {
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Function to execute query
function executeQuery($conn, $sql, $params = []) {
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    
    return $stmt->execute();
}
?>
