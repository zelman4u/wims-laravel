<?php

namespace App\Services;

final class InventoryReportExporter
{
    public function excel(array $report): string
    {
        $rows = [
            ['Inventory '.$report['periodLabel'].' Report'],
            ['Reporting period', $report['reportRange']],
            ['Transactions', $report['summary']['transactions'], 'Received', $report['summary']['received'], 'Issued', $report['summary']['issued'], 'Current on hand', $report['summary']['on_hand']],
            [],
            ['Date', 'Reference #', 'SKU', 'Item', 'Category', 'Type', 'Quantity', 'Unit', 'Unit Cost', 'Total', 'Performed By', 'Remarks'],
        ];
        foreach ($report['transactions'] as $transaction) {
            $rows[] = [
                $transaction->created_at,
                $transaction->reference_no,
                $transaction->sku,
                $transaction->item_name,
                $transaction->category ?: 'Uncategorized',
                str($transaction->transaction_type)->replace('_', ' ')->title(),
                $transaction->quantity,
                $transaction->unit,
                $transaction->unit_cost,
                $transaction->total,
                $transaction->performed_by ?: 'Unassigned',
                $transaction->remarks ?: '',
            ];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><?mso-application progid="Excel.Sheet"?>';
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Inventory Report"><Table>';
        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach ($row as $cell) {
                $type = is_int($cell) || is_float($cell) ? 'Number' : 'String';
                $xml .= '<Cell><Data ss:Type="'.$type.'">'.$this->xml($cell).'</Data></Cell>';
            }
            $xml .= '</Row>';
        }
        return $xml.'</Table></Worksheet></Workbook>';
    }

    public function pdf(array $report): string
    {
        $pages = [];
        $page = [];
        foreach ($report['transactions'] as $index => $transaction) {
            if ($index > 0 && $index % 34 === 0) {
                $pages[] = $page;
                $page = [];
            }
            $page[] = $transaction;
        }
        if (! $pages || $page) $pages[] = $page;
        $contents = [];
        foreach ($pages as $pageNumber => $transactions) {
            $content = "BT /F1 16 Tf 32 560 Td (".$this->pdfText('Inventory '.$report['periodLabel'].' Report').") Tj ET\n";
            $content .= "BT /F1 9 Tf 32 542 Td (".$this->pdfText('Reporting period: '.$report['reportRange']).") Tj ET\n";
            $content .= "BT /F1 8 Tf 32 528 Td (".$this->pdfText('Transactions: '.$report['summary']['transactions'].'   Received: '.$this->number($report['summary']['received']).'   Issued: '.$this->number($report['summary']['issued']).'   Current on hand: '.$this->number($report['summary']['on_hand'])).") Tj ET\n";
            $content .= "BT /F1 7 Tf 32 510 Td (".$this->pdfText('Date         Reference #        SKU          Item                       Category     Type          Qty       Cost       Total      Performed by       Remarks').") Tj ET\n";
            $y = 496;
            foreach ($transactions as $transaction) {
                $line = implode(' ', [
                    $this->column((string)$transaction->created_at, 12),
                    $this->column((string)$transaction->reference_no, 17),
                    $this->column((string)$transaction->sku, 12),
                    $this->column((string)$transaction->item_name, 26),
                    $this->column((string)($transaction->category ?: 'Uncategorized'), 13),
                    $this->column(str($transaction->transaction_type)->replace('_', ' ')->title()->toString(), 13),
                    $this->column($this->number($transaction->quantity), 8),
                    $this->column($this->number($transaction->unit_cost), 10),
                    $this->column($this->number($transaction->total), 10),
                    $this->column((string)($transaction->performed_by ?: 'Unassigned'), 17),
                    $this->column((string)($transaction->remarks ?: ''), 18),
                ]);
                $content .= "BT /F1 6 Tf 32 {$y} Td (".$this->pdfText($line).") Tj ET\n";
                $y -= 13;
            }
            $content .= "BT /F1 8 Tf 740 24 Td (".($pageNumber + 1).") Tj ET\n";
            $contents[] = $content;
        }
        return $this->buildPdf($contents);
    }

    private function buildPdf(array $contents): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => ''];
        $pageIds = [];
        $id = 3;
        foreach ($contents as $content) {
            $fontId = $id++;
            $contentId = $id++;
            $pageId = $id++;
            $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n".$content."endstream";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 '.$fontId.' 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $pageIds[] = $pageId;
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ',array_map(fn($pageId)=>$pageId.' 0 R',$pageIds)).'] /Count '.count($pageIds).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $objectId => $object) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $objectId." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_keys($objects) as $objectId) $pdf .= sprintf('%010d 00000 n ',$offsets[$objectId])."\n";
        return $pdf.'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>' . "\nstartxref\n".$xref."\n%%EOF";
    }

    private function xml(mixed $value): string { return htmlspecialchars((string)$value, ENT_XML1 | ENT_COMPAT, 'UTF-8'); }
    private function number(float $value): string { return number_format($value, 2, '.', ','); }
    private function column(string $value, int $width): string { return str_pad(substr($value, 0, $width), $width); }
    private function pdfText(string $text): string
    {
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text) ?: '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
