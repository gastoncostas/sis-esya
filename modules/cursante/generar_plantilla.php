<?php

/**
 * Script: generar_plantilla_xlsx.php
 * Función: Genera una plantilla de carga masiva en formato XLSX 
 * con 25 columnas, coherentes con la tabla `cursantes`.
 * Requisito: Librería PhpSpreadsheet.
 */

// Asegúrese de que la ruta a autoload.php sea correcta
// Si su proyecto usa una configuración diferente para la carga automática, ajústela.
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

// 1. Definición de la Plantilla de Columnas (25 campos)
$headers = [
    'DNI',
    'APELLIDO',
    'NOMBRE',
    'FECHA_NACIMIENTO (AAAA-MM-DD)',
    'ESTADO_CIVIL (SOLTERO/A, CASADO/A, DIVORCIADO/A, VIUDO/A, CONCUBINATO)',
    'NIVEL_EDUCATIVO (SECUNDARIO, TERCIARIO, UNIVERSITARIO)',
    'HIJOS (0=No, 1=Si)',
    'DIRECCION_REAL',
    'DEPARTAMENTO_ID (ID numérico de la tabla departamentos)',
    'LOCALIDAD_ID (ID numérico de la tabla localidades)',
    'COD_POSTAL',
    'TELEFONO',
    'EMAIL',
    'NOMBRE_PADRE',
    'NOMBRE_MADRE',
    'VIVE_PADRE (0=No, 1=Si)',
    'VIVE_MADRE (0=No, 1=Si)',
    'NOMBRE_FAM_DIRECTO',
    'TEL_FAM_DIRECTO',
    'PARENTEZCO',
    'COMISION_CODIGO (Código A, B, C, D, E, F...)',
    'FECHA_INGRESO (AAAA-MM-DD)',
    'SIT_REVISTA (A.R.T., NOTA MÉDICA, DISPONIBLE, PASIVO, ACTIVO)',
    'NOVEDADES',
    'ESTADO (ASPIRANTE, SUPLENTE, CURSANTE)'
];

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Plantilla Cursantes');

// Escribir Encabezados en la fila 1
$sheet->fromArray($headers, NULL, 'A1');

// Fila de Ejemplo (Fila 2)
$ejemplo_data = [
    '44999123',
    'García',
    'Marta Sol',
    date('Y-m-d', strtotime('-22 years')), // Formato de fecha estándar
    'SOLTERO/A',
    'SECUNDARIO',
    0,
    'Av. Siempreviva 742',
    1, // ID de CAPITAL (Ejemplo)
    731, // ID de SAN MIGUEL DE TUCUMAN (Ejemplo)
    '4000',
    '3815000123',
    'marta.garcia@ejemplo.com',
    'Pedro García',
    'Ana Giménez',
    1,
    1,
    'José Pérez',
    '3815000456',
    'Tío',
    'A',
    date('Y-m-d'),
    'ACTIVO',
    'Sin observaciones.',
    'CURSANTE'
];
$sheet->fromArray($ejemplo_data, NULL, 'A2');

// Aplicar Estilos al Encabezado (Fila 1)
$styleArray = [
    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['argb' => 'FF3C8DBC']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]]
];
$sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray($styleArray);

// Auto-dimensionar columnas para las primeras 10 (por eficiencia)
for ($i = 1; $i <= 10; $i++) {
    $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

// Configurar los encabezados para la descarga del archivo XLSX
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="plantilla_cursantes_esyabd.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
