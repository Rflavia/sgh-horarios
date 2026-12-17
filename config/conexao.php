<?php
// config/conexao.php

$host = 'localhost'; 
$dbname = 'sgh_bd'; // <-- NOVO NOME DO BANCO AQUI
$user = 'root'; 
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (PDOException $e) {
    die("<h1>Erro de Ligação</h1><p>" . $e->getMessage() . "</p>");
}
?>