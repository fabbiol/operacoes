<?php
$acao = $ordem === null ? url('ordens/nova') : url('ordens/' . $ordem['id']);
// Viagem seguinte de uma nota fracionada: o valor e a marcação ficam na primeira viagem.
$viagemSeguinte = is_array($ordem) && (int) ($ordem['ordem_principal_id'] ?? 0) > 0;
$valor = $valor ?? [];
$travado = !empty($travado);
?>
<section class="cabeca">
    <div>
        <p class="olho"><?= $ordem === null ? 'Administrativo' : e($ordem['ordem']) ?></p>
        <?php if (!empty($secao)): ?>
            <h2>Corrigir dados</h2>
        <?php else: ?>
            <h1><?= $ordem === null ? 'Nova ordem' : 'Corrigir dados' ?></h1>
        <?php endif; ?>
    </div>
</section>

<?php if ($ordem === null): ?>
    <form method="post" action="<?= e(url('ordens/nova/nota')) ?>" class="formulario ler-nota" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="campo">
            <span>Ler a nota fiscal</span>
            <input type="file" name="nota" accept=".pdf,.xml,application/pdf,application/xml,text/xml" required>
            <small class="dica">Escolha o PDF (DANFE) ou o XML da nota: os campos abaixo são preenchidos para você conferir.</small>
        </label>
        <button type="submit" class="btn secundario">Ler nota</button>
    </form>
<?php endif; ?>

<?php if (!empty($leitura)): ?>
    <div class="leitura-nota">
        <p class="aviso"><?= e($leitura['mensagem']) ?></p>
        <?php if ($leitura['avisos'] !== []): ?>
            <ul class="aviso atencao">
                <?php foreach ($leitura['avisos'] as $aviso): ?>
                    <li><?= e($aviso) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($acao) ?>" class="formulario" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="nf_chave" value="<?= e($valor['nf_chave'] ?? '') ?>">
    <input type="hidden" name="nf_emitida_data" value="<?= e($valor['nf_emitida_data'] ?? '') ?>">
    <?php if ($ordem === null): ?>
        <input type="hidden" name="nota_arquivo" value="<?= e($valor['nota_arquivo'] ?? '') ?>">
    <?php endif; ?>
    <div class="grade">
        <label class="campo">
            <span>Data</span>
            <input type="datetime-local" name="data" required value="<?= e($valor['data'] ?? '') ?>" <?= $travado ? 'disabled' : '' ?>>
        </label>
        <label class="campo">
            <span>Cliente</span>
            <input type="text" name="cliente" maxlength="160" required value="<?= e($valor['cliente'] ?? '') ?>" <?= $travado ? 'disabled' : '' ?>>
        </label>
        <label class="campo">
            <span>CNPJ/CPF do cliente</span>
            <input type="text" name="nf_documento" maxlength="18" autocapitalize="characters" autocomplete="off" value="<?= e($valor['nf_documento'] ?? '') ?>" placeholder="Opcional" <?= $travado ? 'disabled' : '' ?>>
        </label>
        <label class="campo">
            <span>Pedido</span>
            <input type="text" name="pedido" maxlength="60" required value="<?= e($valor['pedido'] ?? '') ?>" <?= $travado ? 'disabled' : '' ?>>
        </label>
        <label class="campo">
            <span>Nota fiscal</span>
            <input type="text" name="nf" maxlength="60" <?= empty($valor['nota_depois']) ? 'required' : '' ?> value="<?= e($valor['nf'] ?? '') ?>" <?= $travado ? 'disabled' : '' ?>>
        </label>
        <?php if (!$viagemSeguinte && !$travado): ?>
            <label class="check">
                <input type="checkbox" name="nota_depois" value="1" <?= !empty($valor['nota_depois']) ? 'checked' : '' ?>>
                <span>Nota fiscal sai depois (empenho): a carga sai antes, e a nota é lançada depois na ficha</span>
            </label>
            <label class="campo">
                <span>Empenho (PDF ou foto)</span>
                <input type="file" name="empenho" accept="application/pdf,image/jpeg,image/png,image/webp">
                <small class="dica">Opcional. Para a venda com empenho (prefeitura): fica guardado na ordem.<?= is_array($ordem) && !empty($ordem['empenho_arquivo']) ? ' Já tem um; enviar outro troca.' : '' ?></small>
            </label>
        <?php endif; ?>
        <label class="campo">
            <span>Nota emitida em</span>
            <input type="datetime-local" name="nf_emitida_em" step="1" value="<?= e($valor['nf_emitida_em'] ?? '') ?>" <?= $travado ? 'disabled' : '' ?>>
            <?php if (($valor['nf_emitida_em'] ?? '') === '' && ($valor['nf_emitida_data'] ?? '') !== ''): ?>
                <small class="dica">A nota é de <?= e(date('d/m/Y', (int) strtotime((string) $valor['nf_emitida_data']))) ?> (o PDF não traz a hora): conta no vendido desse dia.</small>
            <?php endif; ?>
        </label>
        <?php if (!$viagemSeguinte && !$travado): ?>
            <label class="campo">
                <span>Valor da nota (R$)</span>
                <input type="text" name="nf_valor" inputmode="decimal" maxlength="16" value="<?= e($valor['nf_valor'] ?? '') ?>" placeholder="0,00" <?= $travado ? 'disabled' : '' ?>>
            </label>
            <label class="campo">
                <span>Forma de pagamento</span>
                <select name="nf_pagamento">
                    <option value="">Escolha (obrigatório para liberar)</option>
                    <?php foreach ((function_exists('formas_pagamento') ? formas_pagamento() : []) as $codigo => $rotulo): ?>
                        <option value="<?= e($codigo) ?>" <?= ($valor['nf_pagamento'] ?? '') === $codigo ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <label class="campo">
            <span>Material</span>
            <select name="material_id" required <?= $travado ? 'disabled' : '' ?>>
                <option value="">Selecione</option>
                <?php foreach ($materiais as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= (int) ($valor['material_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= e($item['nome']) ?><?= (int) $item['ativo'] === 1 ? '' : ' (inativo)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="campo">
            <span>Quantidade autorizada</span>
            <input type="text" name="quantidade_autorizada" inputmode="decimal" required value="<?= e($valor['quantidade_autorizada'] ?? '') ?>" placeholder="0,00" <?= $travado ? 'disabled' : '' ?>>
        </label>
        <label class="campo">
            <span>Unidade</span>
            <select name="unidade" required <?= $travado ? 'disabled' : '' ?>>
                <?php if (($valor['unidade'] ?? '') === ''): ?>
                    <option value="" selected>Escolha</option>
                <?php endif; ?>
                <?php foreach (unidades() as $codigo => $rotulo): ?>
                    <option value="<?= e($codigo) ?>" <?= ($valor['unidade'] ?? '') === $codigo ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <?php if (!$viagemSeguinte && !$travado): ?>
        <?php $linhasPagamento = $valor['pagamentos'] ?? []; $previstoPagamento = (string) ($valor['nf_previsto'] ?? ''); $basePrevisto = ''; require __DIR__ . '/trecho_pagamentos.php'; ?>
    <?php endif; ?>
    <?php
    $outros = $valor['outros'] ?? [];
    $maxOutros = (defined('Operacoes::MAX_MATERIAIS') ? (int) Operacoes::MAX_MATERIAIS : 5) - 1;
    ?>
    <?php if (!$viagemSeguinte && !($travado && $outros === [])): ?>
        <?php if (!$travado): ?>
            <input type="hidden" name="tem_outros" value="1">
        <?php endif; ?>
        <details class="outros-materiais"<?= array_filter($outros, static fn ($l): bool => is_array($l) && ((int) ($l['material_id'] ?? 0) > 0 || trim((string) ($l['quantidade'] ?? '')) !== '')) !== [] ? ' open' : '' ?>>
            <summary>+ Outro material nesta carga</summary>
            <p class="dica">Para a nota com mais de um material no mesmo caminhão: a carga sai inteira, numa viagem só, na unidade escolhida acima. Até <?= $maxOutros ?> materiais além do primeiro.</p>
            <?php for ($n = 0; $n < $maxOutros; $n++): ?>
                <?php $linha = is_array($outros[$n] ?? null) ? $outros[$n] : []; ?>
                <div class="grade">
                    <label class="campo">
                        <span>Material <?= $n + 2 ?></span>
                        <select name="outros[<?= $n ?>][material_id]" <?= $travado ? 'disabled' : '' ?>>
                            <option value="">Nenhum</option>
                            <?php foreach ($materiais as $item): ?>
                                <option value="<?= (int) $item['id'] ?>" <?= (int) ($linha['material_id'] ?? 0) === (int) $item['id'] ? 'selected' : '' ?>><?= e($item['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="campo">
                        <span>Quantidade do material <?= $n + 2 ?></span>
                        <input type="text" name="outros[<?= $n ?>][quantidade]" inputmode="decimal" value="<?= e((string) ($linha['quantidade'] ?? '')) ?>" placeholder="0,00" <?= $travado ? 'disabled' : '' ?>>
                    </label>
                </div>
            <?php endfor; ?>
        </details>
    <?php endif; ?>
    <?php if ($viagemSeguinte): ?>
        <p class="nota">Viagem <?= (int) $ordem['viagem'] ?> de uma nota fracionada. A quantidade é o saldo que o cliente ainda vai buscar.</p>
    <?php else: ?>
        <input type="hidden" name="tem_fracionado" value="1">
        <label class="check">
            <input type="checkbox" name="fracionado" value="1" <?= !empty($valor['fracionado']) ? 'checked' : '' ?> <?= $travado ? 'disabled' : '' ?>>
            <span>Carregamento fracionado: o cliente busca em várias viagens (o operador informa quanto levou em cada uma). Com mais de um material, cada material vai inteiro numa viagem.</span>
        </label>
    <?php endif; ?>
    <label class="campo">
        <span>Observações</span>
        <textarea name="observacoes" rows="4" maxlength="4000"><?= e($valor['observacoes'] ?? '') ?></textarea>
    </label>
    <?php if ($travado): ?>
        <p class="nota">O carregamento já começou. Dá para completar as observações; o restante fica como foi liberado.</p>
    <?php endif; ?>
    <?php if ($ordem === null): ?>
        <label class="check">
            <input type="checkbox" name="liberar" value="1">
            <span>Liberar agora para o pátio</span>
        </label>
    <?php endif; ?>
    <div class="botoes">
        <button type="submit" class="btn primario"><?= $ordem === null ? 'Lançar ordem' : 'Salvar' ?></button>
        <a class="btn secundario" href="<?= e($ordem === null ? url('fila') : url('ordens/' . $ordem['id'])) ?>">Voltar</a>
    </div>
</form>
<?php if ($materiais === []): ?>
    <p class="nota">Antes de lançar, cadastre o <a href="<?= e(url('cadastros/materiais')) ?>">material</a>. A pá é escolhida no pátio, ao iniciar o carregamento.</p>
<?php elseif ($ordem === null): ?>
    <p class="nota">Quem carrega é a pá. O operador escolhe a máquina ao iniciar.</p>
<?php endif; ?>
