<?php
/*
 * GENERADOR DE PDF PARA BOLETINES DE CALIFICACIONES
 * ================================================
 */

function generar_boletin_pdf($pdo, $estudiante_id) {
    // Obtener datos del estudiante
    $stmt = $pdo->prepare("SELECT * FROM estudiantes WHERE id = ?");
    $stmt->execute([$estudiante_id]);
    $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$estudiante) {
        echo "Estudiante no encontrado";
        return;
    }
    
    // Obtener todas las notas del estudiante
    $stmt = $pdo->prepare("
        SELECT n.*, c.nombre as curso_nombre, c.codigo, c.creditos, c.profesor
        FROM notas n 
        JOIN cursos c ON n.curso_id = c.id 
        WHERE n.estudiante_id = ?
        ORDER BY c.nombre, n.fecha_evaluacion
    ");
    $stmt->execute([$estudiante_id]);
    $notas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular promedios por materia
    $stmt = $pdo->prepare("
        SELECT c.nombre, c.codigo, c.creditos, AVG(n.nota) as promedio, COUNT(n.id) as total_notas
        FROM notas n 
        JOIN cursos c ON n.curso_id = c.id 
        WHERE n.estudiante_id = ?
        GROUP BY c.id, c.nombre, c.codigo, c.creditos
        ORDER BY c.nombre
    ");
    $stmt->execute([$estudiante_id]);
    $promedios_materias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular promedio general ponderado
    $suma_ponderada = 0;
    $suma_creditos = 0;
    foreach ($promedios_materias as $materia) {
        $suma_ponderada += $materia['promedio'] * $materia['creditos'];
        $suma_creditos += $materia['creditos'];
    }
    $promedio_general = $suma_creditos > 0 ? $suma_ponderada / $suma_creditos : 0;
    
    // Configuración de cabeceras para PDF
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: inline; filename="boletin_' . $estudiante['documento'] . '.html"');
    
    // HTML del boletín
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.4; }
            .header { text-align: center; border-bottom: 3px solid #8e44ad; padding-bottom: 20px; margin-bottom: 30px; }
            .logo { font-size: 24px; color: #8e44ad; margin-bottom: 10px; }
            .info-estudiante { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 25px; }
            .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
            .seccion { margin-bottom: 25px; }
            .seccion h3 { color: #8e44ad; border-bottom: 2px solid #8e44ad; padding-bottom: 5px; margin-bottom: 15px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #f2f2f2; font-weight: bold; }
            .nota-alta { color: #27ae60; font-weight: bold; }
            .nota-media { color: #f39c12; font-weight: bold; }
            .nota-baja { color: #e74c3c; font-weight: bold; }
            .resumen { background: #e8f5e8; padding: 15px; border-radius: 8px; text-align: center; }
            .promedio-general { font-size: 24px; color: #27ae60; font-weight: bold; }
            .observaciones { background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }
            .footer { text-align: center; margin-top: 40px; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="logo">🏫 INSTITUCIÓN EDUCATIVA</div>
            <h1>📊 BOLETÍN DE CALIFICACIONES</h1>
            <p>Período Académico: ' . date('Y') . '</p>
            <p>Fecha de Emisión: ' . date('d/m/Y H:i:s') . '</p>
        </div>
        
        <div class="info-estudiante">
            <h2>👤 Información del Estudiante</h2>
            <div class="info-grid">
                <div>
                    <strong>Nombres:</strong> ' . htmlspecialchars($estudiante['nombres']) . '<br>
                    <strong>Apellidos:</strong> ' . htmlspecialchars($estudiante['apellidos']) . '<br>
                    <strong>Documento:</strong> ' . htmlspecialchars($estudiante['documento']) . '
                </div>
                <div>
                    <strong>Email:</strong> ' . htmlspecialchars($estudiante['email']) . '<br>
                    <strong>Teléfono:</strong> ' . htmlspecialchars($estudiante['telefono']) . '<br>';
    
    if ($estudiante['fecha_nacimiento']) {
        $edad = date_diff(date_create($estudiante['fecha_nacimiento']), date_create('today'))->y;
        $html .= '<strong>Edad:</strong> ' . $edad . ' años';
    }
    
    $html .= '
                </div>
            </div>
        </div>';
    
    // Resumen de promedios por materia
    if (!empty($promedios_materias)) {
        $html .= '
        <div class="seccion">
            <h3>📚 Promedios por Materia</h3>
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Materia</th>
                        <th>Créditos</th>
                        <th>Evaluaciones</th>
                        <th>Promedio</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($promedios_materias as $materia) {
            $promedio = $materia['promedio'];
            $clase_nota = $promedio >= 3.0 ? 'nota-alta' : ($promedio >= 2.0 ? 'nota-media' : 'nota-baja');
            $estado = $promedio >= 3.0 ? '✅ APROBADO' : '❌ REPROBADO';
            
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($materia['codigo']) . '</td>
                    <td>' . htmlspecialchars($materia['nombre']) . '</td>
                    <td>' . $materia['creditos'] . '</td>
                    <td>' . $materia['total_notas'] . '</td>
                    <td class="' . $clase_nota . '">' . number_format($promedio, 2) . '</td>
                    <td>' . $estado . '</td>
                </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
        </div>';
    }
    
    // Detalle de todas las evaluaciones
    if (!empty($notas)) {
        $html .= '
        <div class="seccion">
            <h3>📋 Detalle de Evaluaciones</h3>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Materia</th>
                        <th>Tipo Evaluación</th>
                        <th>Nota</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($notas as $nota) {
            $clase_nota = $nota['nota'] >= 3.0 ? 'nota-alta' : ($nota['nota'] >= 2.0 ? 'nota-media' : 'nota-baja');
            
            $html .= '
                <tr>
                    <td>' . date('d/m/Y', strtotime($nota['fecha_evaluacion'])) . '</td>
                    <td>' . htmlspecialchars($nota['curso_nombre']) . '</td>
                    <td>' . htmlspecialchars($nota['tipo_evaluacion']) . '</td>
                    <td class="' . $clase_nota . '">' . $nota['nota'] . '</td>
                    <td>' . htmlspecialchars($nota['observaciones']) . '</td>
                </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
        </div>';
    }
    
    // Resumen final
    $estado_general = $promedio_general >= 3.0 ? 'APROBADO' : 'REPROBADO';
    $color_estado = $promedio_general >= 3.0 ? '#27ae60' : '#e74c3c';
    
    $html .= '
        <div class="resumen">
            <h3>🎯 Resumen Académico</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; text-align: center;">
                <div>
                    <h4>Materias Cursadas</h4>
                    <div style="font-size: 20px; color: #3498db;">' . count($promedios_materias) . '</div>
                </div>
                <div>
                    <h4>Total Créditos</h4>
                    <div style="font-size: 20px; color: #e67e22;">' . $suma_creditos . '</div>
                </div>
                <div>
                    <h4>Promedio General</h4>
                    <div class="promedio-general">' . number_format($promedio_general, 2) . '</div>
                </div>
            </div>
            <div style="margin-top: 20px; padding: 15px; background: white; border-radius: 5px;">
                <h3 style="color: ' . $color_estado . '; margin: 0;">ESTADO: ' . $estado_general . '</h3>
            </div>
        </div>
        
        <div class="observaciones">
            <h4>📝 Escala de Calificaciones:</h4>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li><span class="nota-alta">3.0 - 5.0:</span> Aprobado</li>
                <li><span class="nota-media">2.0 - 2.9:</span> Deficiente</li>
                <li><span class="nota-baja">0.0 - 1.9:</span> Reprobado</li>
            </ul>
        </div>
        
        <div class="footer">
            <p>Este boletín fue generado automáticamente por el Sistema de Notas y Calificaciones</p>
            <p>Para consultas o aclaraciones, contacte a la coordinación académica</p>
            <div style="margin-top: 20px;">
                <p>_________________________</p>
                <p>Coordinación Académica</p>
            </div>
        </div>
        
        <div class="no-print" style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" style="background: #8e44ad; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                🖨️ Imprimir / Guardar como PDF
            </button>
        </div>
    </body>
    </html>';
    
    echo $html;
}

// Si se llama directamente al archivo, mostrar información
if (basename($_SERVER['PHP_SELF']) == 'generar_boletin_pdf.php') {
    echo "
    <h2>📄 Generador de Boletines PDF</h2>
    <p>Este archivo es parte del sistema de notas y calificaciones.</p>
    <p>Para generar un boletín, usa el sistema principal desde: <a href='notas_calificaciones.php'>notas_calificaciones.php</a></p>
    ";
}
?>