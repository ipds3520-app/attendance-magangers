<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

class AttendanceHistoryExport
{
    public static function csv(QueryBuilder $query, string $month, string $owner): mixed
    {
        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Tanggal', 'Sampai', 'Nama', 'Email', 'Jadwal', 'Presensi masuk', 'Presensi pulang', 'Status'], ',', '"', '');

            foreach ($query->cursor() as $row) {
                fputcsv($stream, self::values($row, true), ',', '"', '');
            }

            fclose($stream);
        }, $owner.'-riwayat-presensi-'.$month.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function excel(QueryBuilder $query, string $month, string $owner): mixed
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'attendance-history-');
        abort_if($temporaryPath === false, 500, 'File Excel sementara tidak dapat dibuat.');

        $zip = new \ZipArchive();
        abort_unless($zip->open($temporaryPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true, 500);
        $rows = [['Tanggal', 'Sampai', 'Nama', 'Email', 'Jadwal', 'Presensi masuk', 'Presensi pulang', 'Status']];
        foreach ($query->get() as $row) {
            $rows[] = self::values($row);
        }

        $sheetRows = '';
        foreach ($rows as $rowIndex => $values) {
            $cells = '';
            foreach ($values as $columnIndex => $value) {
                $cell = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.chr(65 + $columnIndex).($rowIndex + 1).'" t="inlineStr"><is><t xml:space="preserve">'.$cell.'</t></is></c>';
            }
            $sheetRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Riwayat Presensi" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
        $zip->close();

        return response()->download($temporaryPath, $owner.'-riwayat-presensi-'.$month.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** @return list<string> */
    private static function values(object $row, bool $protectCsvFormulas = false): array
    {
        $status = match ((string) $row->status) {
            'permission' => 'Izin',
            'late' => 'Terlambat',
            default => 'Datang tepat waktu',
        };
        if (($row->departure_status ?? null) === 'on_time') {
            $status .= ' / Pulang tepat waktu';
        }
        $values = [
            Carbon::parse($row->record_date)->format('Y-m-d'),
            $row->date_end ? Carbon::parse($row->date_end)->format('Y-m-d') : '',
            (string) ($row->intern_name ?: 'Peserta magang'),
            (string) ($row->intern_email ?? ''),
            (string) ($row->program ?: 'Presensi'),
            $row->check_in ? Carbon::parse($row->check_in)->format('H:i') : '',
            $row->check_out ? Carbon::parse($row->check_out)->format('H:i') : '',
            $status,
        ];

        return $protectCsvFormulas ? array_map(static fn (string $value): string => preg_match('/^[\s]*[=+@-]/u', $value) === 1 ? "'".$value : $value, $values) : $values;
    }
}
