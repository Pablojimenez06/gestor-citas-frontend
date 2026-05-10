<?php
session_start();
session_destroy();
header('Location: /proyecto/gestor-citas-frontend/login.php');
exit;