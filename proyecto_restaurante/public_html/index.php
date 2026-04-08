<?php
// Parte 3, punto 5: Iniciamos sesión al principio del archivo de biblioteca
if (session_status() === PHP_SESSION_NONE)
    session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once("etc/parametros.php");
require_once("lib/libreria.php");
require_once("lib/restaurante.php");

//------------------------------------------------------------
$conn = pg_conectar($host, $dbname, $user, $password);
$contenido = "";

$opcion = "";
if (isset($_REQUEST['opcion']))
    $opcion = $_REQUEST['opcion'];

if ($opcion != "") {
    $funcion = "fn_".$opcion;
    if (function_exists($funcion))
        $contenido = $funcion($conn);
    else
        $contenido = fn_menu_opciones($conn);
} else {
    $contenido = fn_menu_opciones($conn);
}

//------------------------------------------------------------
// Permite que index.php pueda escribir toda la página web o
// (si viene "plano" en _REQUEST) sólo imprimirá la respuesta
// que brinde la función.
if (!isset($_REQUEST['plano'])) {
    $esqueleto = file_get_contents("esqueleto.html");
    $html = sprintf($esqueleto, $contenido);
} else
    $html = $contenido;

print $html;

//------------------------------------------------------------
?>
