<?php
declare(strict_types=1);

namespace Melhores;

final class Resultados
{
    /**
     * Conta os votos de cada categoria e monta o ranking (mais votado primeiro; empate: ordem alfabética).
     * Só o empate no 1º lugar é sinalizado.
     *
     * @param list<array{respostas:array<string,string>}> $votos
     * @param list<array{id:string,titulo:string,descricao:string}> $categorias
     * @return list<array<string,mixed>>
     */
    public static function apurar(array $votos, array $categorias): array
    {
        $saida = [];
        foreach ($categorias as $cat) {
            $contagem = [];
            foreach ($votos as $v) {
                $escolhido = $v['respostas'][$cat['id']] ?? '';
                if ($escolhido !== '') $contagem[$escolhido] = ($contagem[$escolhido] ?? 0) + 1;
            }
            $nomes = array_map('strval', array_keys($contagem));
            usort($nomes, static fn (string $a, string $b): int => $contagem[$b] <=> $contagem[$a] ?: self::comparar($a, $b));
            $maximo = $nomes ? $contagem[$nomes[0]] : 0;
            $empatePrimeiro = count(array_filter($nomes, static fn ($n) => $contagem[$n] === $maximo)) > 1;
            $ranking = [];
            foreach ($nomes as $i => $nome) {
                $ranking[] = ['posicao' => $i + 1, 'nome' => $nome, 'votos' => $contagem[$nome], 'empate' => $empatePrimeiro && $contagem[$nome] === $maximo];
            }
            $saida[] = ['id' => $cat['id'], 'titulo' => $cat['titulo'], 'totalVotos' => array_sum($contagem), 'ranking' => $ranking, 'empatePrimeiro' => $empatePrimeiro];
        }
        return $saida;
    }

    /** Ordem alfabética em português: ignora maiúscula e acento. */
    public static function comparar(string $a, string $b): int
    {
        return strcmp(self::chaveOrdem($a), self::chaveOrdem($b)) ?: strcmp($a, $b);
    }

    private static function chaveOrdem(string $s): string
    {
        return strtr(mb_strtolower($s, 'UTF-8'), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
        ]);
    }

    /**
     * Cruza a lista de membros com os nomes de quem votou (cada nome conta uma vez).
     *
     * @param list<string> $opcoes
     * @param list<array{nome:string}> $votos
     * @return array{totalMembros:int,votaram:int,faltam:list<string>}
     */
    public static function participacao(array $opcoes, array $votos): array
    {
        $jaVotou = array_flip(array_column($votos, 'nome'));
        $faltam = array_values(array_filter($opcoes, static fn (string $o) => !isset($jaVotou[$o])));
        return ['totalMembros' => count($opcoes), 'votaram' => count($opcoes) - count($faltam), 'faltam' => $faltam];
    }
}
