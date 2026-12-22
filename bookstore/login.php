
<?php
session_start();
include 'includes/db.php';

if (isset($_POST['GO'])) {
    $name=mysqli_real_escape_string($conn,$_POST['name']);
    $pwd=mysqli_real_escape_string($conn,$_POST['pwd']);

    if ($name != ''&& $pwd != '') {
        
        $role='admin';
        $query = mysqli_query($conn, "SELECT admin_id AS id, username, password FROM admin WHERE username='$name'");
        if (!$query) {
            die(mysqli_error($conn));
            }
        $tuple = mysqli_fetch_assoc($query);
        if (!$tuple){
            $role='customer';
            $query = mysqli_query($conn, "SELECT customer_id AS id, username, password FROM customer WHERE username='$name'");
            if (!$query) {
                die(mysqli_error($conn));
                }
            $tuple = mysqli_fetch_assoc($query);
        }        
        if ($tuple) {
            if ($tuple['password'] == $pwd) {
            $_SESSION['user_id']  = $tuple['id'];
            $_SESSION['username'] = $tuple['username'];
            $_SESSION['role']     = $role;
            header("Location: index.php");
            exit;
            }
            else {
                echo "<script>alert('INCORRECT USERNAME OR PASSWORD!!!');</script>";
            }
        } else {
            echo "<script>alert('USERNAME DOES NOT EXIST!!!');</script>";
        }
    }
    else {
        echo "PLEASE FILL ALL THE REQUIRED FIELDS";
    }

}

?>

<?php include 'includes/header.php'; ?>

<h1>Login</h1>

<form action="login.php" method="post" onsubmit="return val_login()">
    <table cellspacing="5" align="center">
        <tr>
            <td>User name:</td>
            <td><input type="text" name="name" id="name" ></td>
        </tr>
        <tr>
            <td>Password:</td>
            <td><input type="password" name="pwd" id="pwd"></td>
        </tr>
            <td></td>
            <td><input type="submit" name="GO" value="GO"></td>
        </tr>
    </table>
</form>

<script>
function val_login() {
    let name = document.getElementById("name").value;
    let password = document.getElementById("pwd").value;

    if (password === "" || name.trim()===  "") {
        alert('PLEASE FILL ALL THE REQUIRED FIELDS!!!');
        return false;
    }

    return true;
}
</script>
</body>
</html>