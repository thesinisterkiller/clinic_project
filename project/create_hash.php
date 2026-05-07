<?php
echo "Хеш для пароля 'manager123': " . password_hash('manager123', PASSWORD_DEFAULT) . "<br>";
echo "Хеш для пароля '123456': " . password_hash('123456', PASSWORD_DEFAULT) . "<br>";
?>