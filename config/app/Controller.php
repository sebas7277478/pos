<?php
class Controller{
    public $views, $model;
    public function __construct() {
        $this->views = new Views();
        $this->cargarModel();
    }
    public function cargarModel()
    {
        $model = get_class($this).'Model';
        $ruta = 'models/' . $model . '.php';
        if (file_exists($ruta)) {
            require_once $ruta;
            $this->model = new $model();
        }
    }
    /**
     * Convierte una excepción en la respuesta JSON para el usuario.
     * - NegocioException: se muestra el mensaje (stock insuficiente, caja cerrada...).
     * - Cualquier otra: error técnico, se guarda en el log y el usuario ve un mensaje genérico.
     */
    protected function respuestaError($e, $mensajeGenerico)
    {
        if ($e instanceof NegocioException) {
            return array('msg' => $e->getMessage(), 'type' => 'warning');
        }
        error_log('[POS] ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        return array('msg' => $mensajeGenerico, 'type' => 'error');
    }
}

?>