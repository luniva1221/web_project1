<?php
session_start();
include('db.php');

if (!isset($_SESSION['username'])) {
    exit();
}

$sender   = strtolower($_POST['sender']);
$receiver = strtolower($_POST['receiver']);
$message  = trim($_POST['message']);
$imagePath = NULL;

/* IMAGE UPLOAD */
if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {

    $uploadDir = "uploads/";

    // make sure folder exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileTmp  = $_FILES['image']['tmp_name'];
    $fileName = time() . "_" . basename($_FILES['image']['name']);
    $target   = $uploadDir . $fileName;

    $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (in_array($ext, $allowed)) {
        if (move_uploaded_file($fileTmp, $target)) {
            $imagePath = $target;
        }
    }
}

/* PREPARED STATEMENT */
$stmt = $conn->prepare(
    "INSERT INTO chat_messages (sender, receiver, message, image) 
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param("ssss", $sender, $receiver, $message, $imagePath);
$stmt->execute();

$stmt->close();
$conn->close();
