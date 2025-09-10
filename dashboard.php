<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if ($title && $content) {
        $stmt = $conn->prepare("INSERT INTO posts (user_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $title, $content);
        $stmt->execute();
        header('Location: dashboard.php');
        exit;
    }
}

// Handle post update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $post_id = (int)$_POST['post_id'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if ($title && $content) {
        $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ssii", $title, $content, $post_id, $user_id);
        $stmt->execute();
        header('Location: dashboard.php');
        exit;
    }
}

// Handle post deletion
if (isset($_GET['delete'])) {
    $post_id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $post_id, $user_id);
    $stmt->execute();
    header('Location: dashboard.php');
    exit;
}

// If editing, get post data to pre-fill form
$editing_post = null;
if (isset($_GET['edit'])) {
    $post_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT id, title, content FROM posts WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $post_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editing_post = $result->fetch_assoc();
}

// Fetch all posts by user
$stmt = $conn->prepare("SELECT id, title, content, created_at FROM posts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
    <p><a href="logout.php">Logout</a></p>

    <h3><?= $editing_post ? "Edit Blog Post" : "Create Blog Post" ?></h3>

    <form method="post">
        <input type="hidden" name="action" value="<?= $editing_post ? "edit" : "create" ?>">
        <?php if ($editing_post): ?>
            <input type="hidden" name="post_id" value="<?= $editing_post['id'] ?>">
        <?php endif; ?>

        Title:
        <input type="text" name="title" required value="<?= $editing_post ? htmlspecialchars($editing_post['title']) : '' ?>"><br>

        Content:<br>
        <textarea name="content" rows="5" required><?= $editing_post ? htmlspecialchars($editing_post['content']) : '' ?></textarea><br>

        <button type="submit"><?= $editing_post ? "Update Post" : "Post" ?></button>

        <?php if ($editing_post): ?>
            <a href="dashboard.php" style="margin-left: 15px; color:#555;">Cancel</a>
        <?php endif; ?>
    </form>

    <h3>Your Blog Posts</h3>
    <?php if ($result->num_rows === 0): ?>
        <p>You have no posts yet.</p>
    <?php endif; ?>

    <?php while ($row = $result->fetch_assoc()): ?>
        <div class="post">
            <h4><?= htmlspecialchars($row['title']) ?></h4>
            <p><?= nl2br(htmlspecialchars($row['content'])) ?></p>
            <small>Posted on: <?= $row['created_at'] ?></small><br><br>

            <a href="dashboard.php?edit=<?= $row['id'] ?>" class="btn-edit">Edit</a>
            <a href="dashboard.php?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this post?');" class="btn-delete">Delete</a>
        </div>
    <?php endwhile; ?>
</div>
</body>
</html>
