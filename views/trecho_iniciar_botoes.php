<?php // Iniciar: material com estoque escolhe de onde sai (Bica ou Estoque); o resto só inicia (sai da bica). ?>
<div class="botoes">
    <?php if ((int) ($ordem['material_estoque'] ?? 0) === 1): ?>
        <button type="submit" name="origem" value="bica" class="btn primario">Iniciar na Bica</button>
        <button type="submit" name="origem" value="estoque" class="btn primario">Iniciar no Estoque</button>
    <?php else: ?>
        <button type="submit" name="origem" value="bica" class="btn primario">Iniciar carregamento</button>
    <?php endif; ?>
    <?php if (empty($semVoltar)): ?>
        <a class="btn secundario" href="<?= e(url('patio')) ?>">Voltar</a>
    <?php endif; ?>
</div>
