<?php
/*
 * GENERADOR DE PDF PARA GASTOS PERSONALES
 * =======================================
 */

function generar_pdf_gastos($pdo, $fecha_inicio, $fecha_fin) {
    // Configuración de cabeceras para PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="reporte_gastos_' . $fecha_inicio . '_' . $fecha_fin . '.pdf"');
    
    // Obtener datos para el reporte
    $stmt = $pdo->prepare("
        SELECT m.*, c.nombre as categoria_nombre 
        FROM movimientos m 
        LEFT JOIN categorias c ON m.categoria_id = c.id 
        WHERE m.fecha BETWEEN ? AND ?
        ORDER BY m.fecha DESC
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Resumen por categorías
    $stmt = $pdo->prepare("
        SELECT c.nombre, SUM(m.monto) as total, COUNT(*) as cantidad
        FROM movimientos m 
        JOIN categorias c ON m.categoria_id = c.id 
        WHERE m.tipo = 'gasto' AND m.fecha BETWEEN ? AND ?
        GROUP BY c.id, c.nombre
        ORDER BY total DESC
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $resumen_gastos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Totales
    $stmt = $pdo->prepare("SELECT SUM(monto) FROM movimientos WHERE tipo = 'ingreso' AND fecha BETWEEN ? AND ?");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $total_ingresos = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->prepare("SELECT SUM(monto) FROM movimientos WHERE tipo = 'gasto' AND fecha BETWEEN ? AND ?");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $total_gastos = $stmt->fetchColumn() ?: 0;
    
    $balance = $total_ingresos - $total_gastos;
    
    // Crear contenido HTML para convertir a PDF
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
            .resumen { background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .totales { display: flex; justify-content: space-around; margin: 20px 0; }
            .total-item { text-align: center; padding: 10px; }
            .ingresos { color: #27ae60; }
            .gastos { color: #e74c3c; }
            .balance { color: #3498db; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #f2f2f2; }
            .fecha { width: 80px; }
            .monto { text-align: right; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>📊 Reporte de Gastos Personales</h1>
            <h3>Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' al ' . date('d/m/Y', strtotime($fecha_fin)) . '</h3>
            <p>Generado el: ' . date('d/m/Y H:i:s') . '</p>
        </div>
        
        <div class="resumen">
            <h2>💰 Resumen Financiero</h2>
            <div class="totales">
                <div class="total-item">
                    <h3 class="ingresos">Ingresos</h3>
                    <h2 class="ingresos">$' . number_format($total_ingresos, 2) . '</h2>
                </div>
                <div class="total-item">
                    <h3 class="gastos">Gastos</h3>
                    <h2 class="gastos">$' . number_format($total_gastos, 2) . '</h2>
                </div>
                <div class="total-item">
                    <h3 class="balance">Balance</h3>
                    <h2 class="balance">$' . number_format($balance, 2) . '</h2>
                </div>
            </div>
        </div>';
    
    // Resumen por categorías
    if (!empty($resumen_gastos)) {
        $html .= '
        <h2>📁 Gastos por Categoría</h2>
        <table>
            <thead>
                <tr>
                    <th>Categoría</th>
                    <th>Cantidad</th>
                    <th>Total</th>
                    <th>Porcentaje</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($resumen_gastos as $categoria) {
            $porcentaje = $total_gastos > 0 ? ($categoria['total'] / $total_gastos) * 100 : 0;
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($categoria['nombre']) . '</td>
                    <td>' . $categoria['cantidad'] . '</td>
                    <td class="monto">$' . number_format($categoria['total'], 2) . '</td>
                    <td>' . number_format($porcentaje, 1) . '%</td>
                </tr>';
        }
        
        $html .= '
            </tbody>
        </table>';
    }
    
    // Detalle de movimientos
    $html .= '
        <h2>📋 Detalle de Movimientos</h2>
        <table>
            <thead>
                <tr>
                    <th class="fecha">Fecha</th>
                    <th>Categoría</th>
                    <th>Descripción</th>
                    <th>Tipo</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>';
    
    foreach ($movimientos as $mov) {
        $clase_tipo = $mov['tipo'] == 'ingreso' ? 'ingresos' : 'gastos';
        $icono = $mov['tipo'] == 'ingreso' ? '💚' : '💸';
        
        $html .= '
            <tr>
                <td class="fecha">' . date('d/m/Y', strtotime($mov['fecha'])) . '</td>
                <td>' . htmlspecialchars($mov['categoria_nombre']) . '</td>
                <td>' . htmlspecialchars($mov['descripcion']) . '</td>
                <td>' . $icono . ' ' . ucfirst($mov['tipo']) . '</td>
                <td class="monto ' . $clase_tipo . '">$' . number_format($mov['monto'], 2) . '</td>
            </tr>';
    }
    
    $html .= '
            </tbody>
        </table>
        
        <div style="margin-top: 30px; text-align: center; color: #666; font-size: 12px;">
            <p>Este reporte fue generado automáticamente por el Sistema de Gestión de Gastos Personales</p>
        </div>
    </body>
    </html>';
    
    // Usar una librería simple para convertir HTML a PDF
    // En este caso, usaremos una implementación básica
    
    // Para un PDF más profesional, se recomienda usar:
    // - TCPDF: require_once('tcpdf/tcpdf.php');
    // - DomPDF: require_once 'vendor/autoload.php'; use Dompdf\Dompdf;
    // - mPDF: require_once 'vendor/autoload.php'; use Mpdf\Mpdf;
    
    // Implementación simple usando wkhtmltopdf si está instalado
    // o generando un HTML que el navegador puede imprimir como PDF
    
    // Por simplicidad, generamos un HTML optimizado para impresión
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: inline; filename="reporte_gastos.html"');
    
    echo $html;
    echo '
    <script>
        // Auto-abrir diálogo de impresión
        window.onload = function() {
            if (confirm("¿Deseas imprimir o guardar como PDF este reporte?")) {
                window.print();
            }
        }
    </script>';
}

// Si se llama directamente al archivo, mostrar información
if (basename($_SERVER['PHP_SELF']) == 'generar_pdf_gastos.php') {
    echo "
    <h2>📄 Generador de PDF para Gastos</h2>
    <p>Este archivo es parte del sistema de gestión de gastos.</p>
    <p>Para generar un PDF, usa el sistema principal desde: <a href='gastos_personales.php'>gastos_personales.php</a></p>
    ";
}
?>