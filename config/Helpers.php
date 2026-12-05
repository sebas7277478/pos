<?php
function strClean($cadena)
{
    $string = preg_replace(['/\s+/','/^\s|\s$/'],[' ',''], $cadena);
    $string = trim($string);
    $string = stripslashes($string);
    $string = str_ireplace('<script>', '', $string);
    $string = str_ireplace('</script>', '', $string);
    $string = str_ireplace('<script type=>', '', $string);
    $string = str_ireplace('<script src>', '', $string);
    $string = str_ireplace('SELECT * FROM', '', $string);
    $string = str_ireplace('DELETE FROM', '', $string);
    $string = str_ireplace('INSERT INTO', '', $string);
    $string = str_ireplace('SELECT COUNT(*) FROM', '', $string);
    $string = str_ireplace('DROP TABLE', '', $string);
    $string = str_ireplace("OR '1'='1", '', $string);
    $string = str_ireplace('OR ´1´=´1', '', $string);
    $string = str_ireplace('IS NULL', '', $string);
    $string = str_ireplace('LIKE "', '', $string);
    $string = str_ireplace("LIKE '", '', $string);
    $string = str_ireplace('LIKE ´', '', $string);
    $string = str_ireplace('OR "a"="a', '', $string);
    $string = str_ireplace("OR 'a'='a", '', $string);
    $string = str_ireplace('OR ´a´=´a', '', $string);
    $string = str_ireplace('--', '', $string);
    $string = str_ireplace('^', '', $string);
    $string = str_ireplace('[', '', $string);
    $string = str_ireplace(']', '', $string);
    $string = str_ireplace('==', '', $string);
    return $string;
}

function verificar($valor)
{
    $indice = array_search($valor, $_SESSION['permisos'], true);
    return is_numeric($indice);
}

/**
 * Revisa una imagen subida ($_FILES['campo']). Devuelve '' si es válida o el mensaje de error.
 * Se mira el contenido real del archivo (no el nombre ni lo que dice el navegador):
 * solo JPG, PNG, GIF o WEBP y como máximo $maxMB megas.
 */
function errorImagenSubida($archivo, $maxMB = 2)
{
    if (!is_array($archivo) || !isset($archivo['error'])) {
        return 'NO SE RECIBIÓ LA IMAGEN';
    }
    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'LA IMAGEN EXCEDE ' . $maxMB . 'MB';
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return 'ERROR AL SUBIR LA IMAGEN';
    }
    if ($archivo['size'] > $maxMB * 1024 * 1024) {
        return 'LA IMAGEN EXCEDE ' . $maxMB . 'MB';
    }
    $info = @getimagesize($archivo['tmp_name']);
    $permitidos = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP);
    if ($info === false || !in_array($info[2], $permitidos, true)) {
        return 'EL ARCHIVO NO ES UNA IMAGEN VÁLIDA (JPG, PNG, GIF O WEBP)';
    }
    return '';
}

/** true si en $_FILES[$campo] vino un archivo (aunque sea inválido). */
function seSubioArchivo($campo)
{
    return isset($_FILES[$campo]['error']) && $_FILES[$campo]['error'] !== UPLOAD_ERR_NO_FILE;
}
