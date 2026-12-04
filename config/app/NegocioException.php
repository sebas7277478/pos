<?php
/**
 * Error "esperado" de la lógica del negocio (stock insuficiente, caja cerrada, etc.).
 * El mensaje se le muestra tal cual al usuario. Cualquier otra excepción se
 * considera un error técnico y solo se escribe en el log.
 */
class NegocioException extends Exception
{
}

?>
