<?php
include "config/database.php";
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /blog/Auth/login.php");
    exit();
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$posts = $result->fetch_all(MYSQLI_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Check which form was submitted
    if (isset($_POST['action'])) {

        if ($_POST['action'] == 'delete_post') {
            if (isset($_POST['post_id']) && !empty($_POST['post_id'])) {
                $post_id = (int)$_POST['post_id'];

                //delete all comments for this post
                $stmt = $conn->prepare("DELETE FROM comments WHERE post_id = ?");
                $stmt->bind_param("i", $post_id);
                $stmt->execute();
                $stmt->close();

                // delete the post itself
                $stmt = $conn->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $post_id, $user_id);

                if ($stmt->execute()) {
                    header("Location: /blog/index.php");
                    exit();
                } else {
                    $error = "Failed to delete post.";
                }
                $stmt->close();
            }
        }
        // HANDLE EDIT POST
        else if ($_POST['action'] == 'edit_post') {
            if (isset($_POST["post_id"]) && isset($_POST["title"]) && isset($_POST["body"]) && !empty($_POST["post_id"]) && !empty($_POST["title"]) && !empty($_POST["body"])) {
                $post_id = (int)$_POST['post_id'];
                $title = trim($_POST['title']);
                $body = trim($_POST['body']);

                $stmt = $conn->prepare("UPDATE posts SET title = ?, body = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ssii", $title, $body, $post_id, $user_id);

                if ($stmt->execute()) {
                    header("Location: /blog/index.php#post-" . $post_id);
                    exit();
                } else {
                    $error = "Failed to update post.";
                }
                $stmt->close();
            } else {
                echo "<script>alert('All fields are required.');</script>";
            }
        }
        // HANDLE CREATE POST
        else if ($_POST['action'] == 'create_post') {
            if (isset($_POST["title"]) && isset($_POST["body"]) && !empty($_POST["title"]) && !empty($_POST["body"])) {
                $title = trim($_POST['title']);
                $body = trim($_POST['body']);

                $stmt = $conn->prepare("INSERT INTO posts (user_id, title, body) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $user_id, $title, $body);

                if ($stmt->execute()) {
                    header("Location: /blog/index.php");
                    exit();
                } else {
                    $error = "Failed to create post.";
                }
                $stmt->close();
            } else {
                echo "<script>alert('All fields are required.');</script>";
            }
        }

        // HANDLE CREATE COMMENT
        elseif ($_POST['action'] == 'create_comment') {
            if (isset($_POST["body"]) && isset($_POST["post_id"]) && !empty($_POST["body"])) {
                $comment_body = trim($_POST['body']);
                $post_id = (int)$_POST['post_id'];
                $parent_id = isset($_POST['parent_id']) && !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : NULL;

                $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, body, parent_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("iisi", $post_id, $user_id, $comment_body, $parent_id);

                if ($stmt->execute()) {
                    header("Location: /blog/index.php#post-" . $post_id);
                    exit();
                } else {
                    $error = "Failed to add comment.";
                }
                $stmt->close();
            }
        }

        // HANDLE DELETE COMMENT
        elseif ($_POST['action'] == 'delete_comment') {
            if (isset($_POST['comment_id'])) {
                $comment_id = (int)$_POST['comment_id'];

                // Verify the comment belongs to the logged-in user
                $stmt = $conn->prepare("DELETE FROM comments WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $comment_id, $user_id);

                if ($stmt->execute()) {
                    header("Location: /blog/index.php");
                    exit();
                }
                $stmt->close();
            }
        }

        // HANDLE EDIT COMMENT
        elseif ($_POST['action'] == 'edit_comment') {
            if (isset($_POST['comment_id']) && isset($_POST['body']) && isset($_POST['post_id']) && !empty($_POST['comment_id']) && !empty($_POST['body']) && !empty($_POST['post_id'])) {
                $comment_id = (int)$_POST['comment_id'];
                $post_id = (int)$_POST['post_id'];
                $comment_body = trim($_POST['body']);

                // Verify the comment belongs to the logged-in user
                $stmt = $conn->prepare("UPDATE comments SET body = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param("sii", $comment_body, $comment_id, $user_id);

                if ($stmt->execute()) {
                    header("Location: /blog/index.php#post-" . $post_id . "#comment-" . $comment_id);
                    exit();
                } else {
                    $error = "Failed to update comment.";
                }
                $stmt->close();
            } else {
                echo "<script>alert('Comment cannot be empty.');</script>";
            }
        }
    }
}

// Function to build threaded comments
function buildCommentTree($comments, $parent_id = NULL)
{
    $branch = array();
    foreach ($comments as $comment) {
        if ($comment['parent_id'] == $parent_id) {
            $children = buildCommentTree($comments, $comment['id']);
            if ($children) {
                $comment['children'] = $children;
            }
            $branch[] = $comment;
        }
    }
    return $branch;
}

// Function to display comments recursively
function displayComments($comments, $conn, $post_id, $user_id, $level = 0)
{
    foreach ($comments as $comment) {
        // Fetch the author of the comment
        $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->bind_param("i", $comment['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $author = $result->fetch_assoc();

        $indent_class = $level > 0 ? 'comment-reply' : '';
        $indent_style = $level > 0 ? 'margin-left: ' . ($level * 40) . 'px;' : '';
?>
        <div class="comment-item <?php echo $indent_class; ?>" style="<?php echo $indent_style; ?>" data-comment-id="<?php echo $comment['id']; ?>">
            <div class="comment-header">
                <div class="comment-author-info">
                    <div class="comment-avatar">
                        <?php echo strtoupper(substr($author['name'], 0, 1)); ?>
                    </div>
                    <div>
                        <span class="comment-author"><?php echo htmlspecialchars($author['name']); ?></span>
                        <span class="comment-date"><?php echo htmlspecialchars($comment['created_at']); ?></span>
                    </div>
                </div>
                <div class="comment-actions">
                    <?php if ($comment['user_id'] == $user_id): ?>
                        <button type="button" class="comment-edit" title="Edit" onclick="toggleEditComment(<?php echo $comment['id']; ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="action" value="delete_comment">
                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                            <button type="submit" class="comment-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this comment?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Edit Comment Form (Initially Hidden) -->
            <div class="comment-edit-form" id="comment-edit-form-<?php echo $comment['id']; ?>" style="display: none;">
                <form method="post" style="display: flex; flex-direction: column; gap: 10px;">
                    <input type="hidden" name="action" value="edit_comment">
                    <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <textarea name="body" class="comment-textarea" required><?php echo htmlspecialchars($comment['body']); ?></textarea>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn-comment-save">
                            <i class="fas fa-check"></i> Save
                        </button>
                        <button type="button" class="btn-comment-cancel" onclick="toggleEditComment(<?php echo $comment['id']; ?>)">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>

            <!-- Comment Display -->
            <div class="comment-display" id="comment-display-<?php echo $comment['id']; ?>">
                <div class="comment-body">
                    <?php echo nl2br(htmlspecialchars($comment['body'])); ?>
                </div>
            </div>

            <div class="comment-footer">
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" class="reply-form-inline">
                    <input type="hidden" name="action" value="create_comment">
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                    <input type="text" name="body" placeholder="Reply to <?php echo htmlspecialchars($author['name']); ?>..." required>
                    <button type="submit" class="btn-reply-submit">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
<?php
        // Display children comments recursively
        if (isset($comment['children']) && count($comment['children']) > 0) {
            displayComments($comment['children'], $conn, $post_id, $user_id, $level + 1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Blog - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Edit Post Form */
        .edit-post-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }

        .edit-post-form label {
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .edit-post-form .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 15px;
        }

        .edit-post-form .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .edit-post-form textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .edit-form-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-save-post {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .btn-save-post:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-cancel-edit {
            background: #e9ecef;
            color: #667eea;
            border: 2px solid #667eea;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .btn-cancel-edit:hover {
            background: #667eea;
            color: white;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-bottom: 50px;
        }

        /* Navbar Styling */
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 24px;
            color: #667eea !important;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }

        .btn-logout {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 500;
            transition: transform 0.2s;
        }

        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-all-posts {
            background: linear-gradient(135deg, #17a2b8, #20c997);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.2s;
            margin-left: 10px;
        }

        .btn-all-posts:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
            color: white;
        }

        /* Main Container */
        .main-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* Welcome Section */
        .welcome-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .welcome-section h1 {
            color: #333;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .welcome-section p {
            color: #666;
            font-size: 16px;
        }

        /* Create Post Card */
        .create-post-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .create-post-card h3 {
            color: #333;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .create-post-card h3 i {
            color: #667eea;
        }

        .form-control,
        .form-control:focus {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .btn-post {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
        }

        .btn-post:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        /* Posts Section */
        .posts-section h2 {
            color: white;
            font-weight: 700;
            margin-bottom: 25px;
            text-align: center;
        }

        /* Post Card */
        .post-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 5px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }

        .post-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.15);
        }

        .post-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .post-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .post-author-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }

        .post-author-info h5 {
            margin: 0;
            color: #333;
            font-weight: 600;
            font-size: 16px;
        }

        .post-date {
            color: #999;
            font-size: 13px;
        }

        .post-actions {
            display: flex;
            gap: 10px;
        }

        .btn-action {
            background: transparent;
            border: none;
            color: #999;
            font-size: 18px;
            cursor: pointer;
            transition: color 0.2s;
            padding: 5px 10px;
        }

        .btn-action:hover {
            color: #667eea;
        }

        .btn-delete:hover {
            color: #dc3545;
        }

        .post-display {
            display: block;
        }

        .post-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50 !important;
            margin-bottom: 15px;
        }

        .post-body {
            color: #555;
            line-height: 1.8;
            font-size: 16px;
            margin-bottom: 20px;
        }

        .comment-display {
            display: block;
        }

        .comment-display {
            display: block;
        }

        .post-footer {
            display: flex;
            gap: 20px;
            padding-top: 15px;
            border-top: 2px solid #f0f0f0;
        }

        .post-stat {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #999;
            font-size: 14px;
        }

        .post-stat i {
            color: #667eea;
        }

        /* Comments Section */
        .comments-section {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        /* Add Comment Form */
        .add-comment-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            align-items: center;
        }

        .add-comment-form input[type="text"] {
            flex: 1;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            padding: 10px 20px;
            font-size: 14px;
        }

        .add-comment-form input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-comment {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-comment:hover {
            transform: scale(1.05);
            box-shadow: 0 3px 15px rgba(102, 126, 234, 0.4);
        }

        /* Comment Item */
        .comment-item {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 12px;
            position: relative;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }

        .comment-item:hover {
            border-left-color: #667eea;
            background: #f0f3ff;
        }

        .comment-reply {
            background: #fff;
            border-left: 3px solid #667eea;
        }

        .comment-reply:hover {
            background: #fafbff;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .comment-author-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .comment-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .comment-author {
            font-weight: 600;
            color: #667eea;
            font-size: 14px;
        }

        .comment-date {
            color: #999;
            font-size: 12px;
            margin-left: 10px;
        }

        .comment-body {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 8px;
        }

        .comment-footer {
            margin-top: 10px;
        }

        .reply-form-inline {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-top: 8px;
        }

        .reply-form-inline input[type="text"] {
            flex: 1;
            border: 2px solid #e0e0e0;
            border-radius: 20px;
            padding: 8px 15px;
            font-size: 13px;
        }

        .reply-form-inline input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-reply-submit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-reply-submit:hover {
            transform: scale(1.05);
            box-shadow: 0 3px 15px rgba(102, 126, 234, 0.4);
        }

        .comment-actions {
            display: flex;
            gap: 5px;
        }

        .comment-delete {
            background: transparent;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 14px;
            padding: 5px 8px;
            border-radius: 5px;
            transition: all 0.2s;
        }

        .comment-delete:hover {
            color: #dc3545;
            background: #ffe5e5;
        }

        .comment-edit {
            background: transparent;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 14px;
            padding: 5px 8px;
            border-radius: 5px;
            transition: all 0.2s;
        }

        .comment-edit:hover {
            color: #667eea;
            background: #e0e7ff;
        }

        /* Comment Edit Form */
        .comment-edit-form {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            border-left: 3px solid #667eea;
            margin-bottom: 12px;
        }

        .comment-textarea {
            width: 100%;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            padding: 8px 12px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 14px;
            resize: vertical;
            min-height: 80px;
        }

        .comment-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .btn-comment-save {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }

        .btn-comment-save:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(40, 167, 69, 0.3);
        }

        .btn-comment-cancel {
            background: #e9ecef;
            color: #667eea;
            border: 2px solid #667eea;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }

        .btn-comment-cancel:hover {
            background: #667eea;
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 30px rgba(0, 0, 0, 0.1);
        }

        .empty-state i {
            font-size: 64px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #999;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #bbb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .post-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .post-title {
                font-size: 20px;
            }

            .user-info span {
                display: none;
            }

            .comment-reply {
                margin-left: 20px !important;
            }
        }
    </style>

    <script>
        function toggleEditForm(postId) {
            const editForm = document.getElementById('edit-form-' + postId);
            const postDisplay = document.getElementById('post-display-' + postId);

            if (editForm.style.display === 'none') {
                editForm.style.display = 'block';
                postDisplay.style.display = 'none';
            } else {
                editForm.style.display = 'none';
                postDisplay.style.display = 'block';
            }
        }

        function toggleEditComment(commentId) {
            const editForm = document.getElementById('comment-edit-form-' + commentId);
            const commentDisplay = document.getElementById('comment-display-' + commentId);

            if (editForm.style.display === 'none') {
                editForm.style.display = 'block';
                commentDisplay.style.display = 'none';
            } else {
                editForm.style.display = 'none';
                commentDisplay.style.display = 'block';
            }
        }
    </script>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="/blog/index.php">
                <i class="fas fa-blog"></i> MyBlog
            </a>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                </div>
                <span class="fw-bold text-dark"><?php echo htmlspecialchars($user_name); ?></span>
            </div>
            <a href="/blog/Auth/logout.php" class="btn btn-logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
            <a href="/blog/home.php" class="btn btn-all-posts">
                <i class="fas fa-globe"></i> All Posts
            </a>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h1>
            <p>Share your thoughts, create amazing posts, and engage with your community.</p>
        </div>

        <!-- Create Post Card -->
        <div class="create-post-card">
            <h3><i class="fas fa-pen"></i> Create New Post</h3>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
                <input type="hidden" name="action" value="create_post">
                <div class="mb-3">
                    <input type="text" class="form-control" name="title" placeholder="Post Title">
                </div>
                <div class="mb-3">
                    <textarea class="form-control" name="body" placeholder="What's on your mind?" required></textarea>
                </div>
                <button type="submit" class="btn btn-post">
                    <i class="fas fa-paper-plane"></i> Publish Post
                </button>
            </form>
        </div>

        <!-- Posts Section -->
        <div class="posts-section">
            <h2><i class="fas fa-newspaper"></i> My Posts</h2>

            <?php if (count($posts) > 0): ?>
                <?php foreach ($posts as $post): ?>
                    <?php
                    $post_title = $post['title'];
                    $post_body = $post['body'];
                    $post_date = $post['created_at'];
                    $post_id = $post['id'];

                    // Fetch ALL comments for the post
                    $stmt = $conn->prepare("SELECT * FROM comments WHERE post_id = ? ORDER BY created_at ASC");
                    $stmt->bind_param("i", $post_id);
                    $stmt->execute();
                    $comments_result = $stmt->get_result();
                    $all_comments = $comments_result->fetch_all(MYSQLI_ASSOC);

                    // Build comment tree
                    $comment_tree = buildCommentTree($all_comments);
                    ?>
                    <div class="post-card" id="post-<?php echo $post_id; ?>">
                        <div class="post-header">
                            <div class="post-author">
                                <div class="post-author-avatar">
                                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                                </div>
                                <div class="post-author-info">
                                    <h5><?php echo htmlspecialchars($user_name); ?></h5>
                                    <div class="post-date"><?php echo htmlspecialchars($post_date); ?></div>
                                </div>
                            </div>
                            <div class="post-actions">

                                <button type="button" class="btn-action btn-edit" title="Edit" onclick="toggleEditForm(<?php echo $post_id; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_post">
                                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                                    <button type="submit" class="btn-action btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this post?');">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Edit Form (Initially Hidden) -->
                        <div class="edit-post-form" id="edit-form-<?php echo $post_id; ?>" style="display: none;">
                            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
                                <input type="hidden" name="action" value="edit_post">
                                <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Post Title</label>
                                    <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($post_title); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Post Content</label>
                                    <textarea class="form-control" name="body" required><?php echo htmlspecialchars($post_body); ?></textarea>
                                </div>
                                <div class="edit-form-buttons">
                                    <button type="submit" class="btn-save-post">
                                        <i class="fas fa-check"></i> Save Changes
                                    </button>
                                    <button type="button" class="btn-cancel-edit" onclick="toggleEditForm(<?php echo $post_id; ?>)">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Post Display -->
                        <div class="post-display" id="post-display-<?php echo $post_id; ?>">
                            <h2 class="post-title"><?php echo htmlspecialchars($post_title); ?></h2>
                            <p class="post-body">
                                <?php echo nl2br(htmlspecialchars($post_body)); ?>
                            </p>
                        </div>

                        <div class="post-footer">
                            <div class="post-stat">
                                <i class="fas fa-comments"></i>
                                <span><?php echo count($all_comments); ?> Comments</span>
                            </div>
                            <div class="post-stat">
                                <i class="fas fa-clock"></i>
                                <span><?php echo htmlspecialchars($post_date); ?></span>
                            </div>
                        </div>

                        <!-- Comments Section -->
                        <div class="comments-section">
                            <!-- Add Comment Form (Top-level) -->
                            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" class="add-comment-form">
                                <input type="hidden" name="action" value="create_comment">
                                <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                                <input type="text" name="body" placeholder="Write a comment..." required>
                                <button type="submit" class="btn-comment">
                                    <i class="fas fa-paper-plane"></i> Post
                                </button>
                            </form>

                            <!-- Comments Tree -->
                            <?php if (count($comment_tree) > 0): ?>
                                <?php displayComments($comment_tree, $conn, $post_id, $user_id); ?>
                            <?php else: ?>
                                <div class="text-center py-3 text-muted">
                                    <i class="far fa-comment"></i> No comments yet. Be the first to comment!
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No posts yet</h3>
                    <p>Start creating your first post!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>