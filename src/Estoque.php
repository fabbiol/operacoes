<?php

declare(strict_types=1);

/**
 * Estoque das pilhas (Brita 01, Pedrisco...). Entra material pelas conchas que a pá colocou na pilha e sai pela
 * carga do cliente iniciada "no Estoque": a quantidade da nota (ou da viagem, no fracionado), em m³ pela densidade.
 * Notas de fora do sistema também saem, pelo XML lido na tela do Estoque (estoque_saidas).
 */
final class Estoque
{
    private const CONCHAS_MAXIMO = 999;

    /** Cada material da pilha com o total e o que entrou hoje, em conchas, m³ e toneladas. */
    public static function saldos(): array
    {
        $comando = Db::pdo()->prepare(
            'SELECT m.id, m.material AS nome,
                    COALESCE(SUM(e.conchas), 0) AS conchas,
                    COALESCE(SUM(e.conchas * e.concha_m3), 0) AS m3,
                    COALESCE(SUM(CASE WHEN e.colocado_em >= ? THEN e.conchas END), 0) AS conchas_hoje,
                    COALESCE(SUM(CASE WHEN e.colocado_em >= ? THEN e.conchas * e.concha_m3 END), 0) AS m3_hoje
             FROM materiais m
             LEFT JOIN estoque_entradas e ON e.material_id = m.id
             WHERE (m.estoque = 1 AND m.ativo = 1) OR e.id IS NOT NULL
             GROUP BY m.id, m.material
             ORDER BY m.material'
        );
        $hoje = date('Y-m-d 00:00:00');
        $comando->execute([$hoje, $hoje]);
        $saidas = self::saidas($hoje);
        $saldos = [];
        foreach ($comando->fetchAll() as $linha) {
            $saiu = $saidas[(int) $linha['id']] ?? ['m3' => 0.0, 'm3_hoje' => 0.0];
            $linha['m3_saiu_hoje'] = round($saiu['m3_hoje'], 2);
            $linha['t_saiu_hoje'] = self::toneladas($saiu['m3_hoje']);
            // As toneladas saem do volume sem arredondar: 3.062,40 t - 32,5 t dá 3.029,90 t, não 3.029,91.
            $m3 = (float) $linha['m3'] - $saiu['m3'];
            $linha['m3'] = round($m3, 2);
            $linha['t'] = self::toneladas($m3);
            $linha['t_hoje'] = self::toneladas($linha['m3_hoje']);
            $saldos[] = $linha;
        }

        return $saldos;
    }

    /**
     * O que saiu da pilha por material, em m³: as cargas iniciadas no Estoque que já saíram (finalizadas ou
     * concluídas). Viagem do fracionado conta o que levou; carga com vários materiais conta cada um.
     * Carga em unidades (un) não tem volume e não baixa.
     *
     * @return array<int, array{m3: float, m3_hoje: float}>
     */
    private static function saidas(string $hoje): array
    {
        $comando = Db::pdo()->prepare(
            "SELECT s.material_id, s.unidade, SUM(s.quantidade) AS quantidade,
                    SUM(CASE WHEN s.saiu_em >= ? THEN s.quantidade ELSE 0 END) AS quantidade_hoje
             FROM (
                SELECT f.material_id, f.unidade, COALESCE(f.quantidade_carregada, f.quantidade_autorizada) AS quantidade, f.fim_carregamento AS saiu_em
                FROM fila_carregamentos f
                WHERE f.origem = 'estoque' AND f.status IN ('aguardando_conferencia', 'concluido')
                UNION ALL
                SELECT om.material_id, f.unidade, om.quantidade, f.fim_carregamento
                FROM ordem_materiais om JOIN fila_carregamentos f ON f.id = om.ordem_id
                WHERE f.origem = 'estoque' AND f.fracionado = 0 AND f.status IN ('aguardando_conferencia', 'concluido')
                UNION ALL
                SELECT material_id, unidade, quantidade, saiu_em FROM estoque_saidas
             ) s
             WHERE s.unidade IN ('t', 'm3')
             GROUP BY s.material_id, s.unidade"
        );
        $comando->execute([$hoje]);
        $saidas = [];
        foreach ($comando->fetchAll() as $linha) {
            $paraM3 = $linha['unidade'] === 't' ? 1 / densidade_brita() : 1.0;
            $id = (int) $linha['material_id'];
            $saidas[$id] ??= ['m3' => 0.0, 'm3_hoje' => 0.0];
            $saidas[$id]['m3'] += (float) $linha['quantidade'] * $paraM3;
            $saidas[$id]['m3_hoje'] += (float) $linha['quantidade_hoje'] * $paraM3;
        }

        return $saidas;
    }

    /** Quantos XMLs dá para ler de uma vez (o servidor aceita até 300 arquivos por envio). */
    public const NOTAS_POR_VEZ = 300;

    /**
     * Lê os XMLs das notas de fora do sistema (campo xmls[] do formulário) e monta a lista para conferir.
     * Cada nota vem com os materiais com estoque que vão baixar, ou com o motivo de não baixar.
     *
     * @return list<array<string, mixed>>
     */
    public static function lerNotas(array $arquivos): array
    {
        $nomes = (array) ($arquivos['name'] ?? []);
        if ($nomes === [] || (int) (((array) ($arquivos['error'] ?? []))[0] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Escolha os arquivos XML das notas.');
        }
        if (count($nomes) > self::NOTAS_POR_VEZ) {
            throw new InvalidArgumentException('Escolha até ' . self::NOTAS_POR_VEZ . ' notas por vez.');
        }
        $todos = Cadastro::opcoes('materiais', null);
        $comEstoque = array_column(self::materiais(), 'nome', 'id');
        $jaBaixadas = Db::pdo()->prepare('SELECT COUNT(*) FROM estoque_saidas WHERE nf_chave = ?');
        $noSistema = Db::pdo()->prepare("SELECT ordem FROM fila_carregamentos WHERE nf_chave = ? AND status <> 'cancelado' LIMIT 1");
        $lidas = [];
        $chaves = [];
        foreach ($nomes as $i => $nome) {
            $linha = ['arquivo' => mb_substr((string) $nome, 0, 80, 'UTF-8'), 'nf' => null, 'chave' => null, 'cliente' => null, 'saiu_em' => null, 'itens' => [], 'motivo' => null];
            $tmp = (string) ($arquivos['tmp_name'][$i] ?? '');
            $erro = (int) ($arquivos['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            $conteudo = $erro === UPLOAD_ERR_OK && $tmp !== '' && is_uploaded_file($tmp) && (int) ($arquivos['size'][$i] ?? 0) <= NotaFiscal::TAMANHO_MAXIMO
                ? (string) file_get_contents($tmp)
                : '';
            try {
                if (!str_starts_with(ltrim(substr($conteudo, 0, 2048), "\xEF\xBB\xBF \t\r\n"), '<')) {
                    throw new InvalidArgumentException('não é o XML de uma nota (ou passou de 5 MB)');
                }
                $nota = NotaFiscal::lerXml($conteudo);
                $linha['nf'] = $nota['nf'];
                $linha['chave'] = $nota['chave'];
                $linha['cliente'] = $nota['cliente'];
                $linha['saiu_em'] = $nota['emitida_em'] ?? (!empty($nota['data_emissao']) ? $nota['data_emissao'] . ' 12:00:00' : null);
                if ($nota['chave'] === null) {
                    throw new InvalidArgumentException('o XML não tem a chave da nota');
                }
                if (isset($chaves[$nota['chave']])) {
                    throw new InvalidArgumentException('nota repetida nesta lista');
                }
                $chaves[$nota['chave']] = true;
                $jaBaixadas->execute([$nota['chave']]);
                if ((int) $jaBaixadas->fetchColumn() > 0) {
                    throw new InvalidArgumentException('essa nota já foi baixada do estoque');
                }
                $noSistema->execute([$nota['chave']]);
                if (($ordem = $noSistema->fetchColumn()) !== false) {
                    throw new InvalidArgumentException('essa nota já está no sistema (' . $ordem . '); a carga dela é que baixa, se saiu do Estoque');
                }
                if (!in_array($nota['unidade'], ['t', 'm3'], true)) {
                    throw new InvalidArgumentException('a unidade da nota (' . ($nota['unidade_nota'] ?? '?') . ') não é tonelada nem m³');
                }
                $semEstoque = [];
                foreach (array_merge([['material' => $nota['material'], 'quantidade' => $nota['quantidade']]], $nota['outros_materiais']) as $item) {
                    $id = NotaFiscal::materialDoCadastro($item['material'], $todos);
                    if ($id === null || !isset($comEstoque[$id]) || (float) $item['quantidade'] <= 0) {
                        $semEstoque[] = (string) $item['material'];
                        continue;
                    }
                    $linha['itens'][] = ['material_id' => $id, 'nome' => $comEstoque[$id], 'quantidade' => (float) $item['quantidade'], 'unidade' => $nota['unidade']];
                }
                if ($linha['itens'] === []) {
                    throw new InvalidArgumentException('material sem estoque (' . implode(', ', $semEstoque) . ')');
                }
            } catch (InvalidArgumentException $e) {
                $linha['itens'] = [];
                $linha['motivo'] = $e->getMessage();
            }
            $lidas[] = $linha;
        }

        return $lidas;
    }

    /**
     * Baixa do estoque as notas conferidas (as que não têm motivo). A mesma nota não baixa duas vezes.
     *
     * @param list<array<string, mixed>> $lidas de lerNotas()
     * @return int quantas notas baixaram
     */
    public static function baixarNotas(array $lidas, string $usuario): int
    {
        $inserir = Db::pdo()->prepare(
            'INSERT IGNORE INTO estoque_saidas (material_id, quantidade, unidade, nf, nf_chave, cliente, saiu_em, usuario)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $baixadas = 0;
        foreach ($lidas as $nota) {
            $entrou = false;
            foreach ((array) ($nota['itens'] ?? []) as $item) {
                $inserir->execute([
                    (int) $item['material_id'],
                    number_format((float) $item['quantidade'], 2, '.', ''),
                    $item['unidade'],
                    $nota['nf'],
                    $nota['chave'],
                    $nota['cliente'] !== null ? mb_substr((string) $nota['cliente'], 0, 160, 'UTF-8') : null,
                    $nota['saiu_em'] ?? agora_sql(),
                    $usuario,
                ]);
                $entrou = $entrou || $inserir->rowCount() === 1;
            }
            $baixadas += $entrou ? 1 : 0;
        }

        return $baixadas;
    }

    /** As últimas saídas por nota de fora, com o material e o volume. */
    public static function notasBaixadas(int $limite = 40): array
    {
        $comando = Db::pdo()->query(
            'SELECT s.*, m.material AS material_nome FROM estoque_saidas s JOIN materiais m ON m.id = s.material_id
             ORDER BY s.criado_em DESC, s.id DESC LIMIT ' . max(1, $limite)
        );

        return array_map(static function (array $linha): array {
            $linha['m3'] = round((float) $linha['quantidade'] / ($linha['unidade'] === 't' ? densidade_brita() : 1.0), 2);

            return $linha;
        }, $comando->fetchAll());
    }

    public static function apagarNota(int $id): void
    {
        Db::pdo()->prepare('DELETE FROM estoque_saidas WHERE id = ?')->execute([$id]);
    }

    /** Materiais que o operador pode escolher ao lançar. */
    public static function materiais(?int $incluirId = null): array
    {
        $comando = Db::pdo()->prepare(
            'SELECT id, material AS nome FROM materiais WHERE (estoque = 1 AND ativo = 1) OR id = ? ORDER BY material'
        );
        $comando->execute([$incluirId ?? 0]);

        return $comando->fetchAll();
    }

    public static function recentes(int $limite = 40): array
    {
        $comando = Db::pdo()->prepare(
            self::sqlBase() . ' ORDER BY e.colocado_em DESC, e.id DESC LIMIT ' . max(1, $limite)
        );
        $comando->execute();

        return array_map([self::class, 'comVolume'], $comando->fetchAll());
    }

    public static function buscar(int $id): ?array
    {
        $comando = Db::pdo()->prepare(self::sqlBase() . ' WHERE e.id = ? LIMIT 1');
        $comando->execute([$id]);
        $linha = $comando->fetch();

        return $linha ? self::comVolume($linha) : null;
    }

    /**
     * Lança as conchas na pilha. O operador lança com a pá do turno e na hora;
     * o administrativo escolhe a pá e pode lançar com data passada (o saldo da planilha, por exemplo).
     */
    public static function lancar(array $post, ?array $paDoTurno, string $usuario, bool $admin): int
    {
        $materialId = self::lerMaterial($post, null);
        $conchas = self::lerConchas($post);
        $paId = $admin ? (int) ($post['pa_carregadeira_id'] ?? 0) : (int) ($paDoTurno['id'] ?? 0);
        if ($paId <= 0) {
            throw new InvalidArgumentException($admin ? 'Escolha a pá carregadeira.' : 'Escolha a pá carregadeira do turno antes de lançar no estoque.');
        }
        $pa = self::pa($paId);
        $quando = $admin ? self::lerQuando($post) : agora_sql();
        $observacoes = limpar_texto((string) ($post['observacoes'] ?? ''), 200, false, 'A observação');

        Db::pdo()->prepare(
            'INSERT INTO estoque_entradas (material_id, pa_carregadeira_id, conchas, concha_m3, colocado_em, usuario, observacoes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$materialId, $paId, $conchas, $pa['concha_m3'], $quando, $usuario, $observacoes]);

        return (int) Db::pdo()->lastInsertId();
    }

    /** Correção do administrativo. A concha gravada no lançamento continua a mesma. */
    public static function corrigir(int $id, array $post): void
    {
        $atual = self::buscar($id);
        if ($atual === null) {
            throw new InvalidArgumentException('Lançamento não encontrado.');
        }
        Db::pdo()->prepare(
            'UPDATE estoque_entradas SET material_id = ?, conchas = ?, colocado_em = ?, observacoes = ? WHERE id = ?'
        )->execute([
            self::lerMaterial($post, (int) $atual['material_id']),
            self::lerConchas($post),
            self::lerQuando($post),
            limpar_texto((string) ($post['observacoes'] ?? ''), 200, false, 'A observação'),
            $id,
        ]);
    }

    public static function apagar(int $id): void
    {
        Db::pdo()->prepare('DELETE FROM estoque_entradas WHERE id = ?')->execute([$id]);
    }

    /**
     * A planilha que o estoque substituiu (conchas da pá 656, de 3,3 m³), lançada uma vez, dia por dia.
     * Só entra num estoque ainda vazio, com a pá 656, a Brita 01 e o Pedrisco achados no cadastro, e uma vez só:
     * a marca fica no banco (schema_versao id 2), então zerar o estoque depois não traz a planilha de volta.
     *
     * @return string o que aconteceu, para o teste
     */
    public static function importarPlanilha(PDO $pdo): string
    {
        // [dia, conchas de Brita 01, conchas de Pedrisco]; a primeira linha é o acumulado até 05/10.
        $linhas = [
            ['2026-10-05', 310, 170], ['2026-10-06', 0, 30], ['2026-10-07', 30, 0], ['2026-10-09', 60, 25],
            ['2026-10-10', 35, 20], ['2026-10-13', 40, 50], ['2026-10-14', 40, 20], ['2026-10-15', 50, 0],
            ['2026-10-19', 40, 0], ['2026-10-21', 35, 35],
        ];
        $marcar = fn () => $pdo->exec("INSERT IGNORE INTO schema_versao (id, hash, atualizado_em) VALUES (2, SHA2('planilha_estoque', 256), NOW())");
        if ((int) $pdo->query('SELECT COUNT(*) FROM schema_versao WHERE id = 2')->fetchColumn() > 0) {
            return 'a planilha já foi tratada';
        }
        if ((int) $pdo->query('SELECT COUNT(*) FROM estoque_entradas')->fetchColumn() > 0) {
            $marcar();

            return 'o estoque já tem lançamentos';
        }
        $pas = $pdo->query("SELECT id FROM pas_carregadeiras WHERE maquina LIKE '%656%'")->fetchAll();
        $brita = [];
        $pedrisco = [];
        foreach ($pdo->query('SELECT id, material FROM materiais')->fetchAll() as $material) {
            $nome = NotaFiscal::normalizar((string) $material['material']);
            $nome = str_replace(' ', '', $nome);
            if (in_array($nome, ['brita01', 'brita1'], true)) {
                $brita[] = (int) $material['id'];
            } elseif (str_starts_with($nome, 'pedrisco')) {
                $pedrisco[] = (int) $material['id'];
            }
        }
        if (count($pas) !== 1 || count($brita) !== 1 || count($pedrisco) !== 1) {
            return 'pá 656, Brita 01 ou Pedrisco não achados (ou repetidos) no cadastro';
        }
        $paId = (int) $pas[0]['id'];

        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE pas_carregadeiras SET concha_m3 = 3.30 WHERE id = ? AND concha_m3 IS NULL')->execute([$paId]);
            $pdo->prepare('UPDATE materiais SET estoque = 1 WHERE id IN (?, ?)')->execute([$brita[0], $pedrisco[0]]);
            $inserir = $pdo->prepare(
                "INSERT INTO estoque_entradas (material_id, pa_carregadeira_id, conchas, concha_m3, colocado_em, usuario, observacoes)
                 VALUES (?, ?, ?, 3.30, ?, 'Planilha', ?)"
            );
            foreach ($linhas as $i => [$dia, $conchasBrita, $conchasPedrisco]) {
                $nota = $i === 0 ? 'Planilha: acumulado até 05/10' : 'Planilha';
                foreach ([[$brita[0], $conchasBrita], [$pedrisco[0], $conchasPedrisco]] as [$materialId, $conchas]) {
                    if ($conchas > 0) {
                        $inserir->execute([$materialId, $paId, $conchas, $dia . ' 18:00:00', $nota]);
                    }
                }
            }
            $marcar();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return 'importada';
    }

    public static function toneladas(string|float|int $m3): float
    {
        return round((float) $m3 * densidade_brita(), 2);
    }

    private static function sqlBase(): string
    {
        return 'SELECT e.*, m.material AS material_nome, p.maquina AS pa_nome
                FROM estoque_entradas e
                JOIN materiais m ON m.id = e.material_id
                JOIN pas_carregadeiras p ON p.id = e.pa_carregadeira_id';
    }

    private static function comVolume(array $linha): array
    {
        $linha['m3'] = round((int) $linha['conchas'] * (float) $linha['concha_m3'], 2);
        $linha['t'] = self::toneladas($linha['m3']);

        return $linha;
    }

    private static function lerMaterial(array $post, ?int $atual): int
    {
        $id = (int) ($post['material_id'] ?? 0);
        foreach (self::materiais($atual) as $material) {
            if ((int) $material['id'] === $id) {
                return $id;
            }
        }
        throw new InvalidArgumentException('Escolha o material da pilha.');
    }

    private static function lerConchas(array $post): int
    {
        $bruto = trim((string) ($post['conchas'] ?? ''));
        if (!preg_match('/^\d{1,4}$/', $bruto) || (int) $bruto < 1 || (int) $bruto > self::CONCHAS_MAXIMO) {
            throw new InvalidArgumentException('Informe quantas conchas foram colocadas, de 1 a ' . self::CONCHAS_MAXIMO . '.');
        }

        return (int) $bruto;
    }

    private static function pa(int $id): array
    {
        $pa = Cadastro::buscar('pas', $id);
        if ($pa === null || (int) $pa['ativo'] !== 1) {
            throw new InvalidArgumentException('Escolha uma pá carregadeira ativa.');
        }
        if ($pa['concha_m3'] === null || (float) $pa['concha_m3'] <= 0) {
            throw new InvalidArgumentException('A concha da ' . $pa['nome'] . ' não está cadastrada. Avise o administrativo.');
        }

        return $pa;
    }

    private static function lerQuando(array $post): string
    {
        $quando = parse_data_hora((string) ($post['colocado_em'] ?? ''));
        // Uma folga de alguns minutos para o relógio do tablet adiantado.
        if (strtotime($quando) > time() + 300) {
            throw new InvalidArgumentException('A data do lançamento não pode ficar no futuro.');
        }

        return $quando;
    }
}
