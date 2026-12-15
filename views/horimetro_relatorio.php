<?php
$r = $relatorio;
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$br = static fn (string $dia): string => substr($dia, 8, 2) . '/' . substr($dia, 5, 2) . '/' . substr($dia, 0, 4);
$titulo = match ($r['periodo']) {
    'semana' => 'Semana de ' . $br($r['inicio']) . ' a ' . $br($r['fim']),
    'mes' => ucfirst($meses[(int) substr($r['inicio'], 5, 2)]) . ' de ' . substr($r['inicio'], 0, 4),
    'periodo' => 'De ' . $br($r['inicio']) . ' a ' . $br($r['fim']),
    default => 'Dia ' . $br($r['inicio']),
};
$escolhidos = $r['escolhidos'] ?? [];
$link = static fn (string $periodo, string $dia): string => url('manutencao/horimetro?' . http_build_query(['periodo' => $periodo, 'dia' => $dia, 'maq' => $escolhidos]));
$horas = static fn (float $valor): string => Horimetro::texto($valor);
?>
<section class="cabeca">
    <div>
        <p class="olho">Manutenção</p>
        <h1>Relatório do horímetro</h1>
    </div>
    <a class="btn secundario" href="<?= e(url('manutencao')) ?>">Voltar à manutenção</a>
</section>

<nav class="filtros" aria-label="Período">
    <a class="<?= $r['periodo'] === 'dia' ? 'ativo' : '' ?>" href="<?= e($link('dia', $r['dia'])) ?>">Dia</a>
    <a class="<?= $r['periodo'] === 'semana' ? 'ativo' : '' ?>" href="<?= e($link('semana', $r['dia'])) ?>">Semana</a>
    <a class="<?= $r['periodo'] === 'mes' ? 'ativo' : '' ?>" href="<?= e($link('mes', $r['dia'])) ?>">Mês</a>
    <a class="<?= $r['periodo'] === 'periodo' ? 'ativo' : '' ?>" href="<?= e($link('periodo', $r['inicio']) . '&ate=' . rawurlencode($r['fim'])) ?>">Período</a>
</nav>

<form class="busca" method="get" action="<?= e(url('manutencao/horimetro')) ?>">
<?php if ($r['periodo'] === 'periodo'): ?>
        <input type="hidden" name="periodo" value="periodo">
        <label class="campo"><span>De</span><input type="date" name="dia" value="<?= e($r['inicio']) ?>" required></label>
        <label class="campo"><span>Até</span><input type="date" name="ate" value="<?= e($r['fim']) ?>" required></label>
        <button type="submit" class="btn secundario">Ver</button>
<?php else: ?>
        <input type="hidden" name="periodo" value="<?= e($r['periodo']) ?>">
        <a class="btn secundario" href="<?= e($link($r['periodo'], $r['anterior'])) ?>" aria-label="Anterior">‹</a>
        <input type="date" name="dia" value="<?= e($r['dia']) ?>" aria-label="Dia">
        <button type="submit" class="btn secundario">Ver</button>
        <a class="btn secundario" href="<?= e($link($r['periodo'], $r['seguinte'])) ?>" aria-label="Seguinte">›</a>
<?php endif; ?>
    <?php if (!empty($r['equipamentos'])): ?>
        <details class="equipamentos" <?= $escolhidos !== [] ? 'open' : '' ?>>
            <summary>Equipamentos: <?= $escolhidos === [] ? 'todos' : count($escolhidos) . ' escolhido' . (count($escolhidos) > 1 ? 's' : '') ?></summary>
            <?php foreach ($r['equipamentos'] as $tipo => $lista): ?>
                <fieldset>
                    <legend><?= e($tipo) ?></legend>
                    <?php foreach ($lista as $chave => $nome): ?>
                        <label class="check"><input type="checkbox" name="maq[]" value="<?= e($chave) ?>" <?= in_array($chave, $escolhidos, true) ? 'checked' : '' ?>><span><?= e($nome) ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <p class="nota">Sem nenhum marcado, o relatório mostra todos. Marque e toque em <strong>Ver</strong>.</p>
        </details>
    <?php endif; ?>
</form>
<?php if ($r['periodo'] === 'periodo' && $r['cortado']): ?>
    <p class="aviso atencao">O período vai até 1 ano por vez: mostrando de <?= e($br($r['inicio'])) ?> a <?= e($br($r['fim'])) ?>.</p>
<?php endif; ?>

<h2><?= e($titulo) ?></h2>
<div class="tempos">
    <div>
        <span>Horas trabalhadas</span>
        <strong><?= e($horas($r['horas'])) ?></strong>
    </div>
    <div>
        <span>Turnos</span>
        <strong><?= count($r['turnos']) ?></strong>
    </div>
    <div>
        <span>Máquinas</span>
        <strong><?= count($r['maquinas']) ?></strong>
    </div>
</div>

<?php if ($r['turnos'] === []): ?>
    <p class="vazio">Nenhum turno neste período.</p>
<?php else: ?>
    <h2>Por máquina</h2>
    <div class="tabela-rolagem">
        <table class="tabela">
            <thead><tr><th>Máquina</th><th>Tipo</th><th>Turnos</th><th>Horas</th></tr></thead>
            <tbody>
                <?php foreach ($r['maquinas'] as $maquina): ?>
                    <tr><td><?= e($maquina['nome']) ?></td><td><?= e($maquina['tipo']) ?></td><td><?= (int) $maquina['turnos'] ?></td><td><?= e($horas($maquina['horas'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2>Por pessoa</h2>
    <div class="tabela-rolagem">
        <table class="tabela">
            <thead><tr><th>Pessoa</th><th>Turnos</th><th>Horas</th></tr></thead>
            <tbody>
                <?php foreach ($r['pessoas'] as $pessoa): ?>
                    <tr><td><?= e($pessoa['nome']) ?></td><td><?= (int) $pessoa['turnos'] ?></td><td><?= e($horas($pessoa['horas'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2>Turnos</h2>
    <div class="tabela-rolagem">
        <table class="tabela">
            <thead><tr><th>Máquina</th><th>Pessoa</th><th>Entrada → saída</th><th>Horas</th><th>Início</th><th>Fim</th><th>Como ficou</th></tr></thead>
            <tbody>
                <?php $diaAtual = null; ?>
                <?php foreach ($r['turnos'] as $turno): ?>
                    <?php if ($r['periodo'] !== 'dia' && $turno['dia'] !== $diaAtual): ?>
                        <?php
                        $diaAtual = $turno['dia'];
                        $doDia = array_sum(array_map(static fn (array $t): float => $t['dia'] === $diaAtual ? (float) $t['horas'] : 0.0, $r['turnos']));
                        ?>
                        <tr class="dia-relatorio"><th colspan="7"><?= e($br($diaAtual)) ?> · <?= e($horas($doDia)) ?></th></tr>
                    <?php endif; ?>
                    <tr>
                        <td><?= e($turno['nome']) ?></td>
                        <td><?= e($turno['usuario']) ?></td>
                        <td><?= e(number_format((float) $turno['entrada'], 1, ',', '.') . ' → ' . number_format((float) $turno['saida'], 1, ',', '.')) ?></td>
                        <td><?= e($horas((float) $turno['horas'])) ?></td>
                        <td><?= $turno['iniciado_em'] ? e(quando((string) $turno['iniciado_em'])) : '—' ?></td>
                        <td><?= e(quando((string) $turno['encerrado_em'])) ?></td>
                        <td><?= $turno['maquina_ok'] === null ? '—' : ((int) $turno['maquina_ok'] === 1 ? 'OK' : 'Teve problema') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
