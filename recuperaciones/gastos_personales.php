<?php
/*
 * SISTEMA DE GESTIÓN DE GASTOS PERSONALES
 * =======================================
 */

// Configuración de base de datos
$servidor = "localhost";
$usuario = "root";
$password = "";
$bd = "gastos_personales";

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
        case 'agregar_categoria':
            $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, color) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['nombre'], $_POST['descripcion'], $_POST['color']]);
            $mensaje = "Categoría agregada exitosamente";
            break;
            
        case 'agregar_movimiento':
            $stmt = $pdo->prepare("INSERT INTO movimientos (categoria_id, descripcion, monto, tipo, fecha) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['categoria_id'], $_POST['descripcion'], $_POST['monto'], $_POST['tipo'], $_POST['fecha']]);
            $mensaje = "Movimiento registrado exitosamente";
            break;
            
        case 'eliminar_categoria':
            $stmt = $pdo->prepare("DELETE FROM categorias WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Categoría eliminada";
            break;
            
        case 'eliminar_movimiento':
            $stmt = $pdo->prepare("DELETE FROM movimientos WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Movimiento eliminado";
            break;
    }
}

// Obtener datos para mostrar
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Filtros de fecha
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Movimientos con filtro de fecha
$stmt = $pdo->prepare("
    SELECT m.*, c.nombre as categoria_nombre, c.color 
    FROM movimientos m 
    LEFT JOIN categorias c ON m.categoria_id = c.id 
    WHERE m.fecha BETWEEN ? AND ?
    ORDER BY m.fecha DESC
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas para gráficos
$stmt = $pdo->prepare("
    SELECT c.nombre, c.color, SUM(m.monto) as total
    FROM movimientos m 
    JOIN categorias c ON m.categoria_id = c.id 
    WHERE m.tipo = 'gasto' AND m.fecha BETWEEN ? AND ?
    GROUP BY c.id, c.nombre, c.color
    ORDER BY total DESC
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$gastos_por_categoria = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Totales
$stmt = $pdo->prepare("SELECT SUM(monto) FROM movimientos WHERE tipo = 'ingreso' AND fecha BETWEEN ? AND ?");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$total_ingresos = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT SUM(monto) FROM movimientos WHERE tipo = 'gasto' AND fecha BETWEEN ? AND ?");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$total_gastos = $stmt->fetchColumn() ?: 0;

$balance = $total_ingresos - $total_gastos;

// Generar PDF si se solicita
if (isset($_GET['generar_pdf'])) {
    require_once 'generar_pdf_gastos.php';
    generar_pdf_gastos($pdo, $fecha_inicio, $fecha_fin);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💰 Gestión de Gastos Personales</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { padding: 20px; border-radius: 10px; text-align: center; color: white; }
        .stat-card.ingresos { background: #27ae60; }
        .stat-card.gastos { background: #e74c3c; }
        .stat-card.balance { background: #3498db; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background: #f8f9fa; }
        .ingreso { color: #27ae60; font-weight: bold; }
        .gasto { color: #e74c3c; font-weight: bold; }
        .mensaje { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .chart-container { height: 400px; margin: 20px 0; }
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
            <h1>💰 Gestión de Gastos Personales</h1>
            <p>Controla tus finanzas de manera simple y efectiva</p>
        </div>

        <?php if (isset($mensaje)): ?>
            <div class="mensaje"><?= $mensaje ?></div>
        <?php endif; ?>

        <!-- Filtros de Fecha -->
        <div class="card">
            <h3>📅 Filtrar por Fecha</h3>
            <form method="GET" style="display: flex; gap: 10px; align-items: end;">
                <div>
                    <label>Fecha Inicio:</label>
                    <input type="date" name="fecha_inicio" value="<?= $fecha_inicio ?>">
                </div>
                <div>
                    <label>Fecha Fin:</label>
                    <input type="date" name="fecha_fin" value="<?= $fecha_fin ?>">
                </div>
                <button type="submit">Filtrar</button>
                <a href="?generar_pdf=1&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>" 
                   class="btn-success" style="text-decoration: none; padding: 10px 20px; border-radius: 5px;">
                    📄 Generar PDF
                </a>
            </form>
        </div>

        <!-- Estadísticas -->
        <div class="stats">
            <div class="stat-card ingresos">
                <h3>💚 Ingresos</h3>
                <h2>$<?= number_format($total_ingresos, 2) ?></h2>
            </div>
            <div class="stat-card gastos">
                <h3>💸 Gastos</h3>
                <h2>$<?= number_format($total_gastos, 2) ?></h2>
            </div>
            <div class="stat-card balance">
                <h3>⚖️ Balance</h3>
                <h2>$<?= number_format($balance, 2) ?></h2>
            </div>
        </div>

        <div class="form-grid">
            <!-- Formulario Categorías -->
            <div class="card">
                <h3>📁 Gestionar Categorías</h3>
                <form method="POST">
                    <input type="hidden" name="accion" value="agregar_categoria">
                    <div class="form-group">
                        <label>Nombre:</label>
                        <input type="text" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label>Descripción:</label>
                        <textarea name="descripcion" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Color:</label>
                        <input type="color" name="color" value="#007bff">
                    </div>
                    <button type="submit">Agregar Categoría</button>
                </form>

                <h4 style="margin-top: 20px;">Categorías Existentes:</h4>
                <?php foreach ($categorias as $cat): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 5px 0; border-bottom: 1px solid #eee;">
                        <span style="color: <?= $cat['color'] ?>;">⬤ <?= $cat['nombre'] ?></span>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="accion" value="eliminar_categoria">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                    onclick="return confirm('¿Eliminar categoría?')">❌</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Formulario Movimientos -->
            <div class="card">
                <h3>💳 Registrar Movimiento</h3>
                <form method="POST">
                    <input type="hidden" name="accion" value="agregar_movimiento">
                    <div class="form-group">
                        <label>Categoría:</label>
                        <select name="categoria_id" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= $cat['nombre'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Descripción:</label>
                        <input type="text" name="descripcion" required>
                    </div>
                    <div class="form-group">
                        <label>Monto:</label>
                        <input type="number" name="monto" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Tipo:</label>
                        <select name="tipo" required>
                            <option value="gasto">💸 Gasto</option>
                            <option value="ingreso">💚 Ingreso</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha:</label>
                        <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <button type="submit">Registrar Movimiento</button>
                </form>
            </div>
        </div>

        <!-- Gráfico de Gastos por Categoría -->
        <?php if (!empty($gastos_por_categoria)): ?>
        <div class="card">
            <h3>📊 Gastos por Categoría</h3>
            <div class="chart-container">
                <canvas id="chartGastos"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Lista de Movimientos -->
        <div class="card">
            <h3>📋 Movimientos (<?= $fecha_inicio ?> al <?= $fecha_fin ?>)</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Categoría</th>
                        <th>Descripción</th>
                        <th>Monto</th>
                        <th>Tipo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $mov): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($mov['fecha'])) ?></td>
                        <td>
                            <span style="color: <?= $mov['color'] ?>;">⬤</span>
                            <?= $mov['categoria_nombre'] ?>
                        </td>
                        <td><?= $mov['descripcion'] ?></td>
                        <td class="<?= $mov['tipo'] ?>">
                            $<?= number_format($mov['monto'], 2) ?>
                        </td>
                        <td>
                            <?= $mov['tipo'] == 'ingreso' ? '💚 Ingreso' : '💸 Gasto' ?>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="accion" value="eliminar_movimiento">
                                <input type="hidden" name="id" value="<?= $mov['id'] ?>">
                                <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                        onclick="return confirm('¿Eliminar movimiento?')">❌</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Script para el gráfico -->
    <?php if (!empty($gastos_por_categoria)): ?>
    <script>
        // Datos para el gráfico de gastos por categoría
        const datos = {
            labels: <?= json_encode(array_column($gastos_por_categoria, 'nombre')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($gastos_por_categoria, 'total')) ?>,
                backgroundColor: <?= json_encode(array_column($gastos_por_categoria, 'color')) ?>,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        };

        // Configuración del gráfico
        const config = {
            type: 'doughnut',
            data: datos,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': $' + context.parsed.toFixed(2);
                            }
                        }
                    }
                }
            }
        };

        // Crear el gráfico
        const ctx = document.getElementById('chartGastos').getContext('2d');
        new Chart(ctx, config);
    </script>
    <?php endif; ?>
</body>
</html>