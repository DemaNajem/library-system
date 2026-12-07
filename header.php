<?php
$pending_count = 0;
if ($_SESSION['role'] == 'Employee') {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM invoices WHERE status = 'Pending'");
    $pending_count = mysqli_fetch_assoc($r)['c'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Library System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="top">Library System - <?php echo e($_SESSION['name']); ?> (<?php echo $_SESSION['role']; ?>)</div>
<div class="side">
    <?php if ($_SESSION['role'] == 'Student') { ?>
        <a href="search.php">Browse & Search</a>
        <a href="my_borrowing.php">My Borrowing</a>
        <a href="my_requests.php">My Requests</a>
    <?php } else { ?>
        <a href="review.php">Requests <?php if ($pending_count > 0) echo "<b class='count'>$pending_count</b>"; ?></a>
        <a href="books.php">Books</a>
    <?php } ?>
    <br>
    <a href="logout.php">Logout</a>
</div>
<div class="container">
<?php if ($pending_count > 0) { ?>
    <p class="alert"><?php echo $pending_count; ?> pending request(s) need review</p>
<?php } ?>
