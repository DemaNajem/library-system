<?php
include "db.php";

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] == 'Employee' ? "review.php" : "search.php"));
    exit;
}

$login_error = "";
$reg_error = "";
$reg_success = "";

// ---------- Sign In ----------
if (isset($_POST['login'])) {
    $user_id = mysqli_real_escape_string($conn, trim($_POST['user_id']));
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM user WHERE user_id = '$user_id'");
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        header("Location: " . ($user['role'] == 'Employee' ? "review.php" : "search.php"));
        exit;
    } else {
        $login_error = "Invalid ID or password";
    }
}

// ---------- Create Account ----------
if (isset($_POST['register'])) {
    $user_id = trim($_POST['user_id']);
    $username = trim($_POST['username']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $role = $_POST['role'] == 'Employee' ? 'Employee' : 'Student';
    $code = trim($_POST['code'] ?? '');

    $uid = mysqli_real_escape_string($conn, $user_id);
    $check = mysqli_query($conn, "SELECT user_id FROM user WHERE user_id = '$uid'");

    if ($user_id == "" || $username == "" || $phone == "" || $password == "") {
        $reg_error = "Please fill all fields";
    } elseif (!preg_match('/^[0-9]{1,20}$/', $user_id)) {
        $reg_error = "ID must be numbers only (max 20)";
    } elseif (mb_strlen($username) > 50) {
        $reg_error = "User name must be 50 characters or less";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $reg_error = "Phone number must be 10 digits";
    } elseif (strlen($password) < 6) {
        $reg_error = "Password must be at least 6 characters";
    } elseif (mysqli_num_rows($check) > 0) {
        $reg_error = "This ID is already registered";
    } elseif ($role == 'Employee' && $code != EMPLOYEE_CODE) {
        $reg_error = "Wrong staff code";
    } else {
        $name = mysqli_real_escape_string($conn, $username);
        $ph = mysqli_real_escape_string($conn, $phone);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO user (user_id, username, password, phone, role)
                             VALUES ('$uid', '$name', '$hash', '$ph', '$role')");
        $reg_success = "Account created";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sign In / Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="top">Library System</div>
<div class="forms">

    <div class="box">
        <h3>SIGN IN</h3>
        <form method="post">
            <label>University/Employee ID</label>
            <input type="text" name="user_id" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" name="login">Login</button>
        </form>
        <?php if ($login_error) echo "<p class='error'>$login_error</p>"; ?>
    </div>

    <div class="box">
        <h3>CREATE ACCOUNT</h3>
        <p class="note"><span class="req">*</span> Required field</p>
        <form method="post" id="regForm">
            <label>University/Employee ID <span class="req">*</span></label>
            <input type="text" name="user_id" maxlength="20" pattern="[0-9]+" title="Numbers only" required>
            <small class="hint">Numbers only</small>

            <label>User name <span class="req">*</span></label>
            <input type="text" name="username" maxlength="50" required>
            <small class="hint">Max 50 characters</small>

            <label>Password <span class="req">*</span></label>
            <input type="password" name="password" minlength="6" title="At least 6 characters" required>
            <small class="hint">At least 6 characters</small>

            <label>Phone <span class="req">*</span></label>
            <input type="text" name="phone" maxlength="10" pattern="[0-9]{10}" title="10 digits" placeholder="07XXXXXXXX" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
            <small class="hint">Must be 10 digits</small>

            <label>Account type <span class="req">*</span></label>
            <select name="role" id="role" onchange="toggleCode()">
                <option value="Student">Student</option>
                <option value="Employee">Employee</option>
            </select>

            <label>Staff code (Employee only) <span class="req" id="codeStar" style="display:none">*</span></label>
            <input type="text" name="code" id="code" disabled>
            <small class="hint" id="codeHint" style="display:none">Required for employees</small>

            <button type="submit" name="register" id="regBtn" disabled>Register</button>
        </form>
        <?php if ($reg_error) echo "<p class='error'>$reg_error</p>"; ?>
        <?php if ($reg_success) echo "<p class='success'>$reg_success</p>"; ?>
    </div>

</div>

<script>
var form = document.getElementById('regForm');
var btn = document.getElementById('regBtn');

function checkForm() {
    // show hint in red for any field that is filled but not valid
    var inputs = form.querySelectorAll('input');
    for (var i = 0; i < inputs.length; i++) {
        var hint = inputs[i].nextElementSibling;
        if (hint && hint.classList.contains('hint')) {
            if (inputs[i].value != '' && !inputs[i].checkValidity()) {
                hint.classList.add('bad');
            } else {
                hint.classList.remove('bad');
            }
        }
    }
    btn.disabled = !form.checkValidity();
}

function toggleCode() {
    var isEmployee = document.getElementById('role').value == 'Employee';
    var code = document.getElementById('code');
    code.disabled = !isEmployee;
    code.required = isEmployee;
    if (!isEmployee) code.value = '';
    document.getElementById('codeStar').style.display = isEmployee ? 'inline' : 'none';
    document.getElementById('codeHint').style.display = isEmployee ? 'block' : 'none';
    checkForm();
}

form.addEventListener('input', checkForm);
</script>
</body>
</html>
