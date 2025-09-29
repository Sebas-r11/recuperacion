<?php
/*
 * SISTEMA DE SALUD PREVENTIVA
 * ===========================
 */

// Configuración de base de datos
$servidor = "localhost";
$usuario = "root";
$password = "";
$bd = "salud_preventiva";

try {
    $pdo = new PDO("mysql:host=$servidor;dbname=$bd", $usuario, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Procesar formularios
if ($_POST) {
    $accion = $_POST['accion'] ?? '';
    
    switch($accion) {
        case 'agregar_paciente':
            $stmt = $pdo->prepare("INSERT INTO pacientes (nombres, apellidos, documento, fecha_nacimiento, genero, telefono, email, direccion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['nombres'], $_POST['apellidos'], $_POST['documento'], $_POST['fecha_nacimiento'], $_POST['genero'], $_POST['telefono'], $_POST['email'], $_POST['direccion']]);
            $mensaje = "Paciente agregado exitosamente";
            break;
            
        case 'agregar_control':
            $stmt = $pdo->prepare("INSERT INTO controles (paciente_id, tipo_control_id, valor, fecha_control, observaciones, medico) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['paciente_id'], $_POST['tipo_control_id'], $_POST['valor'], $_POST['fecha_control'], $_POST['observaciones'], $_POST['medico']]);
            $mensaje = "Control médico registrado exitosamente";
            break;
            
        case 'eliminar_paciente':
            $stmt = $pdo->prepare("DELETE FROM pacientes WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Paciente eliminado";
            break;
            
        case 'eliminar_control':
            $stmt = $pdo->prepare("DELETE FROM controles WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Control eliminado";
            break;
    }
}

// Obtener datos para mostrar
$pacientes = $pdo->query("SELECT * FROM pacientes ORDER BY apellidos, nombres")->fetchAll(PDO::FETCH_ASSOC);
$tipos_control = $pdo->query("SELECT * FROM tipos_control ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Filtros
$paciente_filtro = $_GET['paciente_id'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Construir consulta de controles con filtros
$where_conditions = ["c.fecha_control BETWEEN ? AND ?"];
$params = [$fecha_inicio, $fecha_fin];

if ($paciente_filtro) {
    $where_conditions[] = "c.paciente_id = ?";
    $params[] = $paciente_filtro;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

$stmt = $pdo->prepare("
    SELECT c.*, 
           CONCAT(p.nombres, ' ', p.apellidos) as paciente_nombre,
           p.documento as paciente_documento,
           tc.nombre as tipo_control_nombre,
           tc.unidad_medida,
           tc.valor_minimo,
           tc.valor_maximo
    FROM controles c 
    JOIN pacientes p ON c.paciente_id = p.id 
    JOIN tipos_control tc ON c.tipo_control_id = tc.id 
    $where_clause
    ORDER BY c.fecha_control DESC, p.apellidos
");
$stmt->execute($params);
$controles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Datos para gráficos de tendencia (si hay un paciente seleccionado)
$datos_graficos = [];
if ($paciente_filtro) {
    $stmt = $pdo->prepare("
        SELECT tc.nombre as tipo_control, tc.unidad_medida, 
               c.valor, c.fecha_control,
               tc.valor_minimo, tc.valor_maximo
        FROM controles c 
        JOIN tipos_control tc ON c.tipo_control_id = tc.id 
        WHERE c.paciente_id = ? AND c.fecha_control BETWEEN ? AND ?
        ORDER BY tc.nombre, c.fecha_control
    ");
    $stmt->execute([$paciente_filtro, $fecha_inicio, $fecha_fin]);
    $controles_paciente = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Agrupar por tipo de control para los gráficos
    foreach ($controles_paciente as $control) {
        $tipo = $control['tipo_control'];
        if (!isset($datos_graficos[$tipo])) {
            $datos_graficos[$tipo] = [
                'unidad' => $control['unidad_medida'],
                'minimo' => $control['valor_minimo'],
                'maximo' => $control['valor_maximo'],
                'fechas' => [],
                'valores' => []
            ];
        }
        $datos_graficos[$tipo]['fechas'][] = $control['fecha_control'];
        $datos_graficos[$tipo]['valores'][] = (float)$control['valor'];
    }
}

// Estadísticas generales
$stmt = $pdo->query("SELECT COUNT(*) FROM pacientes");
$total_pacientes = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM controles WHERE fecha_control BETWEEN ? AND ?");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$total_controles = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM tipos_control");
$total_tipos_control = $stmt->fetchColumn();

// Generar PDF si se solicita
if (isset($_GET['generar_historial']) && $_GET['paciente_id']) {
    require_once 'generar_historial_pdf.php';
    generar_historial_pdf($pdo, $_GET['paciente_id'], $fecha_inicio, $fecha_fin);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏥 Sistema de Salud Preventiva</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { background: #e74c3c; color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #e74c3c; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #c0392b; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-info { background: #17a2b8; }
        .btn-info:hover { background: #138496; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { padding: 20px; border-radius: 10px; text-align: center; color: white; }
        .stat-card.pacientes { background: #3498db; }
        .stat-card.controles { background: #f39c12; }
        .stat-card.tipos { background: #9b59b6; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background: #f8f9fa; }
        .mensaje { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .valor-normal { color: #28a745; font-weight: bold; }
        .valor-alto { color: #dc3545; font-weight: bold; }
        .valor-bajo { color: #fd7e14; font-weight: bold; }
        .chart-container { height: 300px; margin: 20px 0; }
        .tabs { display: flex; border-bottom: 2px solid #ddd; margin-bottom: 20px; }
        .tab { padding: 10px 20px; cursor: pointer; background: #f8f9fa; border: none; border-bottom: 2px solid transparent; }
        .tab.active { background: #e74c3c; color: white; border-bottom-color: #e74c3c; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .paciente-card { background: #e8f5e8; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h1>🏥 Sistema de Salud Preventiva</h1>
            <p>Monitoreo y seguimiento de controles médicos preventivos</p>
        </div>

        <?php if (isset($mensaje)): ?>
            <div class="mensaje"><?= $mensaje ?></div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats">
            <div class="stat-card pacientes">
                <h3>👥 Pacientes</h3>
                <h2><?= $total_pacientes ?></h2>
            </div>
            <div class="stat-card controles">
                <h3>📋 Controles</h3>
                <h2><?= $total_controles ?></h2>
            </div>
            <div class="stat-card tipos">
                <h3>🔬 Tipos Control</h3>
                <h2><?= $total_tipos_control ?></h2>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card">
            <h3>🔍 Filtros</h3>
            <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
                <div>
                    <label>Paciente:</label>
                    <select name="paciente_id">
                        <option value="">Todos los pacientes</option>
                        <?php foreach ($pacientes as $paciente): ?>
                            <option value="<?= $paciente['id'] ?>" <?= $paciente_filtro == $paciente['id'] ? 'selected' : '' ?>>
                                <?= $paciente['apellidos'] ?>, <?= $paciente['nombres'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Fecha Inicio:</label>
                    <input type="date" name="fecha_inicio" value="<?= $fecha_inicio ?>">
                </div>
                <div>
                    <label>Fecha Fin:</label>
                    <input type="date" name="fecha_fin" value="<?= $fecha_fin ?>">
                </div>
                <button type="submit" class="btn-info">Filtrar</button>
                <?php if ($paciente_filtro): ?>
                    <a href="?generar_historial=1&paciente_id=<?= $paciente_filtro ?>&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>" 
                       class="btn-success" style="text-decoration: none; padding: 10px 20px; border-radius: 5px;">
                        📄 Generar Historial PDF
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Información del paciente seleccionado -->
        <?php if ($paciente_filtro): ?>
            <?php 
            $stmt = $pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
            $stmt->execute([$paciente_filtro]);
            $paciente_info = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            <div class="paciente-card">
                <h3>👤 Paciente Seleccionado</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div><strong>Nombre:</strong> <?= $paciente_info['nombres'] ?> <?= $paciente_info['apellidos'] ?></div>
                    <div><strong>Documento:</strong> <?= $paciente_info['documento'] ?></div>
                    <div><strong>Género:</strong> <?= $paciente_info['genero'] ?></div>
                    <div><strong>Teléfono:</strong> <?= $paciente_info['telefono'] ?></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Pestañas -->
        <div class="card">
            <div class="tabs">
                <button class="tab active" onclick="mostrarTab('controles')">📊 Controles</button>
                <button class="tab" onclick="mostrarTab('pacientes')">👥 Pacientes</button>
                <button class="tab" onclick="mostrarTab('registrar')">➕ Registrar</button>
                <?php if ($paciente_filtro && !empty($datos_graficos)): ?>
                <button class="tab" onclick="mostrarTab('graficos')">📈 Tendencias</button>
                <?php endif; ?>
            </div>

            <!-- Tab Controles -->
            <div id="tab-controles" class="tab-content active">
                <h3>📊 Controles Médicos</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Paciente</th>
                            <th>Tipo Control</th>
                            <th>Valor</th>
                            <th>Unidad</th>
                            <th>Estado</th>
                            <th>Médico</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($controles as $control): ?>
                        <?php 
                            $valor = (float)$control['valor'];
                            $minimo = (float)$control['valor_minimo'];
                            $maximo = (float)$control['valor_maximo'];
                            
                            if ($valor < $minimo) {
                                $clase_valor = 'valor-bajo';
                                $estado = '⬇️ Bajo';
                            } elseif ($valor > $maximo) {
                                $clase_valor = 'valor-alto';
                                $estado = '⬆️ Alto';
                            } else {
                                $clase_valor = 'valor-normal';
                                $estado = '✅ Normal';
                            }
                        ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($control['fecha_control'])) ?></td>
                            <td><?= $control['paciente_nombre'] ?></td>
                            <td><?= $control['tipo_control_nombre'] ?></td>
                            <td class="<?= $clase_valor ?>"><?= $control['valor'] ?></td>
                            <td><?= $control['unidad_medida'] ?></td>
                            <td><?= $estado ?></td>
                            <td><?= $control['medico'] ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="accion" value="eliminar_control">
                                    <input type="hidden" name="id" value="<?= $control['id'] ?>">
                                    <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                            onclick="return confirm('¿Eliminar control?')">❌</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tab Pacientes -->
            <div id="tab-pacientes" class="tab-content">
                <h3>👥 Pacientes Registrados</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Nombres</th>
                            <th>Apellidos</th>
                            <th>Género</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $paciente): ?>
                        <tr>
                            <td><?= $paciente['documento'] ?></td>
                            <td><?= $paciente['nombres'] ?></td>
                            <td><?= $paciente['apellidos'] ?></td>
                            <td><?= $paciente['genero'] ?></td>
                            <td><?= $paciente['telefono'] ?></td>
                            <td><?= $paciente['email'] ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="accion" value="eliminar_paciente">
                                    <input type="hidden" name="id" value="<?= $paciente['id'] ?>">
                                    <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                            onclick="return confirm('¿Eliminar paciente?')">❌</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tab Registrar -->
            <div id="tab-registrar" class="tab-content">
                <div class="form-grid">
                    <!-- Formulario Paciente -->
                    <div>
                        <h4>👥 Agregar Paciente</h4>
                        <form method="POST">
                            <input type="hidden" name="accion" value="agregar_paciente">
                            <div class="form-group">
                                <label>Nombres:</label>
                                <input type="text" name="nombres" required>
                            </div>
                            <div class="form-group">
                                <label>Apellidos:</label>
                                <input type="text" name="apellidos" required>
                            </div>
                            <div class="form-group">
                                <label>Documento:</label>
                                <input type="text" name="documento" required>
                            </div>
                            <div class="form-group">
                                <label>Fecha Nacimiento:</label>
                                <input type="date" name="fecha_nacimiento">
                            </div>
                            <div class="form-group">
                                <label>Género:</label>
                                <select name="genero">
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Teléfono:</label>
                                <input type="tel" name="telefono">
                            </div>
                            <div class="form-group">
                                <label>Email:</label>
                                <input type="email" name="email">
                            </div>
                            <div class="form-group">
                                <label>Dirección:</label>
                                <textarea name="direccion" rows="2"></textarea>
                            </div>
                            <button type="submit">Agregar Paciente</button>
                        </form>
                    </div>

                    <!-- Formulario Control -->
                    <div>
                        <h4>📊 Registrar Control</h4>
                        <form method="POST">
                            <input type="hidden" name="accion" value="agregar_control">
                            <div class="form-group">
                                <label>Paciente:</label>
                                <select name="paciente_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($pacientes as $pac): ?>
                                        <option value="<?= $pac['id'] ?>">
                                            <?= $pac['apellidos'] ?>, <?= $pac['nombres'] ?> (<?= $pac['documento'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tipo de Control:</label>
                                <select name="tipo_control_id" required id="tipo_control_select">
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($tipos_control as $tipo): ?>
                                        <option value="<?= $tipo['id'] ?>" 
                                                data-unidad="<?= $tipo['unidad_medida'] ?>"
                                                data-min="<?= $tipo['valor_minimo'] ?>"
                                                data-max="<?= $tipo['valor_maximo'] ?>">
                                            <?= $tipo['nombre'] ?> (<?= $tipo['unidad_medida'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Valor:</label>
                                <input type="number" name="valor" step="0.01" required id="valor_input">
                                <small id="rango_info" style="color: #666;"></small>
                            </div>
                            <div class="form-group">
                                <label>Fecha Control:</label>
                                <input type="date" name="fecha_control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Médico:</label>
                                <input type="text" name="medico">
                            </div>
                            <div class="form-group">
                                <label>Observaciones:</label>
                                <textarea name="observaciones" rows="3"></textarea>
                            </div>
                            <button type="submit">Registrar Control</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab Gráficos -->
            <?php if ($paciente_filtro && !empty($datos_graficos)): ?>
            <div id="tab-graficos" class="tab-content">
                <h3>📈 Tendencias del Paciente</h3>
                <?php foreach ($datos_graficos as $tipo => $datos): ?>
                <div style="margin-bottom: 30px;">
                    <h4><?= $tipo ?> (<?= $datos['unidad'] ?>)</h4>
                    <div class="chart-container">
                        <canvas id="chart-<?= preg_replace('/[^a-zA-Z0-9]/', '', $tipo) ?>"></canvas>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Función para cambiar pestañas
        function mostrarTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            document.getElementById('tab-' + tabName).classList.add('active');
            event.target.classList.add('active');
        }

        // Mostrar información del rango cuando se selecciona un tipo de control
        document.getElementById('tipo_control_select').addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const rangoInfo = document.getElementById('rango_info');
            
            if (option.value) {
                const unidad = option.dataset.unidad;
                const min = option.dataset.min;
                const max = option.dataset.max;
                rangoInfo.textContent = `Rango normal: ${min} - ${max} ${unidad}`;
            } else {
                rangoInfo.textContent = '';
            }
        });

        // Gráficos de tendencia
        <?php if ($paciente_filtro && !empty($datos_graficos)): ?>
        <?php foreach ($datos_graficos as $tipo => $datos): ?>
        {
            const chartId = 'chart-<?= preg_replace('/[^a-zA-Z0-9]/', '', $tipo) ?>';
            const ctx = document.getElementById(chartId);
            
            if (ctx) {
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode(array_map(function($fecha) { return date('d/m', strtotime($fecha)); }, $datos['fechas'])) ?>,
                        datasets: [{
                            label: '<?= $tipo ?>',
                            data: <?= json_encode($datos['valores']) ?>,
                            borderColor: '#e74c3c',
                            backgroundColor: 'rgba(231, 76, 60, 0.1)',
                            tension: 0.4,
                            fill: true
                        }, {
                            label: 'Límite Superior',
                            data: Array(<?= count($datos['valores']) ?>).fill(<?= $datos['maximo'] ?>),
                            borderColor: '#f39c12',
                            borderDash: [5, 5],
                            pointRadius: 0
                        }, {
                            label: 'Límite Inferior',
                            data: Array(<?= count($datos['valores']) ?>).fill(<?= $datos['minimo'] ?>),
                            borderColor: '#f39c12',
                            borderDash: [5, 5],
                            pointRadius: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: false
                            }
                        },
                        plugins: {
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        }
                    }
                });
            }
        }
        <?php endforeach; ?>
        <?php endif; ?>
    </script>
</body>
</html>