<?php
include "db.php";
check_login('Student');

$user_id = mysqli_real_escape_string($conn, $_SESSION['user_id']);

// current requests (pending / rejected)
$requests = mysqli_query($conn, "
    SELECT v.id_invoice, v.date_request, v.status, GROUP_CONCAT(i.title SEPARATOR ', ') AS books
    FROM invoices v
    JOIN borrowing_details d ON d.id_invoice = v.id_invoice
    JOIN items i ON i.id_item = d.id_item
    WHERE v.user_id = '$user_id' AND v.status IN ('Pending','Rejected')
    GROUP BY v.id_invoice
    ORDER BY v.id_invoice DESC
");

include "header.php";
?>

<h3>My Requests</h3>
<table>
    <tr>
        <th>Request</th>
        <th>Book</th>
        <th>Requested on</th>
        <th>Status</th>
    </tr>
    <?php if (mysqli_num_rows($requests) == 0) { ?>
        <tr><td colspan="4">No requests</td></tr>
    <?php } ?>
    <?php while ($row = mysqli_fetch_assoc($requests)) { ?>
    <tr>
        <td>#<?php echo $row['id_invoice']; ?></td>
        <td><?php echo e($row['books']); ?></td>
        <td><?php echo $row['date_request']; ?></td>
        <td><span class="<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
    </tr>
    <?php } ?>
</table>

<?php include "footer.php"; ?>
