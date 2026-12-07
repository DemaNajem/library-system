<?php
include "db.php";
check_login('Employee');

$msg = $_SESSION['msg'] ?? "";
unset($_SESSION['msg']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = intval($_POST['id_invoice']);

    // approve
    if (isset($_POST['approve'])) {
        mysqli_query($conn, "UPDATE invoices
                             SET status = 'Approved', date_approval = CURDATE(),
                                 due_date = DATE_ADD(CURDATE(), INTERVAL " . LOAN_DAYS . " DAY)
                             WHERE id_invoice = $id AND status = 'Pending'");
        if (mysqli_affected_rows($conn) > 0) {
            $msg = "<p class='success'>Request #$id approved</p>";
        } else {
            $msg = "<p class='error'>Request #$id is not pending</p>";
        }
    }

    // reject
    if (isset($_POST['reject'])) {
        mysqli_query($conn, "UPDATE invoices SET status = 'Rejected' WHERE id_invoice = $id AND status = 'Pending'");
        if (mysqli_affected_rows($conn) > 0) {
            mysqli_query($conn, "UPDATE items SET status = 'Available'
                                 WHERE id_item IN (SELECT id_item FROM borrowing_details WHERE id_invoice = $id)");
            $msg = "<p class='success'>Request #$id rejected</p>";
        } else {
            $msg = "<p class='error'>Request #$id is not pending</p>";
        }
    }

    // process return
    if (isset($_POST['return'])) {
        $res = mysqli_query($conn, "SELECT due_date, user_id FROM invoices WHERE id_invoice = $id AND status = 'Approved'");
        $inv = mysqli_fetch_assoc($res);

        if ($inv) {
            $today = date('Y-m-d');
            $student = e($inv['user_id']);
            $late_days = (strtotime($today) - strtotime($inv['due_date'])) / 86400;
            $late_days = $late_days > 0 ? (int)$late_days : 0;
            $late_fee = $late_days * FINE_PER_DAY;

            mysqli_query($conn, "UPDATE invoices
                                 SET status = 'Returned', date_return = CURDATE(),
                                     late_days = $late_days, late_fee = $late_fee
                                 WHERE id_invoice = $id");
            mysqli_query($conn, "UPDATE items SET status = 'Available'
                                 WHERE id_item IN (SELECT id_item FROM borrowing_details WHERE id_invoice = $id)");

            if ($late_days > 0) {
                $msg = "<p class='error'>Return result: #$id (Student $student) returned $today ($late_days days late) &rarr; Late fee = $late_days x " . FINE_PER_DAY . " = JOD " . number_format($late_fee, 2) . " | Book status &rarr; Available</p>";
            } else {
                $msg = "<p class='success'>Return result: #$id (Student $student) returned $today on time &rarr; late days = 0, fee = 0 | Book status &rarr; Available</p>";
            }
        } else {
            $msg = "<p class='error'>Request #$id is not an active loan</p>";
        }
    }
    $_SESSION['msg'] = $msg;
    header("Location: review.php");
    exit;
}

// pending requests
$pending = mysqli_query($conn, "
    SELECT v.id_invoice, v.user_id, v.date_request, v.status, GROUP_CONCAT(i.title SEPARATOR ', ') AS books
    FROM invoices v
    JOIN borrowing_details d ON d.id_invoice = v.id_invoice
    JOIN items i ON i.id_item = d.id_item
    WHERE v.status = 'Pending'
    GROUP BY v.id_invoice
    ORDER BY v.id_invoice
");

// active loans
$active = mysqli_query($conn, "
    SELECT v.id_invoice, v.user_id, v.due_date, v.status, GROUP_CONCAT(i.title SEPARATOR ', ') AS books
    FROM invoices v
    JOIN borrowing_details d ON d.id_invoice = v.id_invoice
    JOIN items i ON i.id_item = d.id_item
    WHERE v.status = 'Approved'
    GROUP BY v.id_invoice
    ORDER BY v.due_date
");

include "header.php";
?>

<h3>Pending requests</h3>
<table>
    <tr>
        <th>Request</th>
        <th>Student ID</th>
        <th>Books</th>
        <th>Date</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php if (mysqli_num_rows($pending) == 0) { ?>
        <tr><td colspan="6">No pending requests</td></tr>
    <?php } ?>
    <?php while ($row = mysqli_fetch_assoc($pending)) { ?>
    <tr>
        <td>#<?php echo $row['id_invoice']; ?></td>
        <td><?php echo e($row['user_id']); ?></td>
        <td><?php echo e($row['books']); ?></td>
        <td><?php echo $row['date_request']; ?></td>
        <td><span class="Pending">Pending</span></td>
        <td>
            <form method="post">
                <input type="hidden" name="id_invoice" value="<?php echo $row['id_invoice']; ?>">
                <button type="submit" name="approve" class="green">Approve</button>
                <button type="submit" name="reject" class="red">Reject</button>
            </form>
        </td>
    </tr>
    <?php } ?>
</table>

<h3>Active loans - process return</h3>
<table>
    <tr>
        <th>Request</th>
        <th>Student ID</th>
        <th>Books</th>
        <th>Due date</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php if (mysqli_num_rows($active) == 0) { ?>
        <tr><td colspan="6">No active loans</td></tr>
    <?php } ?>
    <?php while ($row = mysqli_fetch_assoc($active)) { ?>
    <tr>
        <td>#<?php echo $row['id_invoice']; ?></td>
        <td><?php echo e($row['user_id']); ?></td>
        <td><?php echo e($row['books']); ?></td>
        <td><?php echo $row['due_date']; ?></td>
        <td><span class="Approved">Approved</span></td>
        <td>
            <form method="post">
                <input type="hidden" name="id_invoice" value="<?php echo $row['id_invoice']; ?>">
                <button type="submit" name="return" class="blue">Process Return</button>
            </form>
        </td>
    </tr>
    <?php } ?>
</table>

<?php echo $msg; ?>

<?php include "footer.php"; ?>
