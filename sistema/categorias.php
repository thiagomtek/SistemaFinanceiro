<?php
require_once __DIR__ . '/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($acao === 'salvar') {
            $nome = trim($_POST['nome'] ?? '');
            $tipo = ($_POST['tipo'] ?? '') === 'receita' ? 'receita' : 'despesa';
            $cor = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['cor'] ?? '') ? $_POST['cor'] : '#64748b';
            $pai = (int) ($_POST['pai_id'] ?? 0) ?: null;
            if ($nome === '') {
                throw new InvalidArgumentException('Informe o nome da categoria.');
            }
            if (mb_strlen($nome) > 80) {
                throw new InvalidArgumentException('O nome da categoria deve ter no máximo 80 caracteres.');
            }
            if ($pai) {
                $paiRow = q_one('SELECT * FROM categorias WHERE id = ? AND perfil_id = ? AND pai_id IS NULL', [$pai, perfil_id()]);
                if (!$paiRow || $paiRow['id'] == $id) {
                    throw new InvalidArgumentException('Categoria principal inválida.');
                }
                $tipo = $paiRow['tipo'];
            }
            $dup = q_val('SELECT id FROM categorias WHERE perfil_id = ? AND tipo = ? AND nome = ? AND COALESCE(pai_id,0) = ? AND id <> ?', [perfil_id(), $tipo, $nome, $pai ?? 0, $id]);
            if ($dup) {
                throw new InvalidArgumentException('Já existe uma categoria com esse nome.');
            }
            if ($id > 0) {
                if (!pertence_ao_perfil('categorias', $id)) {
                    throw new InvalidArgumentException('Categoria não encontrada.');
                }
                if (q_val('SELECT sistema FROM categorias WHERE id = ? AND perfil_id = ?', [$id, perfil_id()])) {
                    throw new InvalidArgumentException('Categoria de sistema não pode ser alterada.');
                }
                $atual = q_one('SELECT tipo FROM categorias WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
                if ($atual) {
                    $filhas = (int) q_val('SELECT COUNT(*) FROM categorias WHERE pai_id = ? AND perfil_id = ?', [$id, perfil_id()]);
                    if ($pai && $filhas) {
                        throw new InvalidArgumentException('Esta categoria tem subcategorias e não pode virar subcategoria de outra.');
                    }
                    if ($atual['tipo'] !== $tipo && ($filhas || q_val('SELECT COUNT(*) FROM lancamentos WHERE categoria_id = ? AND perfil_id = ?', [$id, perfil_id()]))) {
                        throw new InvalidArgumentException('Esta categoria já tem lançamentos ou subcategorias: não dá para trocar entre receita e despesa.');
                    }
                }
                q('UPDATE categorias SET nome=?, tipo=?, cor=?, pai_id=? WHERE id=? AND perfil_id=?', [$nome, $tipo, $cor, $pai, $id, perfil_id()]);
                flash('Categoria atualizada.');
            } else {
                limite_entidade_exigir('categorias', 'categorias');
                q_insert('INSERT INTO categorias (perfil_id, nome, tipo, cor, pai_id) VALUES (?,?,?,?,?)', [perfil_id(), $nome, $tipo, $cor, $pai]);
                flash('Categoria cadastrada.');
            }
        } elseif ($acao === 'excluir') {
            if (!pertence_ao_perfil('categorias', $id)) {
                throw new InvalidArgumentException('Categoria não encontrada.');
            }
            if (q_val('SELECT sistema FROM categorias WHERE id = ? AND perfil_id = ?', [$id, perfil_id()])) {
                throw new InvalidArgumentException('Categoria de sistema não pode ser excluída.');
            }
            // lancamentos ficam "sem categoria" (FK ON DELETE SET NULL); subcategorias sobem para sem pai? nao: bloqueia.
            if (q_val('SELECT COUNT(*) FROM categorias WHERE pai_id = ? AND perfil_id = ?', [$id, perfil_id()])) {
                throw new InvalidArgumentException('Exclua primeiro as subcategorias desta categoria.');
            }
            q('DELETE FROM categorias WHERE id = ? AND perfil_id = ?', [$id, perfil_id()]);
            flash('Categoria excluída. Os lançamentos dela ficaram sem categoria.');
        }
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'danger');
    }
    redirect('categorias.php');
}

$todas = categorias_do_perfil();
$usos = [];
foreach (q_all('SELECT categoria_id, COUNT(*) AS n FROM lancamentos WHERE perfil_id = ? AND categoria_id IS NOT NULL GROUP BY categoria_id', [perfil_id()]) as $u) {
    $usos[$u['categoria_id']] = (int) $u['n'];
}
$principais = array_filter($todas, fn($c) => !$c['pai_id']);

$PAGINA = ['Categorias', 'fa-tags', 'categorias.php', 'Classifique receitas e despesas (com subcategorias)', 'purple'];
require __DIR__ . '/header.php';
?>
<div class="grid-2">
<?php foreach (['despesa' => ['Categorias de despesa', 'danger'], 'receita' => ['Categorias de receita', 'success']] as $tipo => [$rotulo, $cls]): ?>
  <div class="card card-outline card-<?= $cls ?>">
    <div class="card-header"><h3 class="card-title"><i class="fa fa-<?= $tipo === 'receita' ? 'arrow-circle-up' : 'arrow-circle-down' ?> text-<?= $cls ?>"></i> <?= $rotulo ?></h3>
      <div class="card-tools"><a href="#" class="btn btn-primary btn-sm" data-modal="modal-cat" data-novo data-tipo-padrao="<?= e($tipo) ?>"><i class="fa fa-plus"></i> Nova categoria</a></div></div>
    <div class="card-body p-0">
    <?php $listaTipo = array_values(array_filter($todas, function ($c) use ($tipo) { return $c['tipo'] === $tipo; })); ?>
    <?php if (!$listaTipo): ?>
      <div class="erp-empty-state"><div class="erp-empty-state-icon"><i class="fa fa-tags"></i></div><p class="erp-empty-state-desc">Nenhuma categoria de <?= e($tipo) ?> cadastrada.</p></div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-striped table-hover m-0" data-tabela-interativa data-pp-inicial="100">
      <thead><tr><th>Categoria</th><th class="text-center">Ações</th></tr></thead>
      <tbody>
      <?php foreach ($listaTipo as $c): ?>
        <tr>
          <td data-sort-val="<?= e($c['nome']) ?>" style="<?= $c['pai_id'] ? 'padding-left:34px' : '' ?>">
            <span class="cor-bolinha" data-cor="<?= e($c['cor']) ?>" style="background:<?= e($c['cor']) ?>"></span>
            <?= $c['pai_id'] ? '<i class="fa fa-level-up fa-rotate-90 text-muted"></i> ' : '<strong>' ?><?= e($c['nome']) ?><?= $c['pai_id'] ? '' : '</strong>' ?>
            <small class="text-muted"> · <?= (int) ($usos[$c['id']] ?? 0) ?> lanç.</small>
          </td>
          <td class="acoes"><?php if ($c['sistema']): ?><span class="erp-badge erp-badge-neutral" title="Categoria de sistema, usada nos reajustes"><i class="fa fa-lock"></i> Sistema</span><?php else: ?>
            <a href="#" class="erp-btn-acao btn-acao-editar" aria-label="Editar categoria" data-modal="modal-cat" data-preencher="<?= e(json_encode(['id' => $c['id'], 'nome' => $c['nome'], 'tipo' => $c['tipo'], 'cor' => $c['cor'], 'pai_id' => $c['pai_id']])) ?>"><i class="fa fa-pencil"></i></a>
            <form method="post" style="display:inline" data-confirmar="Excluir a categoria &quot;<?= e($c['nome']) ?>&quot;?"><?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button class="erp-btn-acao btn-acao-excluir" aria-label="Excluir categoria"><i class="fa fa-trash"></i></button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="modal fin-modal erp-modal-md" id="modal-cat">
  <form class="modal-dialog" method="post">
    <?= csrf_field() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id">
    <div class="modal-header"><h4 class="modal-title"><i class="fa fa-tags"></i> Categoria</h4><button type="button" class="close" data-fechar>&times;</button></div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="form-group span-2"><label>Nome</label><input class="form-control" name="nome" maxlength="80" required></div>
        <div class="form-group"><label>Tipo</label><select class="form-control" name="tipo"><option value="despesa">Despesa</option><option value="receita">Receita</option></select></div>
        <div class="form-group"><label>Subcategoria de (opcional)</label>
          <select class="form-control" name="pai_id"><option value="">— categoria principal —</option>
            <?php foreach ($principais as $p): ?><option value="<?= (int) $p['id'] ?>" data-tipo="<?= e($p['tipo']) ?>"><?= e($p['nome']) ?> (<?= $p['tipo'] === 'receita' ? 'receita' : 'despesa' ?>)</option><?php endforeach; ?>
          </select></div>
        <div class="form-group"><label>Cor</label><input class="form-control" type="color" name="cor" value="#64748b" style="width:80px;padding:2px;"></div>
      </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-fechar>Cancelar</button><button class="btn btn-primary"><i class="fa fa-check"></i> Salvar</button></div>
  </form>
</div>
<script>
(function () {
  var modal = document.getElementById('modal-cat');
  if (!modal) { return; }
  var selTipo = modal.querySelector('select[name="tipo"]');
  var selPai = modal.querySelector('select[name="pai_id"]');
  if (!selTipo || !selPai) { return; }

  function filtrarPais() {
    var tipo = selTipo.value;
    Array.prototype.forEach.call(selPai.options, function (opt) {
      if (!opt.value) {
        opt.hidden = false;
        opt.disabled = false;
        return;
      }
      var match = opt.dataset.tipo === tipo;
      opt.hidden = !match;
      opt.disabled = !match;
    });
    if (selPai.value) {
      var selOpt = selPai.options[selPai.selectedIndex];
      if (!selOpt || selOpt.hidden) {
        selPai.value = '';
      }
    }
  }

  selTipo.addEventListener('change', filtrarPais);

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-modal="modal-cat"]');
    if (!btn) { return; }
    var tipoPadrao = btn.getAttribute('data-tipo-padrao');
    setTimeout(function () {
      if (tipoPadrao) {
        selTipo.value = tipoPadrao;
      }
      filtrarPais();
    }, 0);
  });

  filtrarPais();
})();
</script>
<?php require __DIR__ . '/footer.php'; ?>
