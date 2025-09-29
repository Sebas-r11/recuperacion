<?php
/*
 * GENERADOR DE PDF PARA HISTORIAL MÉDICO
 * ======================================
 */

function generar_historial_pdf($pdo, $paciente_id, $fecha_inicio, $fecha_fin) {
    // Obtener datos del paciente
    $stmt = $pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
    $stmt->execute([$paciente_id]);
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$paciente) {
        echo "Paciente no encontrado";
        return;
    }
    
    // Obtener todos los controles del paciente
    $stmt = $pdo->prepare("
        SELECT c.*, tc.nombre as tipo_control_nombre, tc.unidad_medida,
               tc.valor_minimo, tc.valor_maximo, tc.descripcion
        FROM controles c 
        JOIN tipos_control tc ON c.tipo_control_id = tc.id 
        WHERE c.paciente_id = ? AND c.fecha_control BETWEEN ? AND ?
        ORDER BY c.fecha_control DESC
    ");
    $stmt->execute([$paciente_id, $fecha_inicio, $fecha_fin]);
    $controles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Resumen por tipo de control
    $stmt = $pdo->prepare("
        SELECT tc.nombre, tc.unidad_medida, 
               COUNT(c.id) as total_controles,
               AVG(c.valor) as promedio,
               MIN(c.valor) as minimo,
               MAX(c.valor) as maximo,
               tc.valor_minimo as ref_min,
               tc.valor_maximo as ref_max
        FROM controles c 
        JOIN tipos_control tc ON c.tipo_control_id = tc.id 
        WHERE c.paciente_id = ? AND c.fecha_control BETWEEN ? AND ?
        GROUP BY tc.id, tc.nombre, tc.unidad_medida, tc.valor_minimo, tc.valor_maximo
        ORDER BY tc.nombre
    ");
    $stmt->execute([$paciente_id, $fecha_inicio, $fecha_fin]);
    $resumen_controles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular edad
    $edad = '';
    if ($paciente['fecha_nacimiento']) {
        $edad = date_diff(date_create($paciente['fecha_nacimiento']), date_create('today'))->y . ' años';
    }
    
    // Configuración de cabeceras para PDF
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: inline; filename="historial_medico_' . $paciente['documento'] . '.html"');
    
    // Crear contenido HTML del historial
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.4; }
            .header { text-align: center; border-bottom: 3px solid #e74c3c; padding-bottom: 20px; margin-bottom: 30px; }
            .logo { font-size: 24px; color: #e74c3c; margin-bottom: 10px; }
            .info-paciente { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 25px; }
            .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
            .seccion { margin-bottom: 25px; }
            .seccion h3 { color: #e74c3c; border-bottom: 2px solid #e74c3c; padding-bottom: 5px; margin-bottom: 15px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #f2f2f2; font-weight: bold; }
            .valor-normal { color: #28a745; font-weight: bold; }
            .valor-alto { color: #dc3545; font-weight: bold; }
            .valor-bajo { color: #fd7e14; font-weight: bold; }
            .resumen { background: #e8f4fd; padding: 15px; border-radius: 8px; }
            .alerta { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0; }
            .footer { text-align: center; margin-top: 40px; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="logo">🏥 CENTRO MÉDICO</div>
            <h1>📋 HISTORIAL MÉDICO</h1>
            <p>Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' al ' . date('d/m/Y', strtotime($fecha_fin)) . '</p>
            <p>Fecha de Emisión: ' . date('d/m/Y H:i:s') . '</p>
        </div>
        
        <div class="info-paciente">
            <h2>👤 Información del Paciente</h2>
            <div class="info-grid">
                <div>
                    <strong>Nombres:</strong> ' . htmlspecialchars($paciente['nombres']) . '<br>
                    <strong>Apellidos:</strong> ' . htmlspecialchars($paciente['apellidos']) . '<br>
                    <strong>Documento:</strong> ' . htmlspecialchars($paciente['documento']) . '<br>
                    <strong>Género:</strong> ' . htmlspecialchars($paciente['genero']) . '
                </div>
                <div>
                    <strong>Edad:</strong> ' . $edad . '<br>
                    <strong>Teléfono:</strong> ' . htmlspecialchars($paciente['telefono']) . '<br>
                    <strong>Email:</strong> ' . htmlspecialchars($paciente['email']) . '<br>
                    <strong>Dirección:</strong> ' . htmlspecialchars($paciente['direccion']) . '
                </div>
            </div>
        </div>';
    
    // Resumen de controles por tipo
    if (!empty($resumen_controles)) {
        $html .= '
        <div class="seccion">
            <h3>📊 Resumen de Controles</h3>
            <table>
                <thead>
                    <tr>
                        <th>Tipo de Control</th>
                        <th>Total</th>
                        <th>Promedio</th>
                        <th>Mínimo</th>
                        <th>Máximo</th>
                        <th>Rango Normal</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($resumen_controles as $resumen) {
            $promedio = (float)$resumen['promedio'];
            $ref_min = (float)$resumen['ref_min'];
            $ref_max = (float)$resumen['ref_max'];
            
            if ($promedio < $ref_min) {
                $clase_promedio = 'valor-bajo';
                $estado = '⬇️ Promedio Bajo';
            } elseif ($promedio > $ref_max) {
                $clase_promedio = 'valor-alto';
                $estado = '⬆️ Promedio Alto';
            } else {
                $clase_promedio = 'valor-normal';
                $estado = '✅ Normal';
            }
            
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($resumen['nombre']) . '</td>
                    <td>' . $resumen['total_controles'] . '</td>
                    <td class="' . $clase_promedio . '">' . number_format($promedio, 2) . ' ' . $resumen['unidad_medida'] . '</td>
                    <td>' . number_format($resumen['minimo'], 2) . '</td>
                    <td>' . number_format($resumen['maximo'], 2) . '</td>
                    <td>' . $ref_min . ' - ' . $ref_max . ' ' . $resumen['unidad_medida'] . '</td>
                    <td>' . $estado . '</td>
                </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
        </div>';
    }
    
    // Detalle de todos los controles
    if (!empty($controles)) {
        $html .= '
        <div class="seccion">
            <h3>📋 Detalle de Controles</h3>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo Control</th>
                        <th>Valor</th>
                        <th>Unidad</th>
                        <th>Estado</th>
                        <th>Médico</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($controles as $control) {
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
            
            $html .= '
                <tr>
                    <td>' . date('d/m/Y', strtotime($control['fecha_control'])) . '</td>
                    <td>' . htmlspecialchars($control['tipo_control_nombre']) . '</td>
                    <td class="' . $clase_valor . '">' . $control['valor'] . '</td>
                    <td>' . htmlspecialchars($control['unidad_medida']) . '</td>
                    <td>' . $estado . '</td>
                    <td>' . htmlspecialchars($control['medico']) . '</td>
                    <td>' . htmlspecialchars($control['observaciones']) . '</td>
                </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
        </div>';
    }
    
    // Recomendaciones y alertas
    $alertas = [];
    foreach ($resumen_controles as $resumen) {
        $promedio = (float)$resumen['promedio'];
        $ref_min = (float)$resumen['ref_min'];
        $ref_max = (float)$resumen['ref_max'];
        
        if ($promedio < $ref_min || $promedio > $ref_max) {
            $alertas[] = $resumen['nombre'] . ' fuera del rango normal (Promedio: ' . 
                        number_format($promedio, 2) . ' ' . $resumen['unidad_medida'] . ')';
        }
    }
    
    if (!empty($alertas)) {
        $html .= '
        <div class="seccion">
            <h3>⚠️ Alertas y Recomendaciones</h3>';
        
        foreach ($alertas as $alerta) {
            $html .= '<div class="alerta">⚠️ ' . $alerta . '</div>';
        }
        
        $html .= '
            <div style="background: #d1ecf1; padding: 15px; border-radius: 5px; margin-top: 15px;">
                <h4>📝 Recomendaciones Generales:</h4>
                <ul>
                    <li>Mantener controles periódicos según indicación médica</li>
                    <li>Seguir las recomendaciones dietéticas y de ejercicio</li>
                    <li>Tomar medicamentos según prescripción</li>
                    <li>Consultar con su médico ante cualquier síntoma</li>
                </ul>
            </div>
        </div>';
    }
    
    // Información de rangos de referencia
    $html .= '
        <div class="seccion">
            <h3>📚 Valores de Referencia</h3>
            <table>
                <thead>
                    <tr>
                        <th>Tipo de Control</th>
                        <th>Rango Normal</th>
                        <th>Descripción</th>
                    </tr>
                </thead>
                <tbody>';
    
    foreach ($tipos_control = $pdo->query("SELECT * FROM tipos_control ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC) as $tipo) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($tipo['nombre']) . '</td>
                <td>' . $tipo['valor_minimo'] . ' - ' . $tipo['valor_maximo'] . ' ' . $tipo['unidad_medida'] . '</td>
                <td>' . htmlspecialchars($tipo['descripcion']) . '</td>
            </tr>';
    }
    
    $html .= '
                </tbody>
            </table>
        </div>
        
        <div class="footer">
            <p>Este historial médico fue generado automáticamente por el Sistema de Salud Preventiva</p>
            <p>Para consultas médicas, contacte a su médico tratante</p>
            <div style="margin-top: 20px;">
                <p>_________________________</p>
                <p>Coordinación Médica</p>
            </div>
        </div>
        
        <div class="no-print" style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" style="background: #e74c3c; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                🖨️ Imprimir / Guardar como PDF
            </button>
        </div>
    </body>
    </html>';
    
    echo $html;
}

// Si se llama directamente al archivo, mostrar información
if (basename($_SERVER['PHP_SELF']) == 'generar_historial_pdf.php') {
    echo "
    <h2>📄 Generador de Historial Médico PDF</h2>
    <p>Este archivo es parte del sistema de salud preventiva.</p>
    <p>Para generar un historial, usa el sistema principal desde: <a href='salud_preventiva.php'>salud_preventiva.php</a></p>
    ";
}
?>