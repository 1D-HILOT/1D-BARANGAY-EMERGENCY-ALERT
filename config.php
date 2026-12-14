<?php
declare(strict_types=1);
// Fill DB_PASS privately after uploading. Never commit a real password.
const DB_HOST='sql204.infinityfree.com';
const DB_NAME='if0_43696139_bea';
const DB_USER='if0_43696139';
const DB_PASS='';
const APP_NAME='ACTIONAGAD';
const APP_URL='';
const MAIL_FROM='no-reply@example.com';
const SESSION_NAME='actionagad_session';
function db(): PDO {
 static $pdo=null;
 if($pdo instanceof PDO)return $pdo;
 $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES=>false
 ]);
 return $pdo;
}
