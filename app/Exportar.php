<?php
declare(strict_types=1);

namespace Melhores;

final class Exportar
{
    /**
     * Planilha com duas abas: "Resultados" (ranking por categoria) e "Votos" (um voto por linha).
     *
     * @param list<array<string,mixed>> $votos
     * @param list<array<string,mixed>> $resultados
     * @param list<array{id:string,titulo:string,descricao:string}> $categorias
     */
    public static function planilha(array $votos, array $resultados, array $categorias): string
    {
        $res = [['Categoria', 'Posição', 'Nome', 'Votos', 'Observação']];
        foreach ($resultados as $r) {
            if (!$r['ranking']) $res[] = [$r['titulo'], '', 'Sem votos', 0, ''];
            foreach ($r['ranking'] as $p) $res[] = [$r['titulo'], $p['posicao'], $p['nome'], $p['votos'], $p['empate'] ? 'Empate em 1º lugar' : ''];
        }
        $lista = [array_merge(['Data', 'Quem votou', 'WhatsApp'], array_column($categorias, 'titulo'))];
        foreach ($votos as $v) {
            $linha = [new \DateTimeImmutable($v['criadoEm']), $v['nome'], $v['whatsapp']];
            foreach ($categorias as $c) $linha[] = $v['respostas'][$c['id']] ?? '';
            $lista[] = $linha;
        }
        return (new Xlsx())
            ->aba('Resultados', [48, 10, 34, 8, 26], $res)
            ->aba('Votos', array_merge([18, 30, 18], array_fill(0, count($categorias), 32)), $lista, 2)
            ->gerar();
    }
}
