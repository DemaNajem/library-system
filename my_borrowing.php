<?php
include "db.php";
check_login('Student');

$user_id = mysqli_real_escape_string($conn, $_SESSION['user_id']);

// active loans
$borrowed = mysqli_query($conn, "
    SELECT v.id_invoice, i.title, v.date_approval, v.due_date, v.status
    FROM invoices v
    JOIN borrowing_details d ON d.id_invoice = v.id_invoice
    JOIN items i ON i.id_item = d.id_item
    WHERE v.user_id = '$user_id' AND v.status = 'Approved'
    ORDER BY v.due_date
");

include "header.php";
?>

<h3>My Borrowing (active loans)</h3>
<table>
    <tr>
        <th>Request</th>
        <th>Book</th>
        <th>Approved on</th>
        <th>Due date (14 days)</th>
        <th>Status</th>
    </tr>
    <?php if (mysqli_num_rows($borrowed) == 0) { ?>
        <tr><td colspan="5">No active loans</td></tr>
    <?php } ?>
    <?php while ($row = mysqli_fetch_assoc($borrowed)) { ?>
    <tr>
        <td>#<?php echo $row['id_invoice']; ?></td>
        <td><?php echo e($row['title']); ?></td>
        <td><?php echo $row['date_approval']; ?></td>
        <td><?php echo $row['due_date']; ?></td>
        <td><span class="Approved">Approved</span></td>
    </tr>
    <?php } ?>
</table>

<?php include "footer.php"; ?>
