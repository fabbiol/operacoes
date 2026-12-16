<?php

declare(strict_types=1);

final class Operacoes
{
    // Materiais numa mesma carga (o primeiro e mais 4 em ordem_materiais). Para mais, uma nota por vez.
    public const MAX_MATERIAIS = 5;
    // Formas de pagamento numa mesma nota (Pix + cartão...), cada uma com o seu valor.
    public const MAX_FORMAS = 4;

    public static function contagens(): array
    {
        $totais = array_fill_keys(array_keys(status_lista()), 0);
        foreach (Db::pdo()->query('SELECT status, COUNT(*) AS total FROM fila_carregamentos GROUP BY status') as $linha) {
            $totais[(string) $linha['status']] = (int) $linha['total'];
        }

        return $totais;
    }

    public static function listar(string $situacao, string $busca): array
    {
        $sql = self::sqlBase() . ' WHERE 1 = 1';
        $params = [];
        if ($situacao === '' || $situacao === 'abertas') {
            // O saldo do fracionado espera o cliente voltar (às vezes dias): fica na aba própria.
            $sql .= " AND f.status NOT IN ('concluido', 'cancelado', 'saldo')";
        } elseif ($situacao !== 'todas') {
            if (!isset(status_lista()[$situacao])) {
                throw new InvalidArgumentException('Situação inválida.');
            }
            $sql .= ' AND f.status = ?';
            $params[] = $situacao;
        }

        $termo = trim($busca);
        if ($termo !== '') {
            $like = '%' . self::escaparLike($termo) . '%';
            $sql .= ' AND (f.ordem LIKE ? OR f.cliente LIKE ? OR f.pedido LIKE ? OR f.nf LIKE ? OR p.maquina LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql .= " ORDER BY FIELD(f.status, 'aguardando_conferencia', 'aguardando_autorizacao', 'carregando', 'liberado', 'saldo', 'concluido', 'cancelado'), f.data DESC, f.id DESC LIMIT 300";
        $comando = Db::pdo()->prepare($sql);
        $comando->execute($params);

        return $comando->fetchAll();
    }

    public static function patio(): array
    {
        // Pela hora da liberação: a viagem do fracionado liberada agora entra no fim da fila, não no começo.
        $sql = self::sqlBase() . " WHERE f.status IN ('liberado', 'carregando')
            ORDER BY FIELD(f.status, 'carregando', 'liberado'), COALESCE(f.autorizado_em, f.data) ASC, f.id ASC";

        return Db::pdo()->query($sql)->fetchAll();
    }

    /** Cargas que estavam liberadas e foram canceladas nas últimas 12 horas (para avisar o tablet do pátio). */
    /** Viagens do fracionado que voltaram para Saldo a buscar nas últimas horas (saíram da fila sem ser canceladas). */
    public static function retiradasRecentes(): array
    {
        $sql = self::sqlBase() . " WHERE f.status = 'saldo' AND f.ordem_principal_id IS NOT NULL AND f.atualizado_em >= ?
            ORDER BY f.atualizado_em DESC, f.id DESC
            LIMIT 30";
        $comando = Db::pdo()->prepare($sql);
        $comando->execute([date('Y-m-d H:i:s', time() - 12 * 3600)]);

        return $comando->fetchAll();
    }

    public static function canceladasRecentes(): array
    {
        $sql = self::sqlBase() . " WHERE f.status = 'cancelado' AND f.autorizado_em IS NOT NULL AND f.atualizado_em >= ?
            ORDER BY f.atualizado_em DESC, f.id DESC
            LIMIT 30";
        $comando = Db::pdo()->prepare($sql);
        $comando->execute([date('Y-m-d H:i:s', time() - 12 * 3600)]);

        return $comando->fetchAll();
    }

    public static function enviadasHoje(): array
    {
        $sql = self::sqlBase() . " WHERE f.status IN ('aguardando_conferencia', 'concluido')
            AND f.fim_carregamento >= ?
            ORDER BY f.fim_carregamento DESC
            LIMIT 20";
        $comando = Db::pdo()->prepare($sql);
        $comando->execute([date('Y-m-d 00:00:00')]);

        return $comando->fetchAll();
    }

    public static function tempos(array $ordem): array
    {
        $fila = segundos_entre($ordem['autorizado_em'] ?? null, $ordem['inicio_carregamento'] ?? null);
        $carga = segundos_entre($ordem['inicio_carregamento'] ?? null, $ordem['fim_carregamento'] ?? null);
        $ciclo = segundos_entre($ordem['autorizado_em'] ?? $ordem['inicio_carregamento'] ?? null, $ordem['fim_carregamento'] ?? null);

        return [
            'fila' => $fila,
            'carga' => $carga,
            'ciclo' => $ciclo,
        ];
    }

    public static function resumo(string $dia, ?string $somenteOperador = null): array
    {
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dia);
        $erros = DateTimeImmutable::getLastErrors();
        if (!$data || ($erros['warning_count'] ?? 0) > 0 || ($erros['error_count'] ?? 0) > 0) {
            throw new InvalidArgumentException('Data inválida.');
        }

        $sql = self::sqlBase() . " WHERE f.status IN ('aguardando_conferencia', 'concluido')
            AND f.fim_carregamento >= ? AND f.fim_carregamento <= ?";
        $params = [$dia . ' 00:00:00', $dia . ' 23:59:59'];
        if ($somenteOperador !== null && $somenteOperador !== '') {
            $sql .= ' AND f.operador = ?';
            $params[] = $somenteOperador;
        }
        $comando = Db::pdo()->prepare($sql . ' ORDER BY f.fim_carregamento DESC, f.id DESC');
        $comando->execute($params);

        $linhas = [];
        foreach ($comando->fetchAll() as $ordem) {
            $linhas[] = $ordem + ['tempos' => self::tempos($ordem)];
        }

        return [
            'dia' => $dia,
            'maquina' => [
                'medias' => self::mediasDe($linhas),
                'total' => count($linhas),
                'grupos' => self::agrupar($linhas, 'pa_nome', 'Sem pá'),
            ],
            'operador' => [
                'medias' => self::mediasDe($linhas),
                'total' => count($linhas),
                'grupos' => self::agrupar($linhas, 'operador', 'Sem identificação'),
            ],
        ];
    }

    public static function concluidosDo(string $operador, string $desde): array
    {
        $comando = Db::pdo()->prepare(
            self::sqlBase() . " WHERE f.operador = ?
                AND f.status IN ('aguardando_conferencia', 'concluido')
                AND f.fim_carregamento >= ?
             ORDER BY f.fim_carregamento DESC, f.id DESC"
        );
        $comando->execute([$operador, $desde]);
        $linhas = [];
        foreach ($comando->fetchAll() as $ordem) {
            $linhas[] = $ordem + ['tempos' => self::tempos($ordem)];
        }

        return $linhas;
    }

    public static function buscar(int $id): ?array
    {
        $sql = self::sqlBase() . ' WHERE f.id = ? LIMIT 1';
        $comando = Db::pdo()->prepare($sql);
        $comando->execute([$id]);
        $linha = $comando->fetch();

        return $linha ?: null;
    }

    public static function exigir(int $id): array
    {
        $ordem = self::buscar($id);
        if ($ordem === null) {
            throw new InvalidArgumentException('Ordem não encontrada.');
        }

        return $ordem;
    }

    public static function pasEmUso(int $excetoOrdemId = 0): array
    {
        $comando = Db::pdo()->prepare(
            "SELECT pa_carregadeira_id, ordem FROM fila_carregamentos
             WHERE status = 'carregando' AND pa_carregadeira_id IS NOT NULL AND id <> ?"
        );
        $comando->execute([$excetoOrdemId]);
        $mapa = [];
        foreach ($comando->fetchAll() as $linha) {
            $mapa[(int) $linha['pa_carregadeira_id']] = (string) $linha['ordem'];
        }

        return $mapa;
    }

    public static function operadorEmCarga(string $operador): bool
    {
        return self::paEmOperacao($operador) !== null;
    }

    /** Ordem que o operador está carregando no pátio, se houver. */
    public static function ordemDoOperador(string $operador, int $excetoOrdemId = 0): ?string
    {
        $comando = Db::pdo()->prepare(
            "SELECT ordem FROM fila_carregamentos
             WHERE status = 'carregando' AND operador = ? AND id <> ?
             ORDER BY inicio_carregamento DESC, id DESC
             LIMIT 1"
        );
        $comando->execute([$operador, $excetoOrdemId]);
        $ordem = $comando->fetchColumn();

        return $ordem === false ? null : (string) $ordem;
    }

    public static function paEmOperacao(string $operador): ?array
    {
        $comando = Db::pdo()->prepare(
            "SELECT p.id AS pa_id, p.maquina AS pa_nome, p.foto AS pa_foto,
                    r.id AS retro_id, r.maquina AS retro_nome, r.foto AS retro_foto
             FROM fila_carregamentos f
             LEFT JOIN pas_carregadeiras p ON p.id = f.pa_carregadeira_id
             LEFT JOIN retroescavadeiras r ON r.id = f.retroescavadeira_id
             WHERE f.status = 'carregando' AND f.operador = ?
               AND (f.pa_carregadeira_id IS NOT NULL OR f.retroescavadeira_id IS NOT NULL)
             ORDER BY f.inicio_carregamento DESC, f.id DESC
             LIMIT 1"
        );
        $comando->execute([$operador]);
        $linha = $comando->fetch();
        if (!$linha) {
            return null;
        }
        if ((int) ($linha['pa_id'] ?? 0) > 0) {
            $id = (int) $linha['pa_id'];

            return [
                'tipo' => 'pa',
                'id' => $id,
                'nome' => (string) $linha['pa_nome'],
                'foto' => !empty($linha['pa_foto']) ? url('cadastros/pas/' . $id . '/foto') : null,
            ];
        }

        $id = (int) $linha['retro_id'];

        return [
            'tipo' => 'retro',
            'id' => $id,
            'nome' => (string) $linha['retro_nome'],
            'foto' => !empty($linha['retro_foto']) ? url('cadastros/retros/' . $id . '/foto') : null,
        ];
    }

    public static function criar(array $post, string $responsavel): int
    {
        $dados = self::lerOrdem($post);
        if ($dados['nf_chave'] !== null) {
            $repetida = self::ordemComNota($dados['nf_chave'], null);
            if ($repetida !== null) {
                throw new InvalidArgumentException('Essa nota fiscal já foi lançada no carregamento ' . $repetida['ordem'] . '.');
            }
        }
        $liberar = isset($post['liberar']);
        if ($liberar && $dados['nf_pagamento'] === null) {
            throw new InvalidArgumentException('Escolha a forma de pagamento da nota antes de liberar.');
        }
        $pdo = Db::pdo();

        for ($tentativa = 0; $tentativa < 5; $tentativa++) {
            $pdo->beginTransaction();
            try {
                $ultimo = $pdo->query(
                    "SELECT COALESCE(MAX(CAST(SUBSTRING(ordem, 5) AS UNSIGNED)), 0) FROM fila_carregamentos"
                )->fetchColumn();
                $ordem = sprintf('CAR-%03d', ((int) $ultimo) + 1);
                $comando = $pdo->prepare(
                    'INSERT INTO fila_carregamentos (
                        ordem, data, cliente, pedido, nf, nf_emitida_em, nf_emitida_data, nf_chave, nf_valor, nf_pagamento, nf_documento, nf_previsto, material_id, quantidade_autorizada, unidade,
                        fracionado, observacoes, status, autorizado_por, autorizado_em
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $status = $liberar ? 'liberado' : 'aguardando_autorizacao';
                $comando->execute([
                    $ordem,
                    $dados['data'],
                    $dados['cliente'],
                    $dados['pedido'],
                    $dados['nf'],
                    $dados['nf_emitida_em'],
                    $dados['nf_emitida_data'],
                    $dados['nf_chave'],
                    $dados['nf_valor'],
                    $dados['nf_pagamento'],
                    $dados['nf_documento'],
                    $dados['nf_previsto'],
                    $dados['material_id'],
                    $dados['quantidade_autorizada'],
                    $dados['unidade'],
                    $dados['fracionado'],
                    $dados['observacoes'],
                    $status,
                    $liberar ? $responsavel : null,
                    $liberar ? agora_sql() : null,
                ]);
                $id = (int) $pdo->lastInsertId();
                self::gravarOutros($id, $dados['outros']);
                self::gravarPagamentos($id, $dados['pagamentos']);
                $pdo->commit();

                return $id;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062 && $tentativa < 4) {
                    continue;
                }
                throw $e;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        throw new RuntimeException('Não foi possível gerar o número da ordem.');
    }

    public static function atualizar(int $id, array $post): void
    {
        $ordem = self::exigir($id);
        if (in_array($ordem['status'], ['concluido', 'cancelado'], true)) {
            throw new InvalidArgumentException('Essa ordem está encerrada e não pode ser alterada.');
        }

        $observacoes = limpar_longo((string) ($post['observacoes'] ?? ''), 4000);
        if (in_array($ordem['status'], ['carregando', 'aguardando_conferencia'], true)) {
            // O formulário foi aberto com a ordem ainda liberada e a pá começou a carregar antes do Salvar:
            // a carga não muda mais. Avisa em vez de guardar só a observação e dizer "Ordem atualizada".
            if (array_key_exists('cliente', $post) && self::mudouACarga($ordem, $post)) {
                throw new InvalidArgumentException(
                    'A pá começou a carregar esta ordem antes de você salvar. Nada foi alterado: o cliente, o material e a quantidade continuam como estavam. Fale com o operador se precisar mudar a carga.'
                );
            }
            $comando = Db::pdo()->prepare(
                'UPDATE fila_carregamentos SET observacoes = ? WHERE id = ? AND status = ?'
            );
            $comando->execute([$observacoes, $id, $ordem['status']]);
            self::aindaNaSituacao($id, [$ordem['status']]);

            return;
        }

        $dados = self::lerOrdem($post, $ordem);
        if ($ordem['status'] === 'liberado' && (int) ($ordem['ordem_principal_id'] ?? 0) === 0 && $dados['nf_pagamento'] === null) {
            throw new InvalidArgumentException('Escolha a forma de pagamento da nota: a ordem já está liberada.');
        }
        if ($dados['nf_chave'] !== null) {
            $repetida = self::ordemComNota($dados['nf_chave'], null, self::grupo($ordem));
            if ($repetida !== null) {
                throw new InvalidArgumentException('Essa nota fiscal já foi lançada no carregamento ' . $repetida['ordem'] . '.');
            }
        }
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            // A pá pode começar a carregar no meio: trava a ordem e só grava se ela ainda pode ser editada.
            $trava = $pdo->prepare('SELECT status FROM fila_carregamentos WHERE id = ? FOR UPDATE');
            $trava->execute([$id]);
            if (!in_array($trava->fetchColumn(), ['aguardando_autorizacao', 'liberado', 'saldo'], true)) {
                throw new InvalidArgumentException('Essa ordem mudou de situação. Atualize a tela.');
            }
            self::gravarOrdemEditada($id, $dados, $observacoes);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** @param array<string, mixed> $dados lidos por lerOrdem */
    private static function gravarOrdemEditada(int $id, array $dados, ?string $observacoes): void
    {
        $comando = Db::pdo()->prepare(
            "UPDATE fila_carregamentos
             SET data = ?, cliente = ?, pedido = ?, nf = ?, nf_emitida_em = ?, nf_emitida_data = ?, nf_chave = ?, nf_valor = ?, nf_pagamento = ?, nf_documento = ?, nf_previsto = ?, material_id = ?,
                 quantidade_autorizada = ?, unidade = ?, fracionado = ?, observacoes = ?
             WHERE id = ? AND status IN ('aguardando_autorizacao', 'liberado', 'saldo')"
        );
        $comando->execute([
            $dados['data'],
            $dados['cliente'],
            $dados['pedido'],
            $dados['nf'],
            $dados['nf_emitida_em'],
            $dados['nf_emitida_data'],
            $dados['nf_chave'],
            $dados['nf_valor'],
            $dados['nf_pagamento'],
            $dados['nf_documento'],
            $dados['nf_previsto'],
            $dados['material_id'],
            $dados['quantidade_autorizada'],
            $dados['unidade'],
            $dados['fracionado'],
            $observacoes,
            $id,
        ]);
        self::gravarOutros($id, $dados['outros']);
        self::gravarPagamentos($id, $dados['pagamentos']);
    }

    public static function liberar(int $id, string $responsavel): void
    {
        $ordem = self::exigir($id);
        if (!in_array($ordem['status'], ['aguardando_autorizacao', 'saldo'], true)) {
            throw new InvalidArgumentException('Só dá para liberar uma ordem que ainda aguarda autorização.');
        }
        // A nota pode faltar: venda com empenho, a nota é emitida depois.
        foreach (['cliente', 'pedido', 'material_id', 'quantidade_autorizada'] as $campo) {
            if ($ordem[$campo] === null || $ordem[$campo] === '') {
                throw new InvalidArgumentException('Confira cliente, pedido, material e quantidade antes de liberar.');
            }
        }
        // A forma é da nota: a viagem seguinte do fracionado usa a da primeira.
        if ((int) ($ordem['ordem_principal_id'] ?? 0) === 0 && ($ordem['nf_pagamento'] ?? null) === null) {
            throw new InvalidArgumentException('Escolha a forma de pagamento da nota antes de liberar.');
        }

        $comando = Db::pdo()->prepare(
            "UPDATE fila_carregamentos
             SET status = 'liberado', autorizado_por = ?, autorizado_em = ?
             WHERE id = ? AND status = ?"
        );
        $comando->execute([$responsavel, agora_sql(), $id, $ordem['status']]);
        self::exigirAlteracao($comando);
    }

    /**
     * A nota da venda com empenho, lançada na ficha depois de a carga sair: número, emissão, chave, valor, CNPJ/CPF e o
     * dia previsto do pagamento. Vai para a viagem 1; o número, a emissão, a chave e o CNPJ/CPF também para as outras
     * viagens do fracionado. Devolve o id da viagem 1.
     */
    public static function lancarNota(int $id, array $post): int
    {
        $principal = self::exigir(self::grupo(self::exigir($id)));
        if ($principal['status'] === 'cancelado') {
            throw new InvalidArgumentException('Esta ordem foi cancelada.');
        }
        $nf = (string) limpar_texto((string) ($post['nf'] ?? ''), 60, true, 'o número da nota fiscal');
        $emitidaEm = self::emissaoDaNota($post, null);
        $dataNota = self::dataDaNota($post, null, $emitidaEm);
        if ($dataNota === null) {
            throw new InvalidArgumentException('Informe quando a nota foi emitida.');
        }
        $chave = self::chaveDaNota($post, null);
        $valor = self::valorDaNota($post, null);
        if ($valor === null) {
            throw new InvalidArgumentException('Preencha o valor da nota.');
        }
        $documento = self::documentoDaNota($post, $principal);
        $previsto = self::previstoDaNota($post, $principal, $dataNota);
        $grupo = (int) $principal['id'];
        $repetida = self::ordemComNota($chave, $nf, $grupo);
        if ($repetida !== null) {
            throw new InvalidArgumentException('Essa nota fiscal já foi lançada no carregamento ' . $repetida['ordem'] . '.');
        }

        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            // Dois toques ao mesmo tempo: só o primeiro lança.
            $trava = $pdo->prepare('SELECT nf FROM fila_carregamentos WHERE id = ? FOR UPDATE');
            $trava->execute([$grupo]);
            if (trim((string) $trava->fetchColumn()) !== '') {
                throw new InvalidArgumentException('Esta ordem já tem nota fiscal. Para corrigir, use Corrigir dados.');
            }
            $pdo->prepare("UPDATE fila_carregamentos SET nf = ?, nf_emitida_em = ?, nf_emitida_data = ?, nf_chave = ?, nf_documento = ?
                           WHERE (id = ? OR ordem_principal_id = ?) AND nf = ''")
                ->execute([$nf, $emitidaEm, $dataNota, $chave, $documento, $grupo, $grupo]);
            $pdo->prepare('UPDATE fila_carregamentos SET nf_valor = ?, nf_previsto = ? WHERE id = ?')
                ->execute([$valor, $previsto, $grupo]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $grupo;
    }

    /**
     * Vendas com empenho que ainda esperam a nota fiscal (a carga já pode ter saído), das mais antigas.
     *
     * @return list<array<string, mixed>>
     */
    public static function aguardandoNota(): array
    {
        return Db::pdo()->query(
            "SELECT id, ordem, cliente, pedido, data, status FROM fila_carregamentos
             WHERE nf = '' AND status <> 'cancelado' AND COALESCE(ordem_principal_id, 0) = 0
             ORDER BY data, id"
        )->fetchAll();
    }

    /**
     * Valor da nota depois de lançada, mesmo com o carregamento concluído (nota lançada sem valor, ou valor errado).
     * O valor é da nota toda: numa viagem do fracionado, vai para a viagem 1.
     */
    public static function definirValor(int $id, string $valor): void
    {
        $principal = self::exigir(self::grupo(self::exigir($id)));
        if ($principal['status'] === 'cancelado') {
            throw new InvalidArgumentException('Esta nota foi cancelada e não entra no vendido.');
        }
        if (pagamentos_da_nota($principal) !== []) {
            throw new InvalidArgumentException('Esta nota tem mais de uma forma de pagamento: corrija o valor e as formas na ficha da ordem.');
        }
        $preco = self::valorDaNota(['nf_valor' => $valor], null);
        if ($preco === null) {
            throw new InvalidArgumentException('Informe o valor da nota, como 476,40.');
        }

        $comando = Db::pdo()->prepare("UPDATE fila_carregamentos SET nf_valor = ? WHERE id = ? AND status <> 'cancelado'");
        $comando->execute([$preco, (int) $principal['id']]);
    }

    /** Forma de pagamento corrigida na ficha; como o valor, vai para a viagem 1 da nota. */
    public static function definirPagamento(int $id, string $forma): void
    {
        if (self::pagamentosDaOrdem(self::grupo(self::exigir($id))) !== []) {
            throw new InvalidArgumentException('Esta nota tem mais de uma forma de pagamento: corrija as formas na ficha da ordem.');
        }
        $principal = self::exigir(self::grupo(self::exigir($id)));
        if ($principal['status'] === 'cancelado') {
            throw new InvalidArgumentException('Esta nota foi cancelada e não entra no vendido.');
        }
        $valor = self::pagamentoDaNota(['nf_pagamento' => $forma], null);
        if ($valor === null) {
            throw new InvalidArgumentException('Escolha a forma de pagamento.');
        }
        Db::pdo()->prepare("UPDATE fila_carregamentos SET nf_pagamento = ? WHERE id = ? AND status <> 'cancelado'")
            ->execute([$valor, (int) $principal['id']]);
    }

    /** $origem: 'bica' ou 'estoque' (a pilha; só para material com estoque). */
    public static function iniciar(int $id, int $paId, string $operador, string $origem = 'bica'): void
    {
        Db::comTrava('inicio_carga', static fn () => self::iniciarSemCorrida($id, $paId, $operador, $origem));
    }

    public static function iniciarComRetro(int $id, int $retroId, string $operador, string $origem = 'bica'): void
    {
        Db::comTrava('inicio_carga', static fn () => self::iniciarComRetroSemCorrida($id, $retroId, $operador, $origem));
    }

    /** A origem da carga conferida: estoque só para material marcado com estoque. */
    private static function origem(string $origem, array $ordem): string
    {
        if (!in_array($origem, ['bica', 'estoque'], true)) {
            throw new InvalidArgumentException('Escolha se a carga sai da Bica ou do Estoque.');
        }
        if ($origem === 'estoque' && (int) ($ordem['material_estoque'] ?? 0) !== 1) {
            throw new InvalidArgumentException('Esse material não tem estoque. Inicie na Bica.');
        }

        return $origem;
    }

    private static function iniciarSemCorrida(int $id, int $paId, string $operador, string $origem): void
    {
        $ordem = self::exigir($id);
        if ($ordem['status'] !== 'liberado') {
            throw new InvalidArgumentException('Só dá para iniciar uma ordem que está liberada.');
        }
        $origem = self::origem($origem, $ordem);
        if ($paId < 1) {
            throw new InvalidArgumentException('Selecione a pá carregadeira.');
        }
        $operador = limpar_texto($operador, 120, true, 'o nome do operador');
        if (Lavra::operadorEmCarga($operador)) {
            throw new InvalidArgumentException('Esse operador já está carregando um caminhão na lavra.');
        }
        self::exigirOperadorLivre($operador, $id);
        $pa = Db::pdo()->prepare('SELECT id FROM pas_carregadeiras WHERE id = ? AND ativo = 1');
        $pa->execute([$paId]);
        if (!$pa->fetch()) {
            throw new InvalidArgumentException('Essa pá carregadeira não está disponível.');
        }
        $emUso = self::pasEmUso($id);
        if (isset($emUso[$paId])) {
            throw new InvalidArgumentException('Essa pá já está carregando a ' . $emUso[$paId] . '. Finalize aquela carga antes.');
        }
        Posse::exigirCompativel('pa', $paId, $operador);

        $comando = Db::pdo()->prepare(
            "UPDATE fila_carregamentos
             SET status = 'carregando', pa_carregadeira_id = ?, retroescavadeira_id = NULL, operador = ?, origem = ?, inicio_carregamento = ?
             WHERE id = ? AND status = 'liberado'"
        );
        $comando->execute([$paId, $operador, $origem, agora_sql(), $id]);
        self::exigirAlteracao($comando);
    }

    private static function iniciarComRetroSemCorrida(int $id, int $retroId, string $operador, string $origem): void
    {
        $ordem = self::exigir($id);
        if ($ordem['status'] !== 'liberado') {
            throw new InvalidArgumentException('Só dá para iniciar uma ordem que está liberada.');
        }
        $origem = self::origem($origem, $ordem);
        if ((int) Db::pdo()->query('SELECT COUNT(*) FROM pas_carregadeiras WHERE ativo = 1')->fetchColumn() > 0) {
            throw new InvalidArgumentException('Há uma pá ativa. Use a pá carregadeira para carregar no pátio.');
        }
        if ($retroId < 1) {
            throw new InvalidArgumentException('Selecione a escavadeira hidráulica.');
        }
        $operador = limpar_texto($operador, 120, true, 'o nome do operador');
        if (Lavra::operadorEmCarga($operador)) {
            throw new InvalidArgumentException('Esse operador já está carregando um caminhão na lavra.');
        }
        self::exigirOperadorLivre($operador, $id);
        $retro = Db::pdo()->prepare('SELECT id FROM retroescavadeiras WHERE id = ? AND ativo = 1');
        $retro->execute([$retroId]);
        if (!$retro->fetch()) {
            throw new InvalidArgumentException('Essa escavadeira hidráulica não está disponível.');
        }
        $emUso = Lavra::retrosEmUso();
        if (isset($emUso[$retroId])) {
            throw new InvalidArgumentException('Essa escavadeira já está carregando o ' . $emUso[$retroId] . '.');
        }
        Posse::exigirCompativel('retro', $retroId, $operador);

        $comando = Db::pdo()->prepare(
            "UPDATE fila_carregamentos
             SET status = 'carregando', pa_carregadeira_id = NULL, retroescavadeira_id = ?, operador = ?, origem = ?, inicio_carregamento = ?
             WHERE id = ? AND status = 'liberado'"
        );
        $comando->execute([$retroId, $operador, $origem, agora_sql(), $id]);
        self::exigirAlteracao($comando);
        // A escavadeira foi carregar no pátio: a limpeza da lavra dela termina aqui.
        Lavra::terminarLimpeza($retroId);
    }

    /**
     * Finaliza a carga. No fracionado, o operador informa quanto carregou nesta viagem: o saldo cai, e se ainda
     * sobrar, a próxima viagem fica esperando o cliente voltar ("Saldo a buscar").
     */
    /** $dono: quem pode finalizar (o operador que iniciou); null para o administrativo, que finaliza qualquer carga. */
    public static function finalizar(int $id, string $nota, string $operador, ?string $quantidade = null, ?string $dono = null): void
    {
        $ordem = self::exigir($id);
        if ($ordem['status'] !== 'carregando') {
            throw new InvalidArgumentException('Só dá para finalizar uma ordem que está em carregamento.');
        }
        $iniciou = trim((string) ($ordem['operador'] ?? ''));
        if ($dono !== null && $iniciou !== '' && $iniciou !== $dono) {
            throw new InvalidArgumentException('Esta carga está com ' . $iniciou . '. Só quem iniciou finaliza (ou o administrativo).');
        }
        $carregada = null;
        $porMaterial = self::cadaMaterialNumaViagem($ordem);
        if ((int) ($ordem['fracionado'] ?? 0) === 1) {
            // Cada material numa viagem: o material sai inteiro, o operador não digita nada.
            $carregada = $porMaterial
                ? number_format((float) $ordem['quantidade_autorizada'], 2, '.', '')
                : self::quantidadeDaViagem((string) $quantidade, $ordem);
        }

        $nota = limpar_longo($nota, 1000);
        $observacoes = $ordem['observacoes'];
        if ($nota !== null) {
            $quem = trim((string) ($ordem['operador'] ?? '')) !== '' ? (string) $ordem['operador'] : $operador;
            $linha = '[' . date('d/m/Y H:i') . ' · ' . $quem . '] ' . $nota;
            $observacoes = trim((string) $observacoes . "\n\n" . $linha);
            if (tamanho($observacoes) > 4000) {
                throw new InvalidArgumentException('As observações passaram do limite. Encurte a ocorrência.');
            }
        }

        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $comando = $pdo->prepare(
                "UPDATE fila_carregamentos
                 SET status = 'aguardando_conferencia', fim_carregamento = ?, observacoes = ?, quantidade_carregada = ?
                 WHERE id = ? AND status = 'carregando' AND (? IS NULL OR operador IS NULL OR operador = '' OR operador = ?)"
            );
            $comando->execute([agora_sql(), $observacoes, $carregada, $id, $dono, $dono]);
            self::exigirAlteracao($comando);
            if ($carregada !== null) {
                $resto = round((float) $ordem['quantidade_autorizada'] - (float) $carregada, 2);
                if ($resto > 0) {
                    self::criarProximaViagem($ordem, $resto);
                } elseif ($porMaterial && ($proximo = self::proximoMaterial($ordem)) !== null) {
                    self::criarProximaViagem(['material_id' => $proximo['material_id']] + $ordem, (float) $proximo['quantidade']);
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Nota fracionada com mais de um material: cada material vai inteiro numa viagem, um depois do outro. */
    public static function cadaMaterialNumaViagem(array $ordem): bool
    {
        return (int) ($ordem['fracionado'] ?? 0) === 1 && self::outrosDaOrdem(self::grupo($ordem)) !== [];
    }

    /**
     * O próximo material da nota que ainda não tem viagem, na ordem do formulário; null quando todos já têm.
     * shortcut: com o saldo de um material encerrado, os materiais seguintes não ganham viagem; se a nota tiver
     * 3 materiais ou mais e isso acontecer, lance os que faltam numa ordem nova.
     */
    private static function proximoMaterial(array $ordem): ?array
    {
        $principalId = self::grupo($ordem);
        $busca = Db::pdo()->prepare('SELECT material_id FROM fila_carregamentos WHERE id = ? OR ordem_principal_id = ?');
        $busca->execute([$principalId, $principalId]);
        $comViagem = array_map('intval', $busca->fetchAll(PDO::FETCH_COLUMN));
        foreach (self::outrosDaOrdem($principalId) as $outro) {
            if (!in_array($outro['material_id'], $comViagem, true)) {
                return $outro;
            }
        }

        return null;
    }

    /** Quanto o operador carregou nesta viagem do fracionado: mais que zero e no máximo o saldo. */
    private static function quantidadeDaViagem(string $bruto, array $ordem): string
    {
        $unidade = unidade_rotulo((string) $ordem['unidade']);
        $saldo = formatar_quantidade((string) $ordem['quantidade_autorizada']);
        if (trim($bruto) === '') {
            throw new InvalidArgumentException('Informe quanto foi carregado nesta viagem (saldo da nota: ' . $saldo . ' ' . $unidade . ').');
        }
        try {
            $valor = parse_quantidade($bruto);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('A quantidade carregada precisa ser um número, como 0,50.');
        }
        if ((float) $valor <= 0) {
            throw new InvalidArgumentException('A quantidade carregada precisa ser maior que zero.');
        }
        if ((float) $valor > (float) $ordem['quantidade_autorizada'] + 0.0001) {
            throw new InvalidArgumentException('O saldo desta nota é ' . $saldo . ' ' . $unidade . '. Informe no máximo isso.');
        }

        return number_format((float) $valor, 2, '.', '');
    }

    /** A próxima viagem do fracionado: mesma nota, com o que falta, esperando o cliente voltar. */
    private static function criarProximaViagem(array $ordem, float $resto): int
    {
        $principalId = self::grupo($ordem);
        $principal = $principalId === (int) $ordem['id'] ? $ordem : self::exigir($principalId);
        $viagem = (int) ($ordem['viagem'] ?? 1) + 1;
        $codigo = (string) $principal['ordem'] . '-' . $viagem;
        $nota = '[' . date('d/m/Y H:i') . '] Viagem ' . $viagem . ' do ' . $principal['ordem'] . ': saldo de '
            . formatar_quantidade($resto) . ' ' . unidade_rotulo((string) $ordem['unidade']) . '.';
        Db::pdo()->prepare(
            "INSERT INTO fila_carregamentos (
                ordem, data, cliente, pedido, nf, nf_emitida_em, nf_emitida_data, nf_chave, nf_documento, nf_valor, material_id, quantidade_autorizada, unidade,
                fracionado, ordem_principal_id, viagem, observacoes, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, 1, ?, ?, ?, 'saldo')"
        )->execute([
            $codigo,
            agora_sql(),
            $ordem['cliente'],
            $ordem['pedido'],
            $ordem['nf'],
            $ordem['nf_emitida_em'] ?? null,
            $ordem['nf_emitida_data'] ?? null,
            $ordem['nf_chave'] ?? null,
            $ordem['nf_documento'] ?? null,
            $ordem['material_id'],
            number_format($resto, 2, '.', ''),
            $ordem['unidade'],
            $principalId,
            $viagem,
            $nota,
        ]);

        return (int) Db::pdo()->lastInsertId();
    }

    /** O carregamento a que a linha pertence: no fracionado, a primeira viagem; nos outros, ela mesma. */
    public static function grupo(array $ordem): int
    {
        $principal = (int) ($ordem['ordem_principal_id'] ?? 0);

        return $principal > 0 ? $principal : (int) $ordem['id'];
    }

    /**
     * As viagens de uma nota fracionada, a primeira e as seguintes, com o total, o carregado e o saldo.
     *
     * @return array{viagens: list<array<string, mixed>>, total: float, carregado: float, saldo: float, pendente: ?array<string, mixed>, encerrado: bool}
     */
    public static function viagensDe(int $principalId): array
    {
        $comando = Db::pdo()->prepare(
            self::sqlBase() . ' WHERE f.id = ? OR f.ordem_principal_id = ? ORDER BY f.viagem ASC, f.id ASC'
        );
        $comando->execute([$principalId, $principalId]);
        $viagens = $comando->fetchAll();

        return self::contasDoGrupo($viagens);
    }

    /** @param list<array<string, mixed>> $viagens */
    private static function contasDoGrupo(array $viagens): array
    {
        $total = 0.0;
        $carregado = 0.0;
        $pendente = null;
        $ultima = null;
        foreach ($viagens as $linha) {
            // Os outros materiais entram no total da nota e, na carga que sai inteira, no carregado.
            $outros = array_sum(array_column(outros_materiais($linha), 'quantidade'));
            if ((int) ($linha['ordem_principal_id'] ?? 0) === 0) {
                $total = (float) $linha['quantidade_autorizada'] + array_sum(array_column(outros_materiais($linha, true), 'quantidade'));
            }
            if (in_array($linha['status'], ['aguardando_conferencia', 'concluido'], true)) {
                $carregado += (float) ($linha['quantidade_carregada'] ?? $linha['quantidade_autorizada']) + $outros;
            }
            if (in_array($linha['status'], ['aguardando_autorizacao', 'saldo', 'liberado', 'carregando'], true)) {
                $pendente = $linha;
            }
            $ultima = $linha;
        }
        $saldo = max(0.0, round($total - $carregado, 2));

        return [
            'viagens' => $viagens,
            'total' => $total,
            'carregado' => round($carregado, 2),
            'saldo' => $saldo,
            'pendente' => $pendente,
            // Saldo que ninguém vai buscar: a última viagem foi cancelada e ainda sobrava.
            'encerrado' => $pendente === null && $saldo > 0 && $ultima !== null && $ultima['status'] === 'cancelado',
        ];
    }

    /**
     * Valor das notas emitidas no dia (o "vendido"). Conta cada nota uma vez: a primeira viagem do fracionado
     * guarda o valor; as seguintes não. Conta pelo dia da emissão da nota (hora de emissão ou, no PDF sem hora,
     * a data lida da nota); sem nenhuma das duas, pela data do lançamento.
     *
     * @return array{valor: float, notas: int, sem_valor: int}
     */
    public static function vendas(string $dia): array
    {
        $comando = Db::pdo()->prepare(
            "SELECT COUNT(*) AS notas, COALESCE(SUM(nf_valor), 0) AS valor, SUM(nf_valor IS NULL) AS sem_valor
             FROM fila_carregamentos
             WHERE ordem_principal_id IS NULL AND status <> 'cancelado'
               AND COALESCE(DATE(nf_emitida_em), nf_emitida_data, DATE(data)) = ?"
        );
        $comando->execute([$dia]);
        $linha = $comando->fetch() ?: [];

        // O mesmo vendido, dividido pela forma de pagamento da nota ("sem_forma" nas notas lançadas antes do campo).
        // Nota paga em mais de uma forma: cada parte conta na sua forma.
        $formas = Db::pdo()->prepare(
            "SELECT forma, COALESCE(SUM(valor), 0) AS valor FROM (
                 SELECT COALESCE(f.nf_pagamento, 'sem_forma') AS forma, f.nf_valor AS valor
                 FROM fila_carregamentos f
                 WHERE f.ordem_principal_id IS NULL AND f.status <> 'cancelado'
                   AND COALESCE(DATE(f.nf_emitida_em), f.nf_emitida_data, DATE(f.data)) = ?
                   AND NOT EXISTS (SELECT 1 FROM nota_pagamentos np WHERE np.ordem_id = f.id)
                 UNION ALL
                 SELECT np.forma, np.valor
                 FROM nota_pagamentos np JOIN fila_carregamentos f ON f.id = np.ordem_id
                 WHERE f.ordem_principal_id IS NULL AND f.status <> 'cancelado'
                   AND COALESCE(DATE(f.nf_emitida_em), f.nf_emitida_data, DATE(f.data)) = ?
             ) partes
             GROUP BY forma"
        );
        $formas->execute([$dia, $dia]);
        $porForma = [];
        foreach ($formas->fetchAll() as $forma) {
            $porForma[(string) $forma['forma']] = round((float) $forma['valor'], 2);
        }

        return [
            'valor' => round((float) ($linha['valor'] ?? 0), 2),
            'notas' => (int) ($linha['notas'] ?? 0),
            'sem_valor' => (int) ($linha['sem_valor'] ?? 0),
            'por_forma' => $porForma,
        ];
    }

    /**
     * O que saiu carregado no dia, por unidade (no fracionado, o que o operador informou em cada viagem).
     *
     * @return array{cargas: int, t: float, m3: float, un: float}
     */
    public static function carregadoNoDia(string $dia): array
    {
        $comando = Db::pdo()->prepare(
            "SELECT unidade, COUNT(*) AS cargas,
                    SUM(COALESCE(quantidade_carregada, quantidade_autorizada)
                        + COALESCE((SELECT SUM(om.quantidade) FROM ordem_materiais om WHERE om.ordem_id = f.id AND f.fracionado = 0), 0)) AS total
             FROM fila_carregamentos f
             WHERE status IN ('aguardando_conferencia', 'concluido')
               AND fim_carregamento >= ? AND fim_carregamento <= ?
             GROUP BY unidade"
        );
        $comando->execute([$dia . ' 00:00:00', $dia . ' 23:59:59']);
        $resultado = ['cargas' => 0, 't' => 0.0, 'm3' => 0.0, 'un' => 0.0];
        foreach ($comando->fetchAll() as $linha) {
            $resultado['cargas'] += (int) $linha['cargas'];
            if (isset($resultado[(string) $linha['unidade']])) {
                $resultado[(string) $linha['unidade']] = round((float) $linha['total'], 2);
            }
        }

        return $resultado;
    }

    /**
     * Controle de carga do administrativo: as notas do dia, com o que foi vendido, carregado e o saldo,
     * e as notas de qualquer dia que ainda têm saldo esperando o cliente.
     *
     * @return array{notas: list<array<string, mixed>>, saldos: list<array<string, mixed>>}
     */
    public static function controle(string $dia): array
    {
        $doDia = Db::pdo()->prepare(
            "SELECT id FROM fila_carregamentos
             WHERE ordem_principal_id IS NULL
               AND COALESCE(DATE(nf_emitida_em), nf_emitida_data, DATE(data)) = ?
             ORDER BY COALESCE(nf_emitida_em, data) DESC, id DESC"
        );
        $doDia->execute([$dia]);
        $idsDia = array_map('intval', array_column($doDia->fetchAll(), 'id'));

        $comSaldo = Db::pdo()->query(
            "SELECT DISTINCT ordem_principal_id FROM fila_carregamentos
             WHERE status = 'saldo' AND ordem_principal_id IS NOT NULL
             ORDER BY ordem_principal_id ASC"
        )->fetchAll();
        $idsSaldo = array_map('intval', array_column($comSaldo, 'ordem_principal_id'));

        $grupos = self::grupos(array_values(array_unique(array_merge($idsDia, $idsSaldo))));

        return [
            'notas' => array_values(array_filter(array_map(static fn (int $id) => $grupos[$id] ?? null, $idsDia))),
            'saldos' => array_values(array_filter(array_map(static fn (int $id) => $grupos[$id] ?? null, $idsSaldo))),
        ];
    }

    /**
     * @param list<int> $ids primeiras viagens (ou ordens comuns)
     * @return array<int, array<string, mixed>>
     */
    private static function grupos(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $comando = Db::pdo()->prepare(
            self::sqlBase() . " WHERE f.id IN ($marcas) OR f.ordem_principal_id IN ($marcas) ORDER BY f.viagem ASC, f.id ASC"
        );
        $comando->execute(array_merge($ids, $ids));
        $porGrupo = [];
        foreach ($comando->fetchAll() as $linha) {
            $porGrupo[self::grupo($linha)][] = $linha;
        }
        $grupos = [];
        foreach ($porGrupo as $id => $viagens) {
            $principal = $viagens[0];
            foreach ($viagens as $linha) {
                if ((int) $linha['id'] === $id) {
                    $principal = $linha;
                }
            }
            $grupos[$id] = ['principal' => $principal] + self::contasDoGrupo($viagens);
        }

        return $grupos;
    }

    public static function concluir(int $id): void
    {
        $ordem = self::exigir($id);
        if ($ordem['status'] !== 'aguardando_conferencia') {
            throw new InvalidArgumentException('Só dá para concluir uma ordem que aguarda conferência.');
        }
        $comando = Db::pdo()->prepare(
            "UPDATE fila_carregamentos SET status = 'concluido' WHERE id = ? AND status = 'aguardando_conferencia'"
        );
        $comando->execute([$id]);
        self::exigirAlteracao($comando);
    }

    /** Cancela a ordem. Devolve o aviso do saldo refeito quando era uma viagem do fracionado que já tinha saído. */
    public static function cancelar(int $id, string $motivo, string $responsavel): string
    {
        $ordem = self::exigir($id);
        if (!in_array($ordem['status'], ['aguardando_autorizacao', 'liberado', 'carregando', 'aguardando_conferencia', 'saldo'], true)) {
            throw new InvalidArgumentException('Essa ordem já está encerrada.');
        }
        // A viagem 1 guarda a nota e o valor: cancelar ela com viagens seguintes ainda abertas tiraria a nota
        // do vendido e deixaria o saldo solto. Primeiro encerra o saldo (a viagem que falta).
        if ((int) ($ordem['ordem_principal_id'] ?? 0) === 0) {
            $grupo = self::viagensDe((int) $ordem['id']);
            $pendente = $grupo['pendente'];
            if ($pendente !== null && (int) $pendente['id'] !== (int) $ordem['id']) {
                throw new InvalidArgumentException(
                    'Esta é a viagem 1 da nota fracionada. Para encerrar o saldo, use "Encerrar saldo" na viagem ' . $pendente['ordem'] . '.'
                );
            }
        }
        $motivo = limpar_texto((string) $motivo, 300, false, 'o motivo');
        $linha = '[' . date('d/m/Y H:i') . ' · ' . $responsavel . '] Cancelado.';
        if ($motivo !== null) {
            $linha .= ' ' . $motivo;
        }
        $observacoes = trim((string) $ordem['observacoes'] . "\n\n" . $linha);

        // Viagem seguinte do fracionado que já saiu: o que ela levou volta para o saldo da nota.
        $refazer = (int) ($ordem['ordem_principal_id'] ?? 0) > 0 && $ordem['status'] === 'aguardando_conferencia';
        if ($refazer && self::cadaMaterialNumaViagem($ordem)) {
            throw new InvalidArgumentException('Esta viagem já foi finalizada, e nesta nota cada material vai inteiro numa viagem: ela não pode ser cancelada.');
        }
        $principalId = self::grupo($ordem);
        $jaEncerrado = $refazer && self::viagensDe($principalId)['encerrado'];

        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $comando = $pdo->prepare(
                "UPDATE fila_carregamentos
                 SET status = 'cancelado', observacoes = ?
                 WHERE id = ? AND status = ?"
            );
            $comando->execute([$observacoes, $id, $ordem['status']]);
            self::exigirAlteracao($comando);
            $aviso = $refazer ? self::refazerSaldo($principalId, $ordem, $jaEncerrado, $responsavel) : '';
            $pdo->commit();

            return $aviso;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * O administrativo corrige o que saiu numa viagem já finalizada (o operador digitou errado, ou esqueceram de
     * marcar fracionado e o cliente levou só uma parte). O saldo da nota é refeito: a viagem que falta é criada,
     * ajustada ou encerrada.
     */
    public static function corrigirCarregado(int $id, string $bruto, string $responsavel): string
    {
        $ordem = self::exigir($id);
        if (!in_array($ordem['status'], ['aguardando_conferencia', 'concluido'], true)) {
            throw new InvalidArgumentException('Só dá para corrigir a quantidade de uma viagem que já foi finalizada.');
        }
        if (outros_materiais($ordem) !== []) {
            throw new InvalidArgumentException('Esta carga tem mais de um material e saiu inteira: a correção do carregado vale só para carga de um material.');
        }
        if (self::cadaMaterialNumaViagem($ordem)) {
            throw new InvalidArgumentException('Nesta nota cada material vai inteiro numa viagem: a correção do carregado vale só para nota de um material.');
        }
        try {
            $valor = (float) parse_quantidade($bruto);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('A quantidade carregada precisa ser um número, como 0,50.');
        }
        $unidade = unidade_rotulo((string) $ordem['unidade']);
        if ($valor <= 0) {
            throw new InvalidArgumentException('A quantidade carregada precisa ser maior que zero.');
        }
        if ($valor > (float) $ordem['quantidade_autorizada'] + 0.0001) {
            throw new InvalidArgumentException('Esta viagem tinha ' . formatar_quantidade((string) $ordem['quantidade_autorizada']) . ' ' . $unidade . ' para carregar. Informe no máximo isso.');
        }
        $principalId = self::grupo($ordem);
        $antesGrupo = self::viagensDe($principalId);
        // Esta viagem mais as outras não passam do total da nota.
        $estaViagem = (float) ($ordem['quantidade_carregada'] ?? $ordem['quantidade_autorizada']);
        $outras = round($antesGrupo['carregado'] - $estaViagem, 2);
        if ($antesGrupo['total'] > 0 && $valor > $antesGrupo['total'] - $outras + 0.0001) {
            throw new InvalidArgumentException(
                'A nota tem ' . formatar_quantidade($antesGrupo['total']) . ' ' . $unidade . ' e as outras viagens já levaram '
                . formatar_quantidade($outras) . ' ' . $unidade . '. Nesta viagem cabem no máximo '
                . formatar_quantidade(max(0.0, $antesGrupo['total'] - $outras)) . ' ' . $unidade . '.'
            );
        }
        // Saldo que o administrativo já tinha encerrado (o cliente não vem mais) continua encerrado.
        $jaEncerrado = $antesGrupo['encerrado'];
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $antes = $ordem['quantidade_carregada'] ?? $ordem['quantidade_autorizada'];
            $linha = '[' . date('d/m/Y H:i') . ' · ' . $responsavel . '] Quantidade carregada corrigida: '
                . formatar_quantidade((string) $antes) . ' → ' . formatar_quantidade($valor) . ' ' . $unidade . '.';
            $fracionado = $valor < (float) $ordem['quantidade_autorizada'] - 0.0001 ? 1 : (int) $ordem['fracionado'];
            $pdo->prepare(
                "UPDATE fila_carregamentos
                 SET quantidade_carregada = ?, fracionado = ?, observacoes = ?
                 WHERE id = ? AND status IN ('aguardando_conferencia', 'concluido')"
            )->execute([number_format($valor, 2, '.', ''), $fracionado, trim((string) $ordem['observacoes'] . "\n\n" . $linha), $id]);

            $aviso = 'Quantidade corrigida.' . self::refazerSaldo($principalId, $ordem, $jaEncerrado, $responsavel);
            $pdo->commit();

            return $aviso;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Depois de mudar o que uma viagem levou (corrigida ou cancelada), refaz o saldo da nota: a viagem que falta é
     * ajustada, criada ou encerrada. Roda dentro da transação de quem chamou; devolve o aviso para a tela.
     */
    private static function refazerSaldo(int $principalId, array $ordem, bool $jaEncerrado, string $responsavel): string
    {
        $pdo = Db::pdo();
        $unidade = unidade_rotulo((string) $ordem['unidade']);
        $grupo = self::viagensDe($principalId);
        $pendente = $grupo['pendente'];
        if ($pendente !== null && $pendente['status'] === 'carregando') {
            throw new InvalidArgumentException('A viagem ' . $pendente['ordem'] . ' está carregando agora. Corrija depois que ela for finalizada.');
        }
        $saldo = $grupo['saldo'];
        $aviso = '';
        if ($saldo > 0.0001 && $pendente !== null) {
            // Só enquanto a viagem não começou: se a pá iniciou agora, nada muda (volta tudo).
            $ajuste = $pdo->prepare(
                "UPDATE fila_carregamentos SET quantidade_autorizada = ?
                 WHERE id = ? AND status IN ('saldo', 'liberado', 'aguardando_autorizacao')"
            );
            $ajuste->execute([number_format($saldo, 2, '.', ''), (int) $pendente['id']]);
            if ($ajuste->rowCount() === 0 && abs((float) $pendente['quantidade_autorizada'] - $saldo) > 0.0001) {
                throw new InvalidArgumentException('A viagem ' . $pendente['ordem'] . ' começou a carregar agora. Corrija depois que ela for finalizada.');
            }
            $aviso .= ' A viagem ' . $pendente['ordem'] . ' ficou com o saldo de ' . formatar_quantidade($saldo) . ' ' . $unidade . '.';
        } elseif ($saldo > 0.0001 && $jaEncerrado) {
            $aviso .= ' O saldo desta nota já estava encerrado, então nenhuma viagem nova foi criada.';
        } elseif ($saldo > 0.0001) {
            $ultima = end($grupo['viagens']);
            $ultima = is_array($ultima) ? $ultima : $ordem;
            $novaId = self::criarProximaViagem(['fracionado' => 1] + $ultima, $saldo);
            $nova = self::exigir($novaId);
            $aviso .= ' O saldo de ' . formatar_quantidade($saldo) . ' ' . $unidade . ' virou a viagem ' . $nova['ordem'] . ', em Saldo a buscar.';
        } elseif ($pendente !== null) {
            $fecho = '[' . date('d/m/Y H:i') . ' · ' . $responsavel . '] Encerrada: a nota foi toda carregada (viagem ' . $ordem['ordem'] . ').';
            $encerrar = $pdo->prepare(
                "UPDATE fila_carregamentos
                 SET status = 'cancelado', observacoes = ?
                 WHERE id = ? AND status IN ('saldo', 'liberado', 'aguardando_autorizacao')"
            );
            $encerrar->execute([trim((string) $pendente['observacoes'] . "\n\n" . $fecho), (int) $pendente['id']]);
            if ($encerrar->rowCount() === 0) {
                throw new InvalidArgumentException('A viagem ' . $pendente['ordem'] . ' começou a carregar agora. Corrija depois que ela for finalizada.');
            }
            $aviso .= ' A nota ficou toda carregada, e a viagem ' . $pendente['ordem'] . ' foi encerrada.';
        }

        return $aviso;
    }

    /** A viagem do fracionado foi liberada mas o cliente não veio: volta a esperar, em vez de ser cancelada. */
    public static function voltarParaSaldo(int $id): void
    {
        $ordem = self::exigir($id);
        if ((int) ($ordem['ordem_principal_id'] ?? 0) === 0 || $ordem['status'] !== 'liberado') {
            throw new InvalidArgumentException('Só a viagem de saldo liberada e ainda não carregada volta para Saldo a buscar.');
        }
        $comando = Db::pdo()->prepare(
            "UPDATE fila_carregamentos SET status = 'saldo', autorizado_por = NULL, autorizado_em = NULL WHERE id = ? AND status = 'liberado'"
        );
        $comando->execute([$id]);
        self::exigirAlteracao($comando);
    }

    private static function lerOrdem(array $post, ?array $atual = null): array
    {
        $materialId = (int) ($post['material_id'] ?? 0);
        $unidade = (string) ($post['unidade'] ?? '');
        if (!isset(unidades()[$unidade])) {
            throw new InvalidArgumentException('Selecione a unidade.');
        }

        self::exigirVinculo('materiais', $materialId, 'o material', isset($atual['material_id']) ? (int) $atual['material_id'] : null);
        $outros = self::outrosDoFormulario($post, $materialId, $atual);
        // Fracionado com mais de um material: cada material vai inteiro numa viagem (Operacoes::finalizar).
        $fracionado = self::fracionadoDoFormulario($post, $atual);

        return [
            'data' => parse_data_hora((string) ($post['data'] ?? '')),
            'cliente' => limpar_texto((string) ($post['cliente'] ?? ''), 160, true, 'o cliente'),
            'pedido' => limpar_texto((string) ($post['pedido'] ?? ''), 60, true, 'o pedido'),
            // Venda com empenho ("nota_depois"): a carga sai antes da nota, que é lançada depois na ficha.
            'nf' => (string) limpar_texto((string) ($post['nf'] ?? ''), 60, !isset($post['nota_depois']), 'a nota fiscal'),
            'nf_emitida_em' => $emitidaEm = self::emissaoDaNota($post, $atual),
            'nf_emitida_data' => $dataNota = self::dataDaNota($post, $atual, $emitidaEm),
            'nf_chave' => self::chaveDaNota($post, $atual),
            'nf_valor' => $valorNota = self::valorDaNota($post, $atual),
            'nf_pagamento' => $forma = self::pagamentoDaNota($post, $atual),
            'pagamentos' => self::partesDoPagamento($post, $atual, $forma, $valorNota),
            'nf_documento' => self::documentoDaNota($post, $atual),
            'nf_previsto' => self::previstoDaNota($post, $atual, $dataNota ?? substr(parse_data_hora((string) ($post['data'] ?? '')), 0, 10)),
            'fracionado' => $fracionado,
            'material_id' => $materialId,
            'outros' => $outros,
            'quantidade_autorizada' => parse_quantidade((string) ($post['quantidade_autorizada'] ?? '')),
            'unidade' => $unidade,
            'observacoes' => limpar_longo((string) ($post['observacoes'] ?? ''), 4000),
        ];
    }

    /**
     * Os outros materiais da carga (até MAX_MATERIAIS - 1), das linhas "outros[n][material_id]" e "outros[n][quantidade]".
     * Formulário sem essas linhas (sem "tem_outros"): ficam os que a ordem já tinha.
     *
     * @return list<array{material_id: int, quantidade: string}>
     */
    private static function outrosDoFormulario(array $post, int $principal, ?array $atual): array
    {
        $tinha = $atual !== null ? self::outrosDaOrdem((int) $atual['id']) : [];
        if (!array_key_exists('tem_outros', $post)) {
            return $tinha;
        }
        $outros = [];
        $usados = [$principal => true];
        foreach (is_array($post['outros'] ?? null) ? $post['outros'] : [] as $linha) {
            $materialId = (int) (is_array($linha) ? ($linha['material_id'] ?? 0) : 0);
            $bruto = trim((string) (is_array($linha) ? ($linha['quantidade'] ?? '') : ''));
            if ($materialId === 0 && $bruto === '') {
                continue;
            }
            if ($materialId === 0) {
                throw new InvalidArgumentException('Escolha o material de cada quantidade em "Outros materiais".');
            }
            if ($bruto === '') {
                throw new InvalidArgumentException('Informe a quantidade de cada material em "Outros materiais".');
            }
            if (isset($usados[$materialId])) {
                throw new InvalidArgumentException('O mesmo material aparece duas vezes na carga. Some as quantidades numa linha só.');
            }
            self::exigirVinculo('materiais', $materialId, 'o material', in_array($materialId, array_column($tinha, 'material_id'), true) ? $materialId : null);
            try {
                $quantidade = parse_quantidade($bruto);
            } catch (InvalidArgumentException) {
                throw new InvalidArgumentException('A quantidade de cada material precisa ser um número maior que zero, como 5,00.');
            }
            $outros[] = ['material_id' => $materialId, 'quantidade' => $quantidade];
            $usados[$materialId] = true;
        }
        if (count($outros) > self::MAX_MATERIAIS - 1) {
            throw new InvalidArgumentException('Uma carga pode ter no máximo ' . self::MAX_MATERIAIS . ' materiais. Para mais, faça uma nota por vez.');
        }

        return $outros;
    }

    /** @return list<array{material_id: int, quantidade: string}> */
    public static function outrosDaOrdem(int $id): array
    {
        $busca = Db::pdo()->prepare('SELECT material_id, quantidade FROM ordem_materiais WHERE ordem_id = ? ORDER BY posicao ASC, id ASC');
        $busca->execute([$id]);

        return array_map(static fn (array $linha): array => [
            'material_id' => (int) $linha['material_id'],
            'quantidade' => number_format((float) $linha['quantidade'], 2, '.', ''),
        ], $busca->fetchAll());
    }

    /** @param list<array{material_id: int, quantidade: string}> $outros */
    private static function gravarOutros(int $id, array $outros): void
    {
        $pdo = Db::pdo();
        $pdo->prepare('DELETE FROM ordem_materiais WHERE ordem_id = ?')->execute([$id]);
        $inserir = $pdo->prepare('INSERT INTO ordem_materiais (ordem_id, posicao, material_id, quantidade) VALUES (?, ?, ?, ?)');
        foreach (array_values($outros) as $n => $item) {
            $inserir->execute([$id, $n + 2, $item['material_id'], $item['quantidade']]);
        }
    }

    /** Hora em que a nota foi emitida (opcional). Formulário antigo, sem o campo: fica a que estava. */
    private static function emissaoDaNota(array $post, ?array $atual): ?string
    {
        if (!array_key_exists('nf_emitida_em', $post)) {
            return $atual['nf_emitida_em'] ?? null;
        }
        $bruto = trim((string) $post['nf_emitida_em']);
        if ($bruto === '') {
            return null;
        }
        try {
            return parse_data_hora($bruto);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('Informe a data e a hora em que a nota foi emitida, ou deixe em branco.');
        }
    }

    /**
     * Dia em que a nota foi emitida. Vem da hora de emissão; sem ela, da data lida da nota (o DANFE da Próspera
     * traz só a data). É o dia em que a nota conta no vendido e no Controle de carga.
     */
    private static function dataDaNota(array $post, ?array $atual, ?string $emitidaEm): ?string
    {
        if ($emitidaEm !== null) {
            return substr($emitidaEm, 0, 10);
        }
        if (!array_key_exists('nf_emitida_data', $post)) {
            return $atual['nf_emitida_data'] ?? null;
        }
        $bruto = trim((string) $post['nf_emitida_data']);
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $bruto);

        return $data !== false && $data->format('Y-m-d') === $bruto ? $bruto : null;
    }

    /** O formulário trouxe outra carga (cliente, pedido, nota, material, quantidade ou unidade) do que a ordem tem. */
    private static function mudouACarga(array $ordem, array $post): bool
    {
        foreach (['cliente', 'pedido', 'nf'] as $campo) {
            if (trim((string) ($post[$campo] ?? '')) !== trim((string) $ordem[$campo])) {
                return true;
            }
        }
        if ((int) ($post['material_id'] ?? 0) !== (int) $ordem['material_id'] || (string) ($post['unidade'] ?? '') !== (string) $ordem['unidade']) {
            return true;
        }
        if (array_key_exists('tem_outros', $post)) {
            try {
                if (self::outrosDoFormulario($post, (int) ($post['material_id'] ?? 0), $ordem) != self::outrosDaOrdem((int) $ordem['id'])) {
                    return true;
                }
            } catch (InvalidArgumentException) {
                return true;
            }
        }
        try {
            return abs((float) parse_quantidade((string) ($post['quantidade_autorizada'] ?? '')) - (float) $ordem['quantidade_autorizada']) > 0.0001;
        } catch (InvalidArgumentException) {
            return true;
        }
    }

    /** Valor total da nota, em reais (opcional). Formulário antigo, sem o campo: fica o que estava. */
    private static function valorDaNota(array $post, ?array $atual): ?string
    {
        if (!array_key_exists('nf_valor', $post)) {
            return $atual['nf_valor'] ?? null;
        }
        $bruto = trim(str_replace(['R$', ' ', "\xc2\xa0"], '', (string) $post['nf_valor']));
        if ($bruto === '') {
            return null;
        }

        return self::lerReais($bruto, 'O valor da nota precisa ser um número, como 476,40.');
    }

    /** "1.905,60", "1905,60" ou "1905.60" em "1905.60". */
    private static function lerReais(string $bruto, string $erro): string
    {
        $bruto = trim(str_replace(['R$', ' ', "\xc2\xa0"], '', $bruto));
        if (str_contains($bruto, ',') && str_contains($bruto, '.')) {
            $bruto = str_replace('.', '', $bruto);
        }
        $bruto = str_replace(',', '.', $bruto);
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $bruto)) {
            throw new InvalidArgumentException($erro);
        }

        return number_format((float) $bruto, 2, '.', '');
    }

    /**
     * Nota paga em mais de uma forma: a primeira forma é a de nf_pagamento, com o valor em "pagamentos[0][valor]";
     * as outras vêm em "pagamentos[n][forma]" e "pagamentos[n][valor]". A soma precisa bater com o valor da nota.
     * Sem outra forma preenchida: lista vazia (nota de uma forma só). Formulário sem as linhas: fica o que estava.
     *
     * @return list<array{forma: string, valor: string}>
     */
    private static function partesDoPagamento(array $post, ?array $atual, ?string $forma, ?string $valorNota): array
    {
        if (!array_key_exists('tem_pagamentos', $post)) {
            return $atual !== null ? self::pagamentosDaOrdem((int) $atual['id']) : [];
        }
        $linhas = is_array($post['pagamentos'] ?? null) ? $post['pagamentos'] : [];
        $outras = [];
        for ($n = 1; $n < self::MAX_FORMAS; $n++) {
            $linha = is_array($linhas[$n] ?? null) ? $linhas[$n] : [];
            $outra = trim((string) ($linha['forma'] ?? ''));
            $bruto = trim((string) ($linha['valor'] ?? ''));
            if ($outra === '' && $bruto === '') {
                continue;
            }
            if (!isset(formas_pagamento()[$outra])) {
                throw new InvalidArgumentException('Escolha a forma de cada valor em "Outras formas de pagamento".');
            }
            if ($bruto === '') {
                throw new InvalidArgumentException('Informe quanto foi pago em ' . formas_pagamento()[$outra] . '.');
            }
            $outras[] = ['forma' => $outra, 'valor' => self::lerValorDaForma($bruto, $outra)];
        }
        if ($outras === []) {
            return [];
        }
        if ($forma === null) {
            throw new InvalidArgumentException('Escolha a forma de pagamento da nota (a primeira forma) antes das outras.');
        }
        $primeiro = trim((string) (is_array($linhas[0] ?? null) ? ($linhas[0]['valor'] ?? '') : ''));
        if ($primeiro === '') {
            throw new InvalidArgumentException('Informe quanto foi pago em ' . formas_pagamento()[$forma] . '.');
        }
        $partes = [['forma' => $forma, 'valor' => self::lerValorDaForma($primeiro, $forma)], ...$outras];
        if (count(array_unique(array_column($partes, 'forma'))) !== count($partes)) {
            throw new InvalidArgumentException('A mesma forma de pagamento aparece duas vezes. Some os valores numa linha só.');
        }
        if ($valorNota === null) {
            throw new InvalidArgumentException('Preencha o valor da nota: com mais de uma forma de pagamento, a soma das formas precisa bater com ele.');
        }
        $soma = array_sum(array_map('floatval', array_column($partes, 'valor')));
        if (abs($soma - (float) $valorNota) > 0.004) {
            throw new InvalidArgumentException('A soma das formas de pagamento (R$ ' . formatar_quantidade($soma) . ') não bate com o valor da nota (R$ '
                . formatar_quantidade($valorNota) . '). Confira os valores.');
        }

        return $partes;
    }

    private static function lerValorDaForma(string $bruto, string $forma): string
    {
        $valor = self::lerReais($bruto, 'O valor pago em ' . formas_pagamento()[$forma] . ' precisa ser um número, como 1.000,00.');
        if ((float) $valor <= 0) {
            throw new InvalidArgumentException('O valor pago em ' . formas_pagamento()[$forma] . ' precisa ser maior que zero.');
        }

        return $valor;
    }

    /** @return list<array{forma: string, valor: string}> */
    public static function pagamentosDaOrdem(int $id): array
    {
        $busca = Db::pdo()->prepare('SELECT forma, valor FROM nota_pagamentos WHERE ordem_id = ? ORDER BY posicao ASC, id ASC');
        $busca->execute([$id]);

        return array_map(static fn (array $linha): array => [
            'forma' => (string) $linha['forma'],
            'valor' => number_format((float) $linha['valor'], 2, '.', ''),
        ], $busca->fetchAll());
    }

    /** @param list<array{forma: string, valor: string}> $partes */
    private static function gravarPagamentos(int $id, array $partes): void
    {
        $pdo = Db::pdo();
        $pdo->prepare('DELETE FROM nota_pagamentos WHERE ordem_id = ?')->execute([$id]);
        $inserir = $pdo->prepare('INSERT INTO nota_pagamentos (ordem_id, posicao, forma, valor) VALUES (?, ?, ?, ?)');
        foreach (array_values($partes) as $n => $parte) {
            $inserir->execute([$id, $n + 1, $parte['forma'], $parte['valor']]);
        }
    }

    /**
     * O valor e as formas de pagamento corrigidos na ficha (também depois de a pá carregar): mesmo formulário de
     * "Corrigir dados", só com o valor, a forma e as outras formas.
     */
    public static function corrigirPagamento(int $id, array $post): void
    {
        $principal = self::exigir(self::grupo(self::exigir($id)));
        if ($principal['status'] === 'cancelado') {
            throw new InvalidArgumentException('Esta nota foi cancelada e não entra no vendido.');
        }
        $valor = self::valorDaNota($post, $principal);
        if ($valor === null) {
            throw new InvalidArgumentException('Preencha o valor total da nota.');
        }
        $forma = self::pagamentoDaNota($post, $principal);
        $partes = self::partesDoPagamento($post, $principal, $forma, $valor);
        $previsto = self::previstoDaNota($post, $principal, (string) ($principal['nf_emitida_data'] ?: substr((string) $principal['data'], 0, 10)));
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE fila_carregamentos SET nf_valor = ?, nf_pagamento = ?, nf_previsto = ? WHERE id = ? AND status <> 'cancelado'")
                ->execute([$valor, $forma, $previsto, (int) $principal['id']]);
            self::gravarPagamentos((int) $principal['id'], $partes);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Venda paga depois (prefeitura: transferência em 15 ou 30 dias): o dia em que o pagamento é esperado.
     * Vazio: pago na hora. Não pode ser antes da nota nem mais de um ano depois. Formulário sem o campo: fica o que estava.
     */
    private static function previstoDaNota(array $post, ?array $atual, string $dataNota): ?string
    {
        if (!array_key_exists('nf_previsto', $post)) {
            return $atual['nf_previsto'] ?? null;
        }
        $bruto = trim((string) $post['nf_previsto']);
        if ($bruto === '') {
            return null;
        }
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $bruto);
        if ($data === false || $data->format('Y-m-d') !== $bruto) {
            throw new InvalidArgumentException('Informe o dia previsto do pagamento, como 13/11/2026.');
        }
        if ($bruto < $dataNota) {
            throw new InvalidArgumentException('O pagamento previsto não pode ser antes da data da nota.');
        }
        if ($bruto > (new DateTimeImmutable($dataNota))->modify('+1 year')->format('Y-m-d')) {
            throw new InvalidArgumentException('O pagamento previsto passa de um ano depois da nota. Confira a data.');
        }

        return $bruto;
    }

    /** Forma de pagamento (opcional ao lançar, obrigatória para liberar). Formulário sem o campo: fica a que estava. */
    private static function pagamentoDaNota(array $post, ?array $atual): ?string
    {
        if (!array_key_exists('nf_pagamento', $post)) {
            return $atual['nf_pagamento'] ?? null;
        }
        $forma = trim((string) $post['nf_pagamento']);
        if ($forma === '') {
            return null;
        }
        if (!isset(formas_pagamento()[$forma])) {
            throw new InvalidArgumentException('Escolha a forma de pagamento da lista.');
        }

        return $forma;
    }

    /** CNPJ/CPF do cliente (opcional), guardado só com os números. Formulário sem o campo: fica o que estava. */
    private static function documentoDaNota(array $post, ?array $atual): ?string
    {
        if (!array_key_exists('nf_documento', $post)) {
            return $atual['nf_documento'] ?? null;
        }
        $bruto = trim((string) $post['nf_documento']);
        if ($bruto === '') {
            return null;
        }

        return NotaFiscal::documento($bruto)
            ?? throw new InvalidArgumentException('O CNPJ/CPF do cliente não confere. Confira os números ou deixe em branco.');
    }

    /** Fracionado: marcado no formulário. As viagens seguintes de uma nota fracionada continuam fracionadas. */
    private static function fracionadoDoFormulario(array $post, ?array $atual): int
    {
        if ((int) ($atual['ordem_principal_id'] ?? 0) > 0) {
            return 1;
        }
        if (!isset($post['tem_fracionado'])) {
            return (int) ($atual['fracionado'] ?? 0);
        }

        return isset($post['fracionado']) ? 1 : 0;
    }

    /** Chave de acesso da nota lida (44 números). Vem escondida no formulário; sem ela, fica a que estava. */
    private static function chaveDaNota(array $post, ?array $atual): ?string
    {
        if (!array_key_exists('nf_chave', $post)) {
            return $atual['nf_chave'] ?? null;
        }
        $chave = (string) preg_replace('/\D+/', '', (string) $post['nf_chave']);

        return strlen($chave) === 44 ? $chave : null;
    }

    /**
     * Carregamento (não cancelado) que já usa esta nota: pela chave de acesso ou, sem ela, pelo número.
     * $exceto é o carregamento que está sendo corrigido: ele e as viagens dele (fracionado) não contam.
     *
     * @return array<string, mixed>|null
     */
    public static function ordemComNota(?string $chave, ?string $numero, int $exceto = 0): ?array
    {
        if ($chave !== null && $chave !== '') {
            $busca = Db::pdo()->prepare(
                "SELECT id, ordem, status FROM fila_carregamentos
                 WHERE nf_chave = ? AND status <> 'cancelado' AND id <> ? AND (? = 0 OR COALESCE(ordem_principal_id, 0) <> ?)
                 ORDER BY id DESC LIMIT 1"
            );
            $busca->execute([$chave, $exceto, $exceto, $exceto]);
            $linha = $busca->fetch();
            if ($linha) {
                return $linha;
            }
        }
        $numero = ltrim((string) preg_replace('/\D+/', '', (string) $numero), '0');
        if ($numero === '') {
            return null;
        }
        $busca = Db::pdo()->prepare(
            "SELECT id, ordem, status FROM fila_carregamentos
             WHERE TRIM(LEADING '0' FROM REPLACE(REPLACE(REPLACE(nf, '.', ''), '-', ''), ' ', '')) = ?
               AND status <> 'cancelado' AND id <> ? AND (? = 0 OR COALESCE(ordem_principal_id, 0) <> ?)
             ORDER BY id DESC LIMIT 1"
        );
        $busca->execute([$numero, $exceto, $exceto, $exceto]);
        $linha = $busca->fetch();

        return $linha ?: null;
    }

    private static function exigirVinculo(string $tabela, int $id, string $rotulo, ?int $atual): void
    {
        if (!in_array($tabela, ['materiais', 'pas_carregadeiras'], true)) {
            throw new RuntimeException('Vínculo inválido.');
        }
        if ($id < 1) {
            throw new InvalidArgumentException('Selecione ' . $rotulo . '.');
        }
        $comando = Db::pdo()->prepare("SELECT ativo FROM {$tabela} WHERE id = ?");
        $comando->execute([$id]);
        $linha = $comando->fetch();
        if (!$linha) {
            throw new InvalidArgumentException('Selecione ' . $rotulo . '.');
        }
        if ((int) $linha['ativo'] !== 1 && $id !== $atual) {
            throw new InvalidArgumentException('O cadastro escolhido para ' . $rotulo . ' está inativo.');
        }
    }

    private static function exigirOperadorLivre(string $operador, int $ordemId): void
    {
        $outra = self::ordemDoOperador($operador, $ordemId);
        if ($outra !== null) {
            throw new InvalidArgumentException('Esse operador já está carregando a ' . $outra . '. Finalize aquela carga antes.');
        }
        if (Lavra::abertoDo($operador) !== null) {
            throw new InvalidArgumentException('Esse operador está com uma viagem aberta na lavra. Encerre a viagem antes.');
        }
    }

    private static function exigirAlteracao(PDOStatement $comando): void
    {
        if ($comando->rowCount() < 1) {
            throw new InvalidArgumentException('Essa ordem mudou de situação. Atualize a tela.');
        }
    }

    private static function aindaNaSituacao(int $id, array $esperados): void
    {
        $atual = self::buscar($id);
        if ($atual === null || !in_array($atual['status'], $esperados, true)) {
            throw new InvalidArgumentException('Essa ordem mudou de situação. Atualize a tela.');
        }
    }

    private static function mediasDe(array $linhas): array
    {
        $somas = ['fila' => 0, 'carga' => 0, 'ciclo' => 0];
        $quantidades = $somas;
        foreach ($linhas as $ordem) {
            // Etapa que atravessa a meia-noite (liberada num dia, carregada no outro) é espera da noite: fica fora, como na lavra.
            $fora = [];
            foreach (['fila' => ['autorizado_em', 'inicio_carregamento'], 'carga' => ['inicio_carregamento', 'fim_carregamento']] as $etapa => [$de, $ate]) {
                if (!empty($ordem[$de]) && !empty($ordem[$ate]) && substr((string) $ordem[$de], 0, 10) !== substr((string) $ordem[$ate], 0, 10)) {
                    $fora[$etapa] = true;
                    $fora['ciclo'] = true;
                }
            }
            foreach ($somas as $chave => $valor) {
                $tempo = $ordem['tempos'][$chave] ?? null;
                if ($tempo === null || isset($fora[$chave])) {
                    continue;
                }
                $somas[$chave] += $tempo;
                $quantidades[$chave]++;
            }
        }

        $medias = [];
        foreach ($somas as $chave => $soma) {
            $medias[$chave] = $quantidades[$chave] > 0 ? (int) round($soma / $quantidades[$chave]) : null;
        }

        return $medias;
    }

    private static function agrupar(array $linhas, string $campo, string $vazio): array
    {
        $baldes = [];
        foreach ($linhas as $ordem) {
            $chave = trim((string) ($ordem[$campo] ?? ''));
            if ($chave === '') {
                $chave = $vazio;
            }
            $baldes[$chave][] = $ordem;
        }
        ksort($baldes);

        $grupos = [];
        foreach ($baldes as $titulo => $itens) {
            $grupos[] = [
                'titulo' => $titulo,
                'total' => count($itens),
                'medias' => self::mediasDe($itens),
                'linhas' => $itens,
            ];
        }

        return $grupos;
    }

    private static function sqlBase(): string
    {
        return 'SELECT f.*,
                m.material AS material_nome,
                m.estoque AS material_estoque,
                (SELECT JSON_ARRAYAGG(JSON_OBJECT(\'posicao\', om.posicao, \'quantidade\', om.quantidade, \'material\', m2.material))
                   FROM ordem_materiais om JOIN materiais m2 ON m2.id = om.material_id WHERE om.ordem_id = f.id) AS outros_materiais,
                (SELECT JSON_ARRAYAGG(JSON_OBJECT(\'posicao\', np.posicao, \'forma\', np.forma, \'valor\', np.valor))
                   FROM nota_pagamentos np WHERE np.ordem_id = f.id) AS pagamentos,
                COALESCE(p.maquina, r.maquina) AS pa_nome,
                COALESCE(p.marca, r.marca) AS pa_marca,
                COALESCE(p.modelo, r.modelo) AS pa_modelo,
                COALESCE(p.ano, r.ano) AS pa_ano,
                COALESCE(p.foto, r.foto) AS pa_foto,
                r.foto AS retro_foto,
                u.id AS pessoa_id, u.foto AS pessoa_foto
            FROM fila_carregamentos f
            JOIN materiais m ON m.id = f.material_id
            LEFT JOIN pas_carregadeiras p ON p.id = f.pa_carregadeira_id
            LEFT JOIN retroescavadeiras r ON r.id = f.retroescavadeira_id
            LEFT JOIN usuarios u ON u.nome = f.operador';
    }

    private static function escaparLike(string $termo): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $termo);
    }
}
