<?php
/*
 * INDEX INDIVIDUAL - SISTEMA DE GESTIÓN DE GASTOS PERSONALES
 * ==========================================================
 * 
 * Página de presentación y acceso al sistema de gastos
 * Incluye información detallada y configuración
 */

// Verificar si las bases de datos existen
$servidor = "localhost";
$usuario = "root";
$password = "";

$bd_existe = false;
$mensaje_bd = "";

try {
    $pdo = new PDO("mysql:host=$servidor", $usuario, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Verificar si la base de datos existe
    $stmt = $pdo->query("SHOW DATABASES LIKE 'gastos_personales'");
    if ($stmt->rowCount() > 0) {
        $bd_existe = true;
        $mensaje_bd = "✅ Base de datos configurada correctamente";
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
    <title>💰 Sistema de Gestión de Gastos Personales</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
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
            color: #2c3e50;
        }
        .main-card h2 { 
            color: #2c3e50; 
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
        .btn { 
            display: inline-block; 
            padding: 15px 40px; 
            background: #2c3e50; 
            color: white; 
            text-decoration: none; 
            border-radius: 10px; 
            font-weight: bold;
            font-size: 1.2em;
            transition: all 0.3s ease;
            margin: 10px;
        }
        .btn:hover { 
            background: #34495e;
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
            color: #2c3e50;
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
            border: 2px solid #2c3e50;
            border-radius: 10px;
            background: #f8f9fa;
        }
        .step-number {
            background: #2c3e50;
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
            color: #2c3e50;
        }
        .step p {
            font-size: 0.8em;
            color: #666;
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
            <h1>💰 Gestión de Gastos</h1>
            <p>Control completo de tus finanzas personales</p>
            <p style="font-size: 0.9em; margin-top: 10px;">📅 <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <div class="main-card">
            <span class="icon">💰</span>
            <h2>Sistema de Gastos Personales</h2>
            <p>Controla tus ingresos y gastos de manera eficiente. Organiza por categorías, genera reportes y visualiza tus patrones de gasto con gráficos interactivos.</p>
            
            <!-- Estado de la base de datos -->
            <div class="status-card <?= $bd_existe ? 'status-success' : 'status-warning' ?>">
                <?= $mensaje_bd ?>
            </div>
            
            <?php if ($bd_existe): ?>
                <a href="gastos_personales.php" class="btn">🚀 Iniciar Sistema</a>
            <?php else: ?>
                <a href="crear_bd.php" class="btn btn-success">🗄️ Configurar Base de Datos</a>
                <a href="gastos_personales.php" class="btn btn-disabled">🚀 Iniciar Sistema</a>
            <?php endif; ?>
            
            <a href="index.html" class="btn btn-secondary">🏠 Volver al Menú Principal</a>
        </div>



</body>
</html>