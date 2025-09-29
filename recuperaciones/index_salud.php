<?php
/*
 * INDEX INDIVIDUAL - SISTEMA DE SALUD PREVENTIVA
 * =============================================
 * 
 * Página de presentación y acceso al sistema médico
 * Incluye verificación de base de datos y estadísticas de salud
 */

// Verificar si las bases de datos existen
$servidor = "localhost";
$usuario = "root";
$password = "";

$bd_existe = false;
$mensaje_bd = "";
$estadisticas = [];
$tipos_control = [];

try {
    $pdo = new PDO("mysql:host=$servidor", $usuario, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verificar si la base de datos existe
    $stmt = $pdo->query("SHOW DATABASES LIKE 'salud_preventiva'");
    if ($stmt->rowCount() > 0) {
        $bd_existe = true;
        $mensaje_bd = "✅ Base de datos configurada correctamente";
        
        // Obtener estadísticas rápidas
        try {
            $pdo_bd = new PDO("mysql:host=$servidor;dbname=salud_preventiva", $usuario, $password);
            $pdo_bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $stmt = $pdo_bd->query("SELECT COUNT(*) FROM pacientes");
            $estadisticas['pacientes'] = $stmt->fetchColumn();
            
            $stmt = $pdo_bd->query("SELECT COUNT(*) FROM controles");
            $estadisticas['controles'] = $stmt->fetchColumn();
            
            $stmt = $pdo_bd->query("SELECT COUNT(*) FROM tipos_control");
            $estadisticas['tipos'] = $stmt->fetchColumn();
            
            // Controles del mes actual
            $stmt = $pdo_bd->query("SELECT COUNT(*) FROM controles WHERE MONTH(fecha_control) = MONTH(CURDATE()) AND YEAR(fecha_control) = YEAR(CURDATE())");
            $estadisticas['mes_actual'] = $stmt->fetchColumn();
            
            // Obtener tipos de control disponibles
            $stmt = $pdo_bd->query("SELECT nombre, unidad_medida FROM tipos_control ORDER BY nombre LIMIT 6");
            $tipos_control = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch(PDOException $e) {
            // Si hay error al obtener estadísticas, mantener bd_existe como true
            $estadisticas = ['pacientes' => 0, 'controles' => 0, 'tipos' => 0, 'mes_actual' => 0];
        }
    } else {
        $mensaje_bd = "⚠️ Base de datos no encontrada. Ejecuta crear_bd.php primero";
    }
} catch(PDOException $e) {
    $mensaje_bd = "❌ Error de conexión: Verifica que XAMPP esté ejecutándose";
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
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container { 
            max-width: 800px; 
            margin: 0 auto; 
            padding: 20px; 
        }
        .header { 
            text-align: center; 
            color: white; 
            margin-bottom: 40px; 
        }
        .header h1 { 
            font-size: 3em; 
            margin-bottom: 10px; 
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .header p { 
            font-size: 1.2em; 
            opacity: 0.9; 
        }
        .main-card { 
            background: white; 
            border-radius: 15px; 
            padding: 40px; 
            text-align: center; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        .icon { 
            font-size: 5em; 
            margin-bottom: 20px; 
            display: block;
            color: #e74c3c;
        }
        .main-card h2 { 
            color: #e74c3c; 
            margin-bottom: 20px; 
            font-size: 2em;
        }
        .main-card p { 
            color: #666; 
            margin-bottom: 30px; 
            line-height: 1.6;
            font-size: 1.1em;
        }
        .status-card {
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: bold;
        }
        .status-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .status-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .stats-mini {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 10px;
            margin: 15px 0;
        }
        .stat-mini {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-mini h4 {
            color: #e74c3c;
            font-size: 1.5em;
            margin-bottom: 5px;
        }
        .stat-mini p {
            color: #666;
            font-size: 0.8em;
            margin: 0;
        }
        .btn { 
            display: inline-block; 
            padding: 15px 40px; 
            background: #e74c3c; 
            color: white; 
            text-decoration: none; 
            border-radius: 10px; 
            font-weight: bold;
            font-size: 1.2em;
            transition: all 0.3s ease;
            margin: 10px;
        }
        .btn:hover { 
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-secondary {
            background: #95a5a6;
        }
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        .btn-success {
            background: #27ae60;
        }
        .btn-success:hover {
            background: #229954;
        }
        .btn-disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            pointer-events: none;
        }
        .features { 
            background: rgba(255,255,255,0.1); 
            border-radius: 15px; 
            padding: 30px; 
            margin-bottom: 20px;
        }
        .features h3 { 
            color: white; 
            margin-bottom: 20px; 
            text-align: center;
            font-size: 1.5em;
        }
        .features-list { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 20px;
        }
        .feature-item { 
            background: rgba(255,255,255,0.1); 
            padding: 20px; 
            border-radius: 10px; 
            text-align: center;
        }
        .feature-item span { 
            color: white; 
            font-size: 2.5em; 
            display: block; 
            margin-bottom: 15px;
        }
        .feature-item h4 { 
            color: white; 
            margin-bottom: 10px;
            font-size: 1.1em;
        }
        .feature-item p { 
            color: rgba(255,255,255,0.9); 
            font-size: 0.9em;
            line-height: 1.4;
        }
        .setup-info {
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            color: #333;
        }
        .setup-info h3 {
            color: #e74c3c;
            margin-bottom: 15px;
            text-align: center;
        }
        .setup-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .step {
            text-align: center;
            padding: 15px;
            border: 2px solid #e74c3c;
            border-radius: 10px;
            background: #f8f9fa;
        }
        .step-number {
            background: #e74c3c;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            font-size: 0.9em;
        }
        .step h4 {
            font-size: 0.9em;
            margin-bottom: 5px;
            color: #e74c3c;
        }
        .step p {
            font-size: 0.8em;
            color: #666;
        }
        .controls-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }
        .control-item {
            background: rgba(255,255,255,0.1);
            padding: 10px;
            border-radius: 8px;
            text-align: center;
        }
        .control-item span {
            font-size: 1.5em;
            display: block;
            margin-bottom: 5px;
        }
        .control-item p {
            color: rgba(255,255,255,0.9);
            font-size: 0.8em;
            margin: 0;
        }
        @media (max-width: 768px) {
            .header h1 { font-size: 2em; }
            .main-card { padding: 20px; }
            .btn { padding: 12px 25px; font-size: 1em; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏥 Salud Preventiva</h1>
            <p>Monitoreo y seguimiento médico integral</p>
            <p style="font-size: 0.9em; margin-top: 10px;">📅 <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <div class="main-card">
            <span class="icon">🏥</span>
            <h2>Sistema de Salud Preventiva</h2>
            <p>Plataforma integral para el seguimiento de controles médicos preventivos. Monitorea presión arterial, glucosa, IMC y otros indicadores vitales con alertas automáticas y reportes detallados.</p>
            
            <!-- Estado de la base de datos -->
            <div class="status-card <?= $bd_existe ? 'status-success' : 'status-warning' ?>">
                <?= $mensaje_bd ?>
            </div>
            
            <?php if ($bd_existe && !empty($estadisticas)): ?>
            <div class="stats-mini">
                <div class="stat-mini">
                    <h4><?= $estadisticas['pacientes'] ?></h4>
                    <p>Pacientes</p>
                </div>
                <div class="stat-mini">
                    <h4><?= $estadisticas['controles'] ?></h4>
                    <p>Controles</p>
                </div>
                <div class="stat-mini">
                    <h4><?= $estadisticas['tipos'] ?></h4>
                    <p>Tipos Control</p>
                </div>
                <div class="stat-mini">
                    <h4><?= $estadisticas['mes_actual'] ?></h4>
                    <p>Este Mes</p>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($bd_existe): ?>
                <a href="salud_preventiva.php" class="btn">🩺 Iniciar Sistema</a>
            <?php else: ?>
                <a href="crear_bd.php" class="btn btn-success">🗄️ Configurar Base de Datos</a>
                <a href="salud_preventiva.php" class="btn btn-disabled">🩺 Iniciar Sistema</a>
            <?php endif; ?>
            
            <a href="index.html" class="btn btn-secondary">🏠 Volver al Menú Principal</a>
        </div>

        <div class="setup-info">
            <h3>🛠️ Estado del Sistema</h3>
            <p style="text-align: center; margin-bottom: 15px;">Configuración actual y requisitos médicos:</p>
            <div class="setup-steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h4>XAMPP</h4>
                    <p><?= function_exists('mysqli_connect') ? '✅ PHP MySQL activo' : '❌ Activar MySQL' ?></p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h4>Base de Datos</h4>
                    <p><?= $bd_existe ? '✅ BD configurada' : '⚠️ Ejecutar crear_bd.php' ?></p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h4>Sistema Listo</h4>
                    <p><?= $bd_existe ? '✅ Listo para usar' : '⏳ Pendiente configuración' ?></p>
                </div>
            </div>
        </div>

</body>
</html>