<?php
/*
 * - Gestión de gastos personales
 * - Notas y calificaciones  
 * - Salud preventiva
 */

// Configuración de conexión a MySQL
$servidor = "localhost";
$usuario = "root";
$password = "";

try {
    // Conectar a MySQL 
    $pdo = new PDO("mysql:host=$servidor", $usuario, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Creando bases de datos y tablas...</h2>";
    
    // ==========================================
    // 1. BASE DE DATOS PARA GESTIÓN DE GASTOS
    // ==========================================
    
    echo "<h3>1. Creando base de datos: gastos_personales</h3>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS gastos_personales CHARACTER SET utf8 COLLATE utf8_spanish_ci");
    $pdo->exec("USE gastos_personales");
    
    // Tabla categorías de gastos
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categorias (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            descripcion TEXT,
            color VARCHAR(7) DEFAULT '#007bff',
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Tabla movimientos (gastos e ingresos)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS movimientos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            categoria_id INT,
            descripcion VARCHAR(255) NOT NULL,
            monto DECIMAL(10,2) NOT NULL,
            tipo ENUM('gasto', 'ingreso') NOT NULL,
            fecha DATE NOT NULL,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
        )
    ");
    
    // Insertar categorías por defecto
    $pdo->exec("
        INSERT INTO categorias (nombre, descripcion, color) VALUES 
        ('Alimentación', 'Gastos en comida y bebidas', '#ff6b6b'),
        ('Transporte', 'Gastos en movilidad', '#4ecdc4'),
        ('Entretenimiento', 'Gastos en ocio y diversión', '#45b7d1'),
        ('Servicios', 'Gastos en servicios básicos', '#96ceb4'),
        ('Salud', 'Gastos médicos y farmacia', '#feca57'),
        ('Ingresos', 'Entradas de dinero', '#26de81')
    ");
    
    echo "✓ Tablas de gastos creadas correctamente<br>";
    
    // ==========================================
    // 2. BASE DE DATOS PARA NOTAS Y CALIFICACIONES
    // ==========================================
    
    echo "<h3>2. Creando base de datos: notas_calificaciones</h3>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS notas_calificaciones CHARACTER SET utf8 COLLATE utf8_spanish_ci");
    $pdo->exec("USE notas_calificaciones");
    
    // Tabla cursos/materias
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cursos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            codigo VARCHAR(20) UNIQUE,
            creditos INT DEFAULT 3,
            profesor VARCHAR(100),
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Tabla estudiantes
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS estudiantes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombres VARCHAR(100) NOT NULL,
            apellidos VARCHAR(100) NOT NULL,
            documento VARCHAR(20) UNIQUE,
            email VARCHAR(100),
            telefono VARCHAR(20),
            fecha_nacimiento DATE,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Tabla notas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            estudiante_id INT,
            curso_id INT,
            nota DECIMAL(3,1) NOT NULL,
            tipo_evaluacion VARCHAR(50) DEFAULT 'Parcial',
            fecha_evaluacion DATE NOT NULL,
            observaciones TEXT,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
            FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
        )
    ");
    
    // Insertar datos de ejemplo
    $pdo->exec("
        INSERT INTO cursos (nombre, codigo, creditos, profesor) VALUES 
        ('Matemáticas I', 'MAT101', 4, 'Dr. García'),
        ('Física I', 'FIS101', 4, 'Dra. López'),
        ('Química General', 'QUI101', 3, 'Prof. Martínez'),
        ('Programación I', 'PRG101', 5, 'Ing. Rodríguez')
    ");
    
    $pdo->exec("
        INSERT INTO estudiantes (nombres, apellidos, documento, email) VALUES 
        ('Juan Carlos', 'Pérez López', '12345678', 'juan.perez@email.com'),
        ('María Elena', 'González Silva', '87654321', 'maria.gonzalez@email.com'),
        ('Carlos Alberto', 'Ramírez Torres', '11223344', 'carlos.ramirez@email.com')
    ");
    
    echo "✓ Tablas de notas creadas correctamente<br>";
    
    // ==========================================
    // 3. BASE DE DATOS PARA SALUD PREVENTIVA
    // ==========================================
    
    echo "<h3>3. Creando base de datos: salud_preventiva</h3>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS salud_preventiva CHARACTER SET utf8 COLLATE utf8_spanish_ci");
    $pdo->exec("USE salud_preventiva");
    
    // Tabla pacientes
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pacientes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombres VARCHAR(100) NOT NULL,
            apellidos VARCHAR(100) NOT NULL,
            documento VARCHAR(20) UNIQUE,
            fecha_nacimiento DATE,
            genero ENUM('M', 'F', 'Otro') DEFAULT 'M',
            telefono VARCHAR(20),
            email VARCHAR(100),
            direccion TEXT,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Tabla tipos de control
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tipos_control (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            unidad_medida VARCHAR(20),
            valor_minimo DECIMAL(8,2),
            valor_maximo DECIMAL(8,2),
            descripcion TEXT
        )
    ");
    
    // Tabla controles médicos
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS controles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            paciente_id INT,
            tipo_control_id INT,
            valor DECIMAL(8,2) NOT NULL,
            fecha_control DATE NOT NULL,
            observaciones TEXT,
            medico VARCHAR(100),
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (paciente_id) REFERENCES pacientes(id) ON DELETE CASCADE,
            FOREIGN KEY (tipo_control_id) REFERENCES tipos_control(id) ON DELETE CASCADE
        )
    ");
    
    // Insertar tipos de control por defecto
    $pdo->exec("
        INSERT INTO tipos_control (nombre, unidad_medida, valor_minimo, valor_maximo, descripcion) VALUES 
        ('Presión Arterial Sistólica', 'mmHg', 90, 140, 'Presión cuando el corazón se contrae'),
        ('Presión Arterial Diastólica', 'mmHg', 60, 90, 'Presión cuando el corazón se relaja'),
        ('Glucosa en Sangre', 'mg/dL', 70, 100, 'Nivel de azúcar en sangre en ayunas'),
        ('Índice de Masa Corporal', 'kg/m²', 18.5, 24.9, 'Relación entre peso y altura'),
        ('Peso', 'kg', 40, 200, 'Peso corporal'),
        ('Altura', 'cm', 140, 220, 'Estatura')
    ");
    
    // Insertar pacientes de ejemplo
    $pdo->exec("
        INSERT INTO pacientes (nombres, apellidos, documento, fecha_nacimiento, genero, telefono) VALUES 
        ('Ana María', 'Rodríguez Castillo', '98765432', '1985-03-15', 'F', '555-0123'),
        ('Luis Fernando', 'Morales Vega', '13579246', '1978-11-22', 'M', '555-0456'),
        ('Carmen Elena', 'Jiménez Ruiz', '24681357', '1992-07-08', 'F', '555-0789')
    ");
    
    echo "✓ Tablas de salud creadas correctamente<br>";
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h2>✅ ¡ÉXITO! Todas las bases de datos han sido creadas</h2>";
    echo "<p><strong>Bases de datos creadas:</strong></p>";
    echo "<ul>";
    echo "<li>📊 <strong>gastos_personales</strong> - Para gestión de gastos</li>";
    echo "<li>📚 <strong>notas_calificaciones</strong> - Para notas estudiantiles</li>";
    echo "<li>🏥 <strong>salud_preventiva</strong> - Para controles médicos</li>";
    echo "</ul>";
    echo "<p>Ahora puedes usar los demás archivos PHP para gestionar cada sistema.</p>";
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>❌ Error al crear las bases de datos:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p><strong>Verifica que:</strong></p>";
    echo "<ul>";
    echo "<li>XAMPP esté ejecutándose</li>";
    echo "<li>MySQL esté activo</li>";
    echo "<li>Los datos de conexión sean correctos</li>";
    echo "</ul>";
    echo "</div>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Crear Bases de Datos</title>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #333; }
        h3 { color: #666; }
    </style>
</head>
<body>
    <h1>🚀 Creador de Bases de Datos para los 3 Proyectos</h1>
    <p>Este script crea automáticamente todas las bases de datos y tablas necesarias.</p>
</body>
</html>