<?php
include "db.php";
check_login('Employee');

$msg = $_SESSION['msg'] ?? "";
unset($_SESSION['msg']);
$edit = ['id_item' => '', 'title' => '', 'author' => '', 'description' => ''];

// delete
if (isset($_POST['delete'])) {
    $id = intval($_POST['id_item']);
    $res = mysqli_query($conn, "SELECT status FROM items WHERE id_item = $id");
    $book = mysqli_fetch_assoc($res);
    $used = mysqli_query($conn, "SELECT 1 FROM borrowing_details WHERE id_item = $id LIMIT 1");

    if (!$book) {
        $msg = "<p class='error'>Book not found</p>";
    } elseif ($book['status'] == 'Borrowed') {
        $msg = "<p class='error'>Can't delete a borrowed book</p>";
    } elseif (mysqli_num_rows($used) > 0) {
        $msg = "<p class='error'>Can't delete this book, it has borrowing records</p>";
    } else {
        mysqli_query($conn, "DELETE FROM items WHERE id_item = $id");
        $msg = "<p class='success'>Book deleted</p>";
    }
}

// add / update
if (isset($_POST['save'])) {
    $id = intval($_POST['id_item']);
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $description = trim($_POST['description']);

    if ($title == "" || $author == "") {
        $msg = "<p class='error'>Title and author are required</p>";
    } elseif (mb_strlen($title) > 100 || mb_strlen($author) > 100) {
        $msg = "<p class='error'>Title and author must be 100 characters or less</p>";
    } else {
        $t = mysqli_real_escape_string($conn, $title);
        $a = mysqli_real_escape_string($conn, $author);
        $d = mysqli_real_escape_string($conn, $description);

        if ($id > 0) {
            mysqli_query($conn, "UPDATE items SET title = '$t', author = '$a', description = '$d' WHERE id_item = $id");
            $msg = "<p class='success'>Book updated</p>";
        } else {
            mysqli_query($conn, "INSERT INTO items (title, author, category, description) VALUES ('$t', '$a', '', '$d')");
            $msg = "<p class='success'>Book added</p>";
        }
    }
}

// redirect after any POST so refresh doesn't resend the form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_SESSION['msg'] = $msg;
    header("Location: books.php");
    exit;
}

// load for edit
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $res = mysqli_query($conn, "SELECT * FROM items WHERE id_item = $id");
    if ($row = mysqli_fetch_assoc($res)) {
        $edit = $row;
    }
}

// book waiting for delete confirmation
$confirm = null;
if (isset($_GET['confirm'])) {
    $id = intval($_GET['confirm']);
    $res = mysqli_query($conn, "SELECT id_item, title FROM items WHERE id_item = $id");
    $confirm = mysqli_fetch_assoc($res);
}

$items = mysqli_query($conn, "SELECT * FROM items ORDER BY id_item");

include "header.php";
?>

<h3>Book Management</h3>
<a href="books.php" class="btn">+ Add New Book</a>
<?php echo $msg; ?>

<?php if ($confirm) { ?>
<div class="confirm-box">
    Confirm delete: remove "<?php echo e($confirm['title']); ?>"?
    <form method="post">
        <input type="hidden" name="id_item" value="<?php echo $confirm['id_item']; ?>">
        <button type="submit" name="delete" class="red">Delete</button>
        <a href="books.php" class="btn grey">Cancel</a>
    </form>
</div>
<?php } ?>

<form method="post" class="book-form">
    <h4><?php echo $edit['id_item'] ? "Edit book" : "Add book"; ?></h4>
    <input type="hidden" name="id_item" value="<?php echo $edit['id_item']; ?>">

    <label>Title</label>
    <input type="text" name="title" maxlength="100" value="<?php echo e($edit['title']); ?>" required>

    <label>Author</label>
    <input type="text" name="author" maxlength="100" value="<?php echo e($edit['author']); ?>" required>

    <label>Description</label>
    <input type="text" name="description" value="<?php echo e($edit['description']); ?>">

    <button type="submit" name="save" class="green">Save</button>
</form>

<table>
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Author</th>
        <th>Description</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php if (mysqli_num_rows($items) == 0) { ?>
        <tr><td colspan="6">No books yet</td></tr>
    <?php } ?>
    <?php while ($row = mysqli_fetch_assoc($items)) { ?>
    <tr>
        <td><?php echo $row['id_item']; ?></td>
        <td><?php echo e($row['title']); ?></td>
        <td><?php echo e($row['author']); ?></td>
        <td><?php echo e($row['description']); ?></td>
        <td><span class="<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
        <td>
            <a href="books.php?edit=<?php echo $row['id_item']; ?>" class="btn">Edit</a>
            <?php if ($row['status'] == 'Borrowed') { ?>
                <button class="red" disabled>Delete</button>
            <?php } else { ?>
                <a href="books.php?confirm=<?php echo $row['id_item']; ?>" class="btn red">Delete</a>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
<p class="note">One copy per book, no classification codes.</p>

<?php include "footer.php"; ?>
