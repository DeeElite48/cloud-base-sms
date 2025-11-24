<?php
// hash_password.php

// The password to hash
$password = 'admin';

// Create a secure hash (uses bcrypt or Argon2 depending on your PHP build)
// PASSWORD_DEFAULT chooses a strong algorithm available on the server.
$hash = password_hash($password, PASSWORD_DEFAULT);

// Print the hash so you can copy it to your database
echo "Plain:  {$password}\n";
echo "Hash:   {$hash}\n";

