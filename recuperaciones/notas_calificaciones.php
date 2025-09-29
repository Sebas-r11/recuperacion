<?php
/*
 * SISTEMA DE NOTAS Y CALIFICACIONES
 * =================================
 */

// Configuración de base de datos
$servidor = "localhost";
$usuario = "root";
$password = "";
$bd = "notas_calificaciones";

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
        case 'agregar_curso':
            $stmt = $pdo->prepare("INSERT INTO cursos (nombre, codigo, creditos, profesor) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['nombre'], $_POST['codigo'], $_POST['creditos'], $_POST['profesor']]);
            $mensaje = "Curso agregado exitosamente";
            break;
            
        case 'agregar_estudiante':
            $stmt = $pdo->prepare("INSERT INTO estudiantes (nombres, apellidos, documento, email, telefono, fecha_nacimiento) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['nombres'], $_POST['apellidos'], $_POST['documento'], $_POST['email'], $_POST['telefono'], $_POST['fecha_nacimiento']]);
            $mensaje = "Estudiante agregado exitosamente";
            break;
            
        case 'agregar_nota':
            $stmt = $pdo->prepare("INSERT INTO notas (estudiante_id, curso_id, nota, tipo_evaluacion, fecha_evaluacion, observaciones) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['estudiante_id'], $_POST['curso_id'], $_POST['nota'], $_POST['tipo_evaluacion'], $_POST['fecha_evaluacion'], $_POST['observaciones']]);
            $mensaje = "Nota registrada exitosamente";
            break;
            
        case 'eliminar_curso':
            $stmt = $pdo->prepare("DELETE FROM cursos WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Curso eliminado";
            break;
            
        case 'eliminar_estudiante':
            $stmt = $pdo->prepare("DELETE FROM estudiantes WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Estudiante eliminado";
            break;
            
        case 'eliminar_nota':
            $stmt = $pdo->prepare("DELETE FROM notas WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $mensaje = "Nota eliminada";
            break;
    }
}

// Obtener datos para mostrar
$cursos = $pdo->query("SELECT * FROM cursos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$estudiantes = $pdo->query("SELECT * FROM estudiantes ORDER BY apellidos, nombres")->fetchAll(PDO::FETCH_ASSOC);

// Filtros
$curso_filtro = $_GET['curso_id'] ?? '';
$estudiante_filtro = $_GET['estudiante_id'] ?? '';

// Construir consulta de notas con filtros
$where_conditions = [];
$params = [];

if ($curso_filtro) {
    $where_conditions[] = "n.curso_id = ?";
    $params[] = $curso_filtro;
}

if ($estudiante_filtro) {
    $where_conditions[] = "n.estudiante_id = ?";
    $params[] = $estudiante_filtro;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$stmt = $pdo->prepare("
    SELECT n.*, 
           CONCAT(e.nombres, ' ', e.apellidos) as estudiante_nombre,
           c.nombre as curso_nombre,
           c.codigo as curso_codigo
    FROM notas n 
    JOIN estudiantes e ON n.estudiante_id = e.id 
    JOIN cursos c ON n.curso_id = c.id 
    $where_clause
    ORDER BY n.fecha_evaluacion DESC
");
$stmt->execute($params);
$notas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas para gráficos - Promedios por materia
$stmt = $pdo->prepare("
    SELECT c.nombre, AVG(n.nota) as promedio, COUNT(n.id) as total_notas
    FROM notas n 
    JOIN cursos c ON n.curso_id = c.id 
    $where_clause
    GROUP BY c.id, c.nombre
    ORDER BY promedio DESC
");
$stmt->execute($params);
$promedios_por_materia = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas generales
$stmt = $pdo->query("SELECT COUNT(*) FROM estudiantes");
$total_estudiantes = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM cursos");
$total_cursos = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT AVG(nota) FROM notas");
$promedio_general = $stmt->fetchColumn() ?: 0;

// Generar PDF si se solicita
if (isset($_GET['generar_boletin']) && $_GET['estudiante_id']) {
    require_once 'generar_boletin_pdf.php';
    generar_boletin_pdf($pdo, $_GET['estudiante_id']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📚 Sistema de Notas y Calificaciones</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { background: #8e44ad; color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #8e44ad; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #7d3c98; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .btn-info { background: #3498db; }
        .btn-info:hover { background: #2980b9; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { padding: 20px; border-radius: 10px; text-align: center; color: white; }
        .stat-card.estudiantes { background: #3498db; }
        .stat-card.cursos { background: #e67e22; }
        .stat-card.promedio { background: #27ae60; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background: #f8f9fa; }
        .mensaje { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .nota-alta { color: #27ae60; font-weight: bold; }
        .nota-media { color: #f39c12; font-weight: bold; }
        .nota-baja { color: #e74c3c; font-weight: bold; }
        .chart-container { height: 400px; margin: 20px 0; }
        .tabs { display: flex; border-bottom: 2px solid #ddd; margin-bottom: 20px; }
        .tab { padding: 10px 20px; cursor: pointer; background: #f8f9fa; border: none; border-bottom: 2px solid transparent; }
        .tab.active { background: #8e44ad; color: white; border-bottom-color: #8e44ad; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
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
            <h1>📚 Sistema de Notas y Calificaciones</h1>
            <p>Gestiona cursos, estudiantes y calificaciones de manera eficiente</p>
        </div>

        <?php if (isset($mensaje)): ?>
            <div class="mensaje"><?= $mensaje ?></div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats">
            <div class="stat-card estudiantes">
                <h3>👥 Estudiantes</h3>
                <h2><?= $total_estudiantes ?></h2>
            </div>
            <div class="stat-card cursos">
                <h3>📖 Cursos</h3>
                <h2><?= $total_cursos ?></h2>
            </div>
            <div class="stat-card promedio">
                <h3>📊 Promedio General</h3>
                <h2><?= number_format($promedio_general, 1) ?></h2>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card">
            <h3>🔍 Filtros</h3>
            <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
                <div>
                    <label>Curso:</label>
                    <select name="curso_id">
                        <option value="">Todos los cursos</option>
                        <?php foreach ($cursos as $curso): ?>
                            <option value="<?= $curso['id'] ?>" <?= $curso_filtro == $curso['id'] ? 'selected' : '' ?>>
                                <?= $curso['nombre'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Estudiante:</label>
                    <select name="estudiante_id">
                        <option value="">Todos los estudiantes</option>
                        <?php foreach ($estudiantes as $estudiante): ?>
                            <option value="<?= $estudiante['id'] ?>" <?= $estudiante_filtro == $estudiante['id'] ? 'selected' : '' ?>>
                                <?= $estudiante['apellidos'] ?>, <?= $estudiante['nombres'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-info">Filtrar</button>
                <?php if ($estudiante_filtro): ?>
                    <a href="?generar_boletin=1&estudiante_id=<?= $estudiante_filtro ?>" 
                       class="btn-success" style="text-decoration: none; padding: 10px 20px; border-radius: 5px;">
                        📄 Generar Boletín
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Pestañas -->
        <div class="card">
            <div class="tabs">
                <button class="tab active" onclick="mostrarTab('notas')">📊 Notas</button>
                <button class="tab" onclick="mostrarTab('cursos')">📖 Cursos</button>
                <button class="tab" onclick="mostrarTab('estudiantes')">👥 Estudiantes</button>
                <button class="tab" onclick="mostrarTab('registrar')">➕ Registrar</button>
            </div>

            <!-- Tab Notas -->
            <div id="tab-notas" class="tab-content active">
                <h3>📊 Notas Registradas</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Curso</th>
                            <th>Nota</th>
                            <th>Tipo</th>
                            <th>Fecha</th>
                            <th>Observaciones</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notas as $nota): ?>
                        <?php 
                            $clase_nota = $nota['nota'] >= 4.0 ? 'nota-alta' : ($nota['nota'] >= 3.0 ? 'nota-media' : 'nota-baja');
                        ?>
                        <tr>
                            <td><?= $nota['estudiante_nombre'] ?></td>
                            <td><?= $nota['curso_nombre'] ?> (<?= $nota['curso_codigo'] ?>)</td>
                            <td class="<?= $clase_nota ?>"><?= $nota['nota'] ?></td>
                            <td><?= $nota['tipo_evaluacion'] ?></td>
                            <td><?= date('d/m/Y', strtotime($nota['fecha_evaluacion'])) ?></td>
                            <td><?= $nota['observaciones'] ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="accion" value="eliminar_nota">
                                    <input type="hidden" name="id" value="<?= $nota['id'] ?>">
                                    <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                            onclick="return confirm('¿Eliminar nota?')">❌</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tab Cursos -->
            <div id="tab-cursos" class="tab-content">
                <h3>📖 Cursos Registrados</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Créditos</th>
                            <th>Profesor</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cursos as $curso): ?>
                        <tr>
                            <td><?= $curso['codigo'] ?></td>
                            <td><?= $curso['nombre'] ?></td>
                            <td><?= $curso['creditos'] ?></td>
                            <td><?= $curso['profesor'] ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="accion" value="eliminar_curso">
                                    <input type="hidden" name="id" value="<?= $curso['id'] ?>">
                                    <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                            onclick="return confirm('¿Eliminar curso?')">❌</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tab Estudiantes -->
            <div id="tab-estudiantes" class="tab-content">
                <h3>👥 Estudiantes Registrados</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Nombres</th>
                            <th>Apellidos</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($estudiantes as $estudiante): ?>
                        <tr>
                            <td><?= $estudiante['documento'] ?></td>
                            <td><?= $estudiante['nombres'] ?></td>
                            <td><?= $estudiante['apellidos'] ?></td>
                            <td><?= $estudiante['email'] ?></td>
                            <td><?= $estudiante['telefono'] ?></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="accion" value="eliminar_estudiante">
                                    <input type="hidden" name="id" value="<?= $estudiante['id'] ?>">
                                    <button type="submit" class="btn-danger" style="padding: 2px 8px; font-size: 12px;" 
                                            onclick="return confirm('¿Eliminar estudiante?')">❌</button>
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
                    <!-- Formulario Curso -->
                    <div>
                        <h4>📖 Agregar Curso</h4>
                        <form method="POST">
                            <input type="hidden" name="accion" value="agregar_curso">
                            <div class="form-group">
                                <label>Nombre:</label>
                                <input type="text" name="nombre" required>
                            </div>
                            <div class="form-group">
                                <label>Código:</label>
                                <input type="text" name="codigo" required>
                            </div>
                            <div class="form-group">
                                <label>Créditos:</label>
                                <input type="number" name="creditos" min="1" max="10" value="3">
                            </div>
                            <div class="form-group">
                                <label>Profesor:</label>
                                <input type="text" name="profesor">
                            </div>
                            <button type="submit">Agregar Curso</button>
                        </form>
                    </div>

                    <!-- Formulario Estudiante -->
                    <div>
                        <h4>👥 Agregar Estudiante</h4>
                        <form method="POST">
                            <input type="hidden" name="accion" value="agregar_estudiante">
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
                                <label>Email:</label>
                                <input type="email" name="email">
                            </div>
                            <div class="form-group">
                                <label>Teléfono:</label>
                                <input type="tel" name="telefono">
                            </div>
                            <div class="form-group">
                                <label>Fecha Nacimiento:</label>
                                <input type="date" name="fecha_nacimiento">
                            </div>
                            <button type="submit">Agregar Estudiante</button>
                        </form>
                    </div>

                    <!-- Formulario Nota -->
                    <div>
                        <h4>📊 Registrar Nota</h4>
                        <form method="POST">
                            <input type="hidden" name="accion" value="agregar_nota">
                            <div class="form-group">
                                <label>Estudiante:</label>
                                <select name="estudiante_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($estudiantes as $est): ?>
                                        <option value="<?= $est['id'] ?>">
                                            <?= $est['apellidos'] ?>, <?= $est['nombres'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Curso:</label>
                                <select name="curso_id" required>
                                    <option value="">Seleccionar...</option>
                                    <?php foreach ($cursos as $curso): ?>
                                        <option value="<?= $curso['id'] ?>">
                                            <?= $curso['nombre'] ?> (<?= $curso['codigo'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Nota (0.0 - 5.0):</label>
                                <input type="number" name="nota" step="0.1" min="0" max="5" required>
                            </div>
                            <div class="form-group">
                                <label>Tipo de Evaluación:</label>
                                <select name="tipo_evaluacion">
                                    <option>Parcial</option>
                                    <option>Quiz</option>
                                    <option>Taller</option>
                                    <option>Proyecto</option>
                                    <option>Final</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Fecha Evaluación:</label>
                                <input type="date" name="fecha_evaluacion" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Observaciones:</label>
                                <textarea name="observaciones" rows="2"></textarea>
                            </div>
                            <button type="submit">Registrar Nota</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico de Promedios por Materia -->
        <?php if (!empty($promedios_por_materia)): ?>
        <div class="card">
            <h3>📈 Promedios por Materia</h3>
            <div class="chart-container">
                <canvas id="chartPromedios"></canvas>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script>
        // Función para cambiar pestañas
        function mostrarTab(tabName) {
            // Ocultar todos los contenidos
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remover clase active de todas las pestañas
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Mostrar el contenido seleccionado
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // Activar la pestaña seleccionada
            event.target.classList.add('active');
        }

        // Gráfico de promedios por materia
        <?php if (!empty($promedios_por_materia)): ?>
        const datosPromedios = {
            labels: <?= json_encode(array_column($promedios_por_materia, 'nombre')) ?>,
            datasets: [{
                label: 'Promedio',
                data: <?= json_encode(array_column($promedios_por_materia, 'promedio')) ?>,
                backgroundColor: [
                    '#3498db', '#e74c3c', '#f39c12', '#27ae60', '#9b59b6', '#e67e22',
                    '#1abc9c', '#34495e', '#f1c40f', '#95a5a6'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        };

        const configPromedios = {
            type: 'bar',
            data: datosPromedios,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5,
                        ticks: {
                            stepSize: 0.5
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Promedio: ' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                }
            }
        };

        const ctx = document.getElementById('chartPromedios').getContext('2d');
        new Chart(ctx, configPromedios);
        <?php endif; ?>
    </script>
</body>
</html>