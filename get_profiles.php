<?php
require_once("cors.php");
session_start();
require_once("database.php");

$user_id = $_SESSION['user_id'] ?? 1;

$queryProfiles = 'SELECT * FROM profiles WHERE user_id = :user_id';
$statementProfiles = $db->prepare($queryProfiles);
$statementProfiles->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$statementProfiles->execute();
$profiles = $statementProfiles->fetchAll(PDO::FETCH_ASSOC);
$statementProfiles->closeCursor();

echo json_encode($profiles);