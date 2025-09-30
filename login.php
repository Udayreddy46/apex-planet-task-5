<?php
session_start();
require_once 'config/database.php';
$conn = getDBConnection();

if (isset($_SESSION['username'])) {
	header('Location: index.php');
	exit();
}

// Safeguard: ensure users table exists
$conn->query("CREATE TABLE IF NOT EXISTS users (
	id INT AUTO_INCREMENT PRIMARY KEY,
	username VARCHAR(100) UNIQUE NOT NULL,
	password VARCHAR(255) NOT NULL,
	role ENUM('admin','editor','viewer') NOT NULL DEFAULT 'editor',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Fallback: seed default users if table is empty
$seedInfo = '';
$seedRes = $conn->query("SELECT COUNT(*) AS c FROM users");
if ($seedRes && ($r = $seedRes->fetch_assoc()) && (int)$r['c'] === 0) {
	$adminUser = 'admin';
	$adminPass = password_hash('admin123', PASSWORD_BCRYPT);
	$editorUser = 'editor';
	$editorPass = password_hash('editor123', PASSWORD_BCRYPT);
	$stmtSeed = $conn->prepare('INSERT INTO users (username, password, role) VALUES (?,?,?)');
	if ($stmtSeed) {
		$role = 'admin';
		$stmtSeed->bind_param('sss', $adminUser, $adminPass, $role);
		$stmtSeed->execute();
		$role = 'editor';
		$stmtSeed->bind_param('sss', $editorUser, $editorPass, $role);
		$stmtSeed->execute();
		$stmtSeed->close();
		$seedInfo = 'Default users created: admin/admin123, editor/editor123';
	} else {
		$conn->query("INSERT INTO users (username, password, role) VALUES ('".$conn->real_escape_string($adminUser)."','".$conn->real_escape_string($adminPass)."','admin')");
		$conn->query("INSERT INTO users (username, password, role) VALUES ('".$conn->real_escape_string($editorUser)."','".$conn->real_escape_string($editorPass)."','editor')");
		$seedInfo = 'Default users created (fallback).';
	}
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = isset($_POST['username']) ? trim($_POST['username']) : '';
	$password = isset($_POST['password']) ? $_POST['password'] : '';

	if ($username === '' || $password === '') {
		$errors[] = 'Username and password are required.';
	} else {
		$stmt = $conn->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
		if ($stmt) {
			$stmt->bind_param('s', $username);
			$stmt->execute();
			$stmt->bind_result($id, $uname, $hash, $role);
			if ($stmt->fetch()) {
				if (password_verify($password, $hash)) {
					$_SESSION['user_id'] = (int)$id;
					$_SESSION['username'] = $uname;
					$_SESSION['role'] = $role;
					header('Location: index.php');
					exit();
				} else {
					$errors[] = 'Invalid credentials.';
				}
			} else {
				$errors[] = 'Invalid credentials.';
			}
			$stmt->close();
		} else {
			$errors[] = 'Login error: ' . $conn->error;
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login - Advanced Blog</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
	<link rel="stylesheet" href="styles.css">
</head>
<body>
	<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
		<div class="container">
			<a class="navbar-brand" href="index.php">Advanced Blog</a>
		</div>
	</nav>

	<div class="container mt-4">
		<div class="row justify-content-center">
			<div class="col-md-5">
				<div class="card">
					<div class="card-header">
						<h3 class="card-title mb-0">Login</h3>
					</div>
					<div class="card-body">
						<?php if ($seedInfo): ?>
							<div class="alert alert-info"><?php echo htmlspecialchars($seedInfo); ?></div>
						<?php endif; ?>
						<?php if (!empty($errors)): ?>
							<div class="alert alert-danger">
								<ul class="mb-0">
									<?php foreach ($errors as $e): ?>
										<li><?php echo htmlspecialchars($e); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<form method="POST" novalidate>
							<div class="mb-3">
								<label for="username" class="form-label">Username</label>
								<input type="text" class="form-control" id="username" name="username" required minlength="3" maxlength="100" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
							</div>
							<div class="mb-3">
								<label for="password" class="form-label">Password</label>
								<input type="password" class="form-control" id="password" name="password" required minlength="6">
							</div>
							<button type="submit" class="btn btn-primary w-100">Login</button>
						</form>
						<div class="mt-3 text-muted"><small>Seeded users: admin/admin123, editor/editor123</small></div>
					</div>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
