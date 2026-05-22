<?php
echo "admin123: " . password_hash('admin123', PASSWORD_DEFAULT) . "\n";
echo "user123: " . password_hash('user123', PASSWORD_DEFAULT) . "\n";
echo "guest123: " . password_hash('guest123', PASSWORD_DEFAULT) . "\n";
?>
