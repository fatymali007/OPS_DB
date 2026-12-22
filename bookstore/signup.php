<?php
session_start();
include 'includes/db.php';

if (isset($_POST['GO'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $pwd      = mysqli_real_escape_string($conn, $_POST['pwd']);
    $first    = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last     = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $phone    = mysqli_real_escape_string($conn, $_POST['phone']);
    $address  = mysqli_real_escape_string($conn, $_POST['address']);

    if ($username != ''&& $pwd!= '' && $first != '' && $last!= '' &&$email !='' && $phone!= ''&& $address!= ''){
        if (!preg_match('/^[0-9]{10,12}$/', $phone)) {
        echo "<script>alert('PHONE MUST BE DIGITS ONLY, LIKE 0123456789');</script>";
        }
        else{
        $query=mysqli_query($conn,"SELECT username FROM Customer WHERE username='$username' OR email='$email' UNION SELECT username FROM Admin WHERE username='$username'");
        if (!$query) {
            die(mysqli_error($conn));
            }
        $tuple = mysqli_fetch_assoc($query);
        if ($tuple){
            echo "<script>alert('USER NAME OR EMAIL ALREADY USED');</script>";}
        else{
            mysqli_query($conn, "INSERT INTO Customer (username, password, first_name, last_name, email, phone, shipping_address) VALUES ('$username', '$pwd', '$first', '$last', '$email', '$phone', '$address')");
            header("Location: login.php");
            exit;
        }        
        }
    }
    else {
        echo "<script>alert('PLEASE FILL ALL THE REQUIRED FIELDS');</script>";
    }

}

?>

<?php include 'includes/header.php'; ?>

<h1>Signup</h1>

<form action="signup.php" method="post">
<table cellspacing="5" align="center">
        <tr><td>User name:
            </td>  
            <td><input type="text" name="username" maxlength="50" required>
            </td>
        </tr>
        <tr><td>Password:
            </td>
            <td><input type="password" name="pwd" maxlength="255" required>
            </td>
        </tr>
        <tr><td>First name:
            </td>
            <td><input type="text" name="first_name" maxlength="50" required>
            </td>
        </tr>
        <tr><td>Last name:
            </td>
            <td><input type="text" name="last_name" maxlength="50" required>
            </td>
        </tr>
        <tr><td>Email:
            </td>
            <td><input type="email" name="email" maxlength="100" required>
            </td>
        </tr>
        <tr><td>Phone:
            </td>
            <td><input type="text" name="phone" maxlength="13" required>
            </td>
        </tr>
        <tr><td>Address:
            </td>
            <td><input type="text" name="address" maxlength="255" required>
            </td>
        </tr>
        <tr><td></td>
            <td><input type="submit" name="GO" value="GO">
            </td>
        </tr>
    </table>
</form>

</body>
</html>