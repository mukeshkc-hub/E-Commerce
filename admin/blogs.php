<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Delete blog
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM blogs WHERE id = ?");
    $stmt->execute([$id]);
    redirect('blogs.php');
}

// Add/Edit blog
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_blog'])) {
    $title = sanitize($_POST['title']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $content = $_POST['content'];
    
    $image = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image = uploadFile($_FILES['image'], '../uploads/blogs/');
    }
    
    if($_POST['blog_id']) {
        if($image) {
            $stmt = $pdo->prepare("UPDATE blogs SET title=?, slug=?, content=?, image=? WHERE id=?");
            $stmt->execute([$title, $slug, $content, $image, $_POST['blog_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE blogs SET title=?, slug=?, content=? WHERE id=?");
            $stmt->execute([$title, $slug, $content, $_POST['blog_id']]);
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO blogs (title, slug, content, image) VALUES (?,?,?,?)");
        $stmt->execute([$title, $slug, $content, $image]);
    }
    redirect('blogs.php');
}

$blogs = $pdo->query("SELECT * FROM blogs ORDER BY id DESC")->fetchAll();

include 'includes/admin-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between pt-3">
                <h2>Blog/News Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#blogModal" onclick="resetBlogForm()">+ Add New Post</button>
            </div>
            
            <div class="table-responsive mt-4">
                <table class="table table-bordered">
                    <thead class="table-primary">
                        <tr><th>ID</th><th>Image</th><th>Title</th><th>Created Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($blogs as $blog): ?>
                        <tr>
                            <td><?= $blog['id'] ?></td>
                            <td>
                                <?php if($blog['image']): ?>
                                    <img src="../uploads/blogs/<?= $blog['image'] ?>" width="60" height="40" style="object-fit:cover">
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($blog['title']) ?></td>
                            <td><?= date('d M Y', strtotime($blog['created_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editBlog(<?= htmlspecialchars(json_encode($blog)) ?>)">Edit</button>
                                <a href="blogs.php?delete=<?= $blog['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this post?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!-- Blog Modal -->
<div class="modal fade" id="blogModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Add/Edit Blog Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="blog_id" id="blog_id" value="0">
                    <div class="mb-3">
                        <label>Title</label>
                        <input type="text" name="title" id="blog_title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Content</label>
                        <textarea name="content" id="blog_content" class="form-control" rows="6" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Featured Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="save_blog" class="btn btn-primary">Save Post</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetBlogForm() {
    document.getElementById('blog_id').value = '0';
    document.getElementById('blog_title').value = '';
    document.getElementById('blog_content').value = '';
}

function editBlog(blog) {
    document.getElementById('blog_id').value = blog.id;
    document.getElementById('blog_title').value = blog.title;
    document.getElementById('blog_content').value = blog.content;
    var modal = new bootstrap.Modal(document.getElementById('blogModal'));
    modal.show();
}
</script>

<?php include 'includes/admin-footer.php'; ?>