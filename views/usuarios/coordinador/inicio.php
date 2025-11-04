<?php
session_start();
echo "Bienvenido : " . ($_SESSION['user_name'] ?? '');
