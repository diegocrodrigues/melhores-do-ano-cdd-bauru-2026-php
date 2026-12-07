<?php
declare(strict_types=1);

namespace Melhores;

/**
 * Gerador mínimo de .xlsx, sem biblioteca nem extensão zip (a hospedagem compartilhada nem sempre tem).
 * Células: texto, número ou DateTimeInterface (mostrado em horário de Brasília).
 */
final class Xlsx
{
    /** @var list<array{nome:string,larguras:list<float>,linhas:list<list<mixed>>,congelarCols:int}> */
    private array $abas = [];

    /** @param list<float> $larguras @param list<list<mixed>> $linhas A 1ª linha é o cabeçalho (negrito, congelada). */
    public function aba(string $nome, array $larguras, array $linhas, int $congelarCols = 0): self
    {
        $this->abas[] = ['nome' => $nome, 'larguras' => $larguras, 'linhas' => $linhas, 'congelarCols' => $congelarCols];
        return $this;
    }

    public function gerar(): string
    {
        $n = count($this->abas);
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $arquivos = [];
        foreach ($this->abas as $i => $aba) {
            $k = $i + 1;
            $ct .= "<Override PartName=\"/xl/worksheets/sheet$k.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $wb .= '<sheet name="' . self::xml($aba['nome']) . "\" sheetId=\"$k\" r:id=\"rId$k\"/>";
            $rels .= "<Relationship Id=\"rId$k\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$k.xml\"/>";
            $arquivos["xl/worksheets/sheet$k.xml"] = $this->planilha($aba);
        }
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $arquivos = [
            '[Content_Types].xml' => $ct . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $wb . '</sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $rels,
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy\ hh:mm"/></numFmts>'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        ] + $arquivos;
        return self::zip($arquivos);
    }

    /** @param array{nome:string,larguras:list<float>,linhas:list<list<mixed>>,congelarCols:int} $aba */
    private function planilha(array $aba): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $topo = $aba['congelarCols'] > 0 ? ' xSplit="' . $aba['congelarCols'] . '"' : '';
        $pane = $aba['congelarCols'] > 0 ? 'bottomRight' : 'bottomLeft';
        $x .= '<sheetViews><sheetView workbookViewId="0"><pane' . $topo . ' ySplit="1" topLeftCell="' . self::coluna($aba['congelarCols']) . '2" activePane="' . $pane . '" state="frozen"/></sheetView></sheetViews>';
        $x .= '<cols>';
        foreach ($aba['larguras'] as $i => $l) $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $l . '" customWidth="1"/>';
        $x .= '</cols><sheetData>';
        foreach ($aba['linhas'] as $r => $linha) {
            $x .= '<row r="' . ($r + 1) . '">';
            foreach ($linha as $c => $v) {
                $ref = self::coluna($c) . ($r + 1);
                if ($r === 0) $x .= "<c r=\"$ref\" s=\"1\" t=\"inlineStr\"><is><t>" . self::xml((string) $v) . '</t></is></c>';
                elseif ($v instanceof \DateTimeInterface) $x .= "<c r=\"$ref\" s=\"2\"><v>" . self::serial($v) . '</v></c>';
                elseif (is_int($v) || is_float($v)) $x .= "<c r=\"$ref\"><v>$v</v></c>";
                elseif ((string) $v === '') continue;
                else $x .= "<c r=\"$ref\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . self::xml((string) $v) . '</t></is></c>';
            }
            $x .= '</row>';
        }
        return $x . '</sheetData></worksheet>';
    }

    /** Data/hora de Brasília como número de série do Excel. */
    private static function serial(\DateTimeInterface $d): string
    {
        $local = \DateTimeImmutable::createFromInterface($d)->setTimezone(new \DateTimeZone('America/Sao_Paulo'));
        $parede = new \DateTimeImmutable($local->format('Y-m-d H:i:s'), new \DateTimeZone('UTC'));
        return sprintf('%.6F', $parede->getTimestamp() / 86400 + 25569);
    }

    private static function coluna(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
        return $s;
    }

    private static function xml(string $s): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** ZIP sem compressão (método "store"). @param array<string,string> $arquivos */
    private static function zip(array $arquivos): string
    {
        $dados = '';
        $central = '';
        $hora = 0;
        $data = (1 << 5) | 1 | ((2026 - 1980) << 9); // 01/01/2026
        foreach ($arquivos as $nome => $conteudo) {
            $crc = crc32($conteudo);
            $tam = strlen($conteudo);
            $pos = strlen($dados);
            $dados .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $hora, $data, $crc, $tam, $tam, strlen($nome), 0) . $nome . $conteudo;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $hora, $data, $crc, $tam, $tam, strlen($nome), 0, 0, 0, 0, 0, $pos) . $nome;
        }
        return $dados . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, count($arquivos), count($arquivos), strlen($central), strlen($dados), 0);
    }
}
