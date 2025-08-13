<?php
$password = 'admin'; // The password you want to hash
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
echo $hashedPassword;
?>