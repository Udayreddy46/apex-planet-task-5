<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'blog';

// Create connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS blog";
$conn->query($sql);
$conn->select_db($database);

// Ensure posts table exists (text-author model)
$sql = "CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    author VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql);

// Ensure users table exists (may be legacy without role)
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB";
$conn->query($sql);

// Migration: add role column if missing
$roleCol = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($roleCol && $roleCol->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('admin','editor','viewer') NOT NULL DEFAULT 'editor' AFTER password");
}

// Seed default users if empty
$seedCheck = $conn->query("SELECT COUNT(*) AS c FROM users");
if ($seedCheck && ($row = $seedCheck->fetch_assoc()) && (int)$row['c'] === 0) {
    $adminUser = 'admin';
    $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
    $editorUser = 'editor';
    $editorPass = password_hash('editor123', PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?,?,?)");
    if ($stmt) {
        $role = 'admin';
        $stmt->bind_param('sss', $adminUser, $adminPass, $role);
        $stmt->execute();
        $role = 'editor';
        $stmt->bind_param('sss', $editorUser, $editorPass, $role);
        $stmt->execute();
        $stmt->close();
    } else {
        $conn->query("INSERT INTO users (username, password, role) VALUES ('" . $conn->real_escape_string($adminUser) . "', '" . $conn->real_escape_string($adminPass) . "', 'admin')");
        $conn->query("INSERT INTO users (username, password, role) VALUES ('" . $conn->real_escape_string($editorUser) . "', '" . $conn->real_escape_string($editorPass) . "', 'editor')");
    }
}

// Sample posts if table is empty
$checkPosts = $conn->query("SELECT COUNT(*) AS c FROM posts");
if ($checkPosts && ($p = $checkPosts->fetch_assoc()) && (int)$p['c'] === 0) {
    $sample_posts = [
        ['Welcome to Advanced Blog','This is your first blog post! You can create, edit, and delete posts using the navigation above. The blog features search functionality and pagination for better user experience.','Admin'],
        ['Getting Started with PHP','PHP is a powerful server-side scripting language that is widely used for web development. It allows you to create dynamic web pages and interact with databases.','Developer'],
        ['Database Design Best Practices','When designing databases, it\'s important to follow normalization principles, use appropriate data types, and create proper indexes for better performance.','Database Admin']
    ];
    $stmt = $conn->prepare("INSERT INTO posts (title, content, author) VALUES (?,?,?)");
    if ($stmt) {
        foreach ($sample_posts as $sp) {
            $stmt->bind_param('sss', $sp[0], $sp[1], $sp[2]);
            $stmt->execute();
        }
        $stmt->close();
    } else {
        foreach ($sample_posts as $sp) {
            $conn->query(
                "INSERT INTO posts (title, content, author) VALUES ('" .
                $conn->real_escape_string($sp[0]) . "','" .
                $conn->real_escape_string($sp[1]) . "','" .
                $conn->real_escape_string($sp[2]) . "')"
            );
        }
    }
}

// Function to get database connection
function getDBConnection() {
    global $host, $username, $password, $database;
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}
?>
