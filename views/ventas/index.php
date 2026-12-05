<?php include_once 'views/templates/header.php'; ?>

<div class="card">
    <div class="card-body">
        <nav>
            <div class="nav nav-tabs" id="nav-tab" role="tablist">
                <button class="nav-link active" id="nav-ventas-tab" data-bs-toggle="tab" data-bs-target="#nav-ventas" type="button" role="tab" aria-controls="nav-ventas" aria-selected="true">Ventas</button>
                <button class="nav-link" id="nav-historial-tab" data-bs-toggle="tab" data-bs-target="#nav-historial" type="button" role="tab" aria-controls="nav-historial" aria-selected="false">Historial</button>
            </div>
        </nav>
        <div class="tab-content" id="nav-tabContent">
            <div class="tab-pane fade show active p-3" id="nav-ventas" role="tabpanel" aria-labelledby="nav-ventas-tab" tabindex="0">
                <h5 class="card-title text-center"><i class="fas fa-cash-register"></i> Nueva Venta</h5>
                <hr>
                <div class="row mb-2">
                    <div class="col-md-6">
                        <div class="btn-group btn-group-toggle mb-2" data-toggle="buttons">
                            <label class="btn btn-primary">
                                <input type="radio" id="barcode" checked name="buscarProducto"><i class="fas fa-barcode"></i> Barcode
                            </label>
                            <label class="btn btn-info">
                                <input type="radio" id="nombre" name="buscarProducto"><i class="fas fa-list"></i> Nombre
                            </label>
                        </div>
                    </div>

                    <div class="col-md-3 mb-2">
                        <div class="input-group">
                            <span class="input-group-text">Serie</span>
                            <input class="form-control" type="text" id="serieVenta" value="<?php echo $data['serie'][0]; ?>" disabled>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="btn-group-toggle float-end" data-toggle="buttons">
                            <label class="btn btn-primary">
                                <input type="checkbox" id="impresion_directa"> Impresión Directa
                            </label>
                        </div>
                    </div>
                </div>

                <!-- input para buscar codigo -->
                <div class="input-group mb-2" id="containerCodigo">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input class="form-control" type="text" id="buscarProductoCodigo" placeholder="Ingrese Barcode - Enter" autocomplete="off">
                </div>

                <!-- input para buscar nombre -->
                <div class="input-group d-none mb-2" id="containerNombre">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input class="form-control" type="text" id="buscarProductoNombreVentas" placeholder="Buscar Producto" autocomplete="off">
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <span class="text-danger fw-bold" id="errorBusqueda"></span>
                    <small class="text-muted ms-auto" id="ayudaAtajos">
                        <kbd>F3</kbd> Código · <kbd>F4</kbd> Nombre · <kbd>3*</kbd>código = 3 unidades ·
                        <kbd>F9</kbd> Cliente · <kbd>F8</kbd> Pagar con · <kbd>F2</kbd> Cobrar
                    </small>
                    <button class="btn btn-outline-danger btn-sm" type="button" id="btnVaciarCarrito" title="Quitar todos los productos">
                        <i class="fas fa-trash"></i> Vaciar
                    </button>
                </div>

                <!-- table productos -->

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle" id="tblNuevaVenta" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Cantidad</th>
                                <th>SubTotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                <hr>

                <div class="row justify-content-between">
                    <div class="col-md-4">
                        <label>Buscar Cliente</label>
                        <div class="input-group mb-2">
                            <input type="hidden" id="idCliente" value="1">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input class="form-control" type="text" id="buscarCliente" placeholder="Buscar Cliente">
                        </div>

                        <span class="text-danger fw-bold mb-2" id="errorCliente"></span>

                        <label>Telefono</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            <input class="form-control" type="text" id="telefonoCliente" placeholder="Telefono" disabled>
                        </div>

                        <label>Dirección</label>
                        <ul class="list-group">
                            <li class="list-group-item" id="direccionCliente"><i class="fas fa-home"></i></li>
                        </ul>
                    </div>

                    <div class="col-md-4">
                        <label>Pagar con</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                            <input class="form-control" type="text" inputmode="decimal" id="pagar_con" placeholder="0.00" autocomplete="off">
                        </div>
                        <!-- Pago rápido: "Exacto" y billetes cercanos al total (se calculan en ventas.js) -->
                        <div class="d-flex flex-wrap gap-1 mb-2" id="pagoRapido" aria-label="Pago rápido"></div>
                        <label>Cambio</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                            <input class="form-control fs-4 fw-bold text-success" type="text" id="cambio" placeholder="0.00" readonly>
                        </div>
                        <label>Vendedor</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input class="form-control" type="text" value="<?php echo $_SESSION['nombre_usuario']; ?>" placeholder="Vendedor" disabled>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label>Descuento</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                            <input class="form-control" type="text" inputmode="decimal" id="descuento" placeholder="Descuento" autocomplete="off">
                        </div>

                        <label>Total a Pagar</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                            <input class="form-control fs-4 fw-bold" type="text" id="totalPagar" placeholder="Total Pagar" disabled>
                            <input class="form-control" type="hidden" id="totalPagarHidden">
                        </div>

                        <div class="form-group mb-2">
                            <label for="metodo">Metodo</label>
                            <select id="metodo" class="form-control">
                                <option value="CONTADO">CONTADO</option>
                                <option value="CREDITO">CREDITO</option>
                            </select>
                        </div>

                        <div class="d-grid">
                            <button class="btn btn-primary" type="button" id="btnAccion" title="Atajo: F2">Completar (F2)</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade p-3" id="nav-historial" role="tabpanel" aria-labelledby="nav-historial-tab" tabindex="0">

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle nowrap" id="tblHistorial" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Total</th>
                                <th>Cliente</th>
                                <th>Serie</th>
                                <th>Metodo</th>
                                <th>Ganancia</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                        </tbody>
                    </table>
                </div>

                <?php if ($_SESSION['rol'] === 1): ?>
                    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-3 mt-3">
                        <!-- Título -->
                        <div>
                            <h4 class="mb-0 fw-bold text-primary">
                                <i class="fas fa-chart-line me-2"></i>Balance Ventas
                            </h4>
                        </div>

                        <!-- Filtros de fecha -->
                        <div class="d-flex gap-2 flex-wrap">
                            <div class="form-group">
                                <label for="desde">Desde</label>
                                <input id="desde" class="form-control" type="date">
                            </div>

                            <div class="form-group">
                                <label for="hasta">Hasta</label>
                                <input id="hasta" class="form-control" type="date">
                            </div>
                        </div>

                        <!-- Botón exportar -->
                        <div>
                            <button class="btn btn-success" id="btnExcel">
                                <i class="fas fa-file-excel"></i> Exportar Excel
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include_once 'views/templates/footer.php'; ?>