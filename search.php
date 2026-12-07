<?php
include "db.php";
check_login('Student');

$msg = $_SESSION['msg'] ?? "";
unset($_SESSION['msg']);

// send borrow request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $items = $_POST['items'] ?? [];

    if (count($items) == 0) {
        $msg = "<p class='error'>Please select at least one book</p>";
    } else {
        $user_id = mysqli_real_escape_string($conn, $_SESSION['user_id']);
        $valid = [];

        foreach ($items as $id_item) {
            $id_item = intval($id_item);
            // NFR-4: book must be available and not in any active transaction
            $check = mysqli_query($conn, "
                SELECT i.id_item FROM items i
                WHERE i.id_item = $id_item AND i.status = 'Available'
                AND NOT EXISTS (
                    SELECT 1 FROM borrowing_details d
                    JOIN invoices v ON v.id_invoice = d.id_invoice
                    WHERE d.id_item = i.id_item AND v.status IN ('Pending','Approved')
                )");
            if (mysqli_num_rows($check) > 0) {
                $valid[] = $id_item;
            }
        }

        if (count($valid) == 0) {
            $msg = "<p class='error'>Selected books are not available</p>";
        } else {
            mysqli_query($conn, "INSERT INTO invoices (user_id, date_request, status) VALUES ('$user_id', CURDATE(), 'Pending')");
            $id_invoice = mysqli_insert_id($conn);

            foreach ($valid as $id_item) {
                mysqli_query($conn, "INSERT INTO borrowing_details (id_invoice, id_item) VALUES ($id_invoice, $id_item)");
                mysqli_query($conn, "UPDATE items SET status = 'Borrowed' WHERE id_item = $id_item");
            }
            $msg = "<p class='success'>Borrow request #$id_invoice sent successfully</p>";
            if (count($valid) < count($items)) {
                $msg .= "<p class='error'>Some selected books were no longer available</p>";
            }
        }
    }
    $_SESSION['msg'] = $msg;
    header("Location: search.php");
    exit;
}

// search
$q = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM items";
if ($q != "") {
    $s = mysqli_real_escape_string($conn, $q);
    $sql .= " WHERE title LIKE '%$s%' OR author LIKE '%$s%'";
}
$sql .= " ORDER BY title";
$result = mysqli_query($conn, $sql);

include "header.php";
?>

<h3>Browse & Search Books</h3>
<?php echo $msg; ?>

<form method="get">
    <input type="text" name="q" class="small" placeholder="Search by title or author..." value="<?php echo e($q); ?>">
    <button type="submit">Search</button>
</form>

<form method="post">
    <table>
        <tr>
            <th>Select</th>
            <th>Title</th>
            <th>Author</th>
            <th>Description</th>
            <th>Status</th>
        </tr>
        <?php if (mysqli_num_rows($result) == 0) { ?>
            <tr><td colspan="5">No books found</td></tr>
        <?php } ?>
        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
        <tr>
            <td><input type="checkbox" name="items[]" value="<?php echo $row['id_item']; ?>" <?php if ($row['status'] != 'Available') echo "disabled"; ?>></td>
            <td><?php echo e($row['title']); ?></td>
            <td><?php echo e($row['author']); ?></td>
            <td><?php echo e($row['description']); ?></td>
            <td><span class="<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
        </tr>
        <?php } ?>
    </table>
    <button type="submit">Request selected books</button>
</form>

<?php include "footer.php"; ?>
