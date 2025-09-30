<?php
include 'config/database.php';
session_start();
if (!isset($_SESSION['role'])) { $_SESSION['role'] = 'editor'; }
if (!in_array($_SESSION['role'], ['admin','editor'])) {
    http_response_code(403);
    echo 'Forbidden: You do not have permission to update posts.';
    exit();
}

$conn = getDBConnection();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];

// Fetch
$stmt = $conn->prepare("SELECT id, title, content, author FROM posts WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    header("Location: index.php");
    exit();
}
$post = $result->fetch_assoc();
$stmt->close();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';

    if ($title === '' || strlen($title) < 3 || strlen($title) > 255) {
        $errors[] = 'Title must be between 3 and 255 characters.';
    }
    if ($author === '' || strlen($author) < 2 || strlen($author) > 100) {
        $errors[] = 'Author must be between 2 and 100 characters.';
    }
    if ($content === '' || strlen($content) < 10) {
        $errors[] = 'Content must be at least 10 characters.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ?, author = ? WHERE id = ?");
        $stmt->bind_param('sssi', $title, $content, $author, $id);
        if ($stmt->execute()) {
            header("Location: read.php?id=$id");
            exit();
        } else {
            $error = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Post - Advanced Blog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">Advanced Blog</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Back to Posts</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Edit Post</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $e): ?>
                                        <li><?php echo htmlspecialchars($e); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" novalidate>
                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" minlength="3" maxlength="255" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input type="text" class="form-control" id="author" name="author" value="<?php echo htmlspecialchars($post['author']); ?>" minlength="2" maxlength="100" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="5" minlength="10" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Update Post</button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
