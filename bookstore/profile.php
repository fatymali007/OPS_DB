<?php
include 'includes/auth.php';
include 'includes/db.php';
auth_role('customer');
$id=(int) $_SESSION['user_id'];

if (isset($_POST['save'])) {
    $pwd=mysqli_real_escape_string($conn, $_POST['pwd']);
    $first=mysqli_real_escape_string($conn, $_POST['first_name']);
    $last=mysqli_real_escape_string($conn, $_POST['last_name']);
    $email=mysqli_real_escape_string($conn, $_POST['email']);
    $phone=mysqli_real_escape_string($conn, $_POST['phone']);
    $address=mysqli_real_escape_string($conn, $_POST['address']);

    if ($first != '' && $last!= '' &&$email !='' && $phone!= ''&& $address!= ''){
        if (!preg_match('/^[0-9]{10,12}$/', $phone)) {
        echo "<script>alert('PHONE MUST BE DIGITS ONLY, LIKE 0123456789');</script>";
        }
        else{
        $query=mysqli_query($conn,"SELECT username FROM Customer WHERE  email='$email' AND customer_id != $id");
        if (!$query) {
            die(mysqli_error($conn));
            }
        $tuple = mysqli_fetch_assoc($query);
        if ($tuple){
            echo "<script>alert('EMAIL ALREADY USED');</script>";}
        else{
            if ($pwd!=''){
                $query=mysqli_query($conn, "UPDATE customer SET first_name='$first', last_name='$last',email='$email', phone='$phone', shipping_address='$address',password='$pwd' WHERE customer_id='$id'");
            }
            else{
                $query=mysqli_query($conn, "UPDATE customer SET first_name='$first', last_name='$last',email='$email', phone='$phone', shipping_address='$address' WHERE customer_id='$id'");
            }
            if (!$query) {
                die(mysqli_error($conn));
            }
            echo "<script>alert('PROFILE UPDATED');</script>";
        }        
        }
    }
    else {
        echo "<script>alert('PLEASE FILL ALL THE REQUIRED FIELDS');</script>";
    }

}
$query = mysqli_query($conn,"SELECT * FROM customer WHERE customer_id=$id");
if (!$query) {
    die(mysqli_error($conn));
    }
$user = mysqli_fetch_assoc($query);
?>

<?php include 'includes/header.php'; ?>

<h1>Edit Profile</h1>

<form action="profile.php" method="post">
<table cellspacing="5" align="center">
        <tr><td>User name:</td>  
            <td><?= htmlspecialchars($user['username']) ?></td>
        </tr>
        <tr><td>First name:</td>
            <td><input type="text" name="first_name" maxlength="50" value="<?= htmlspecialchars($user['first_name']) ?>" required></td>
        </tr>
        <tr><td>Last name:</td>
            <td><input type="text" name="last_name" maxlength="50" value="<?= htmlspecialchars($user['last_name']) ?>" required></td>
        </tr>
        <tr><td>Email:</td>
            <td><input type="email" name="email" maxlength="100" value="<?= htmlspecialchars($user['email']) ?>" required></td>
        </tr>
        <tr><td>Phone:</td>
            <td><input type="text" name="phone" maxlength="12" value="<?= htmlspecialchars($user['phone']) ?>" required></td>
        </tr>
        <tr><td>Address:</td>
            <td><input type="text" name="address" maxlength="255" value="<?= htmlspecialchars($user['shipping_address']) ?>" required></td>
        </tr>
        <tr><td>Password:</td>
            <td><input type="password" name="pwd" maxlength="255" placeholder="leave blank to keep"></td>
        </tr>
        <tr><td></td>
            <td><input type="submit" name="save" value="Save"></td>
        </tr>
    </table>
</form>

</body>
</html>