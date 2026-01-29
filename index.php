<?php
// Перенаправление на страницу авторизации или дашборд
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
} else {
    header('Location: auth.php');
}
exit();
?>