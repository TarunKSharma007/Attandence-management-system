<?php
$server= "localhost";
$user= "root";
$pass= ""; 
$db= "attendence_system";  

$conn = new mysqli("$server", "$user", "$pass", "$db");

if ($conn->connect_error) {
   echo"something went wrong";
}
?>