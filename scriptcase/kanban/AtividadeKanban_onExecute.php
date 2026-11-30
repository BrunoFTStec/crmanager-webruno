/*
CRManager - Kanban integrado (Scriptcase Execute event)
Branch: feature/kanban-integrado

Cole este conteúdo no evento onExecute da aplicação Kanban.
Os filtros são carregados nesta aplicação; não utiliza AtividadeKanban_ajax.
*/

$usuario = [usr_login];
$proprietarioSql = '[proprietario]';

// -----------------------------------------------------------------------------
// Helpers e filtros recebidos
// -----------------------------------------------------------------------------
$crmCategoria = isset($_GET['crm_categoria']) ? (int) $_GET['crm_categoria'] : 0;
$crmGc        = isset($_GET['crm_gc']) ? trim($_GET['crm_gc']) : '';
$crmHotel     = isset($_GET['crm_hotel']) ? (int) $_GET['crm_hotel'] : 0;
$crmDias      = isset($_GET['crm_dias']) ? (int) $_GET['crm_dias'] : 0;
$crmDataInicio = isset($_GET['crm_data_inicio']) ? trim($_GET['crm_data_inicio']) : '';
$crmDataFim    = isset($_GET['crm_data_fim']) ? trim($_GET['crm_data_fim']) : '';

$crmValidDate = function($v) {
    return preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $v) && strtotime($v) !== false && date('Y-m-d', strtotime($v)) === $v;
};
if (!$crmValidDate($crmDataInicio)) $crmDataInicio = '';
if (!$crmValidDate($crmDataFim)) $crmDataFim = '';

$crmEsc = function($v) {
    return str_replace(array('\\', "'"), array('\\\\', "\\'"), (string)$v);
};

// Categorias disponíveis
$sqlCategorias = "SELECT id, categoria
                  FROM AtividadeParametroCategoria
                  WHERE kanban = 'Sim'
                    AND idProprietario IN ([proprietario])
                    AND status = 'Ativo'
                  ORDER BY categoria ASC";
sc_lookup(crmCategorias, $sqlCategorias);

if (isset({crmCategorias[0][0]}) && $crmCategoria <= 0) {
    $crmCategoria = (int){crmCategorias[0][0]};
}

// GC/Responsáveis
$sqlGc = "SELECT sec_users.login, sec_users.name
          FROM sec_users
          LEFT JOIN sec_users_proprietario
            ON sec_users.login = sec_users_proprietario.login
          WHERE sec_users_proprietario.idProprietario IN ([proprietario])
          ORDER BY sec_users.name ASC";
sc_lookup(crmGcs, $sqlGc);

// Hotéis
$sqlHotel = "SELECT idHotel, nome
             FROM Hotel
             WHERE status = 'Ativo'
               AND idProprietario IN ([proprietario])
             ORDER BY nome ASC";
sc_lookup(crmHoteis, $sqlHotel);

// Intervalos de dias
$sqlDias = "SELECT idIntervalo, descricao
            FROM AtividadeParametroIntervaloDias";
sc_lookup(crmIntervalosDias, $sqlDias);

// -----------------------------------------------------------------------------
// Condições do filtroKanban: categoria obrigatória + GC + hotel + dias
// -----------------------------------------------------------------------------
$filtroCategoria = "AtividadeParametroStatus.categoria = " . (int)$crmCategoria;

$filtroGc = "Atividade.idAtividade > 0";
if ($crmGc !== '') {
    $filtroGc = "Cliente.gc1 = '" . $crmEsc($crmGc) . "'";
}

$filtroHotel = "Atividade.idAtividade > 0";
if ($crmHotel > 0) {
    $filtroHotel = "AtividadeProduto.idHotel = " . (int)$crmHotel;
}

$filtroDias = "Atividade.idAtividade > 0";
$filtroPeriodo = "Atividade.idAtividade > 0";
if ($crmDataInicio !== '' && $crmDataFim !== '') {
    if ($crmDataInicio <= $crmDataFim) {
        $filtroPeriodo = "Atividade.data >= '" . $crmDataInicio . " 00:00:00'
                          AND Atividade.data < DATE_ADD('" . $crmDataFim . "', INTERVAL 1 DAY)";
    }
} elseif ($crmDataInicio !== '') {
    $filtroPeriodo = "Atividade.data >= '" . $crmDataInicio . " 00:00:00'";
} elseif ($crmDataFim !== '') {
    $filtroPeriodo = "Atividade.data < DATE_ADD('" . $crmDataFim . "', INTERVAL 1 DAY)";
}
switch ($crmDias) {
    case 1:
        $filtroDias = "DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) >= 0
                       AND DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) <= 2";
        break;
    case 2:
        $filtroDias = "DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) >= 3
                       AND DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) <= 4";
        break;
    case 3:
        $filtroDias = "DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) >= 5
                       AND DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) <= 6";
        break;
    case 4:
        $filtroDias = "DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) >= 7
                       AND DATEDIFF(NOW(), ultimaAtividadeDataKanban.dataUltimaAtividade) <= 400";
        break;
}

[filtroKanban] = $filtroCategoria . " AND " . $filtroGc . " AND " . $filtroHotel . " AND " . $filtroDias . " AND " . $filtroPeriodo;

// -----------------------------------------------------------------------------
// Permissões por grupo (preservadas do Kanban anterior)
// -----------------------------------------------------------------------------
sc_lookup(crmGrupoUser, "SELECT group_id FROM sec_users_groups WHERE login = '$usuario' LIMIT 1");
$crmGrupo = isset({crmGrupoUser[0][0]}) ? (int){crmGrupoUser[0][0]} : 0;

$filtroPorGrupo = "Atividade.idAtividade > 0";
if ($crmGrupo == 4) {
    $filtroPorGrupo = "(Cliente.gc1 = '" . $crmEsc($usuario) . "'
        OR Cliente.gc2 = '" . $crmEsc($usuario) . "'
        OR Cliente.gc3 = '" . $crmEsc($usuario) . "'
        OR Atividade.criadoPor = '" . $crmEsc($usuario) . "'
        OR Atividade.participante LIKE '%;" . $crmEsc($usuario) . ";%'
        OR Atividade.participante LIKE '%;" . $crmEsc($usuario) . "'
        OR Atividade.participante LIKE '" . $crmEsc($usuario) . ";%'
        OR Atividade.participante = '" . $crmEsc($usuario) . "')";
}

// -----------------------------------------------------------------------------
// Ações AJAX locais: mover card / editar título (sem AtividadeKanban_ajax)
// -----------------------------------------------------------------------------
if (isset($_POST['crm_action'])) {
    $crmAction = $_POST['crm_action'];
    $crmId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $crmValue = isset($_POST['value']) ? $crmEsc($_POST['value']) : '';

    if ($crmId <= 0 || !in_array($crmAction, array('title', 'status'))) {
        echo json_encode(array('ok' => false, 'message' => 'Parâmetros inválidos'));
        exit;
    }

    // Restrição adicional para grupo 4: somente atividades permitidas.
    $crmPermissionSql = "";
    if ($crmGrupo == 4) {
        $crmPermissionSql = " AND (Atividade.criadoPor = '" . $crmEsc($usuario) . "'
            OR Atividade.participante LIKE '%;" . $crmEsc($usuario) . ";%'
            OR Atividade.participante LIKE '%;" . $crmEsc($usuario) . "'
            OR Atividade.participante LIKE '" . $crmEsc($usuario) . ";%'
            OR Atividade.participante = '" . $crmEsc($usuario) . "'
            OR Cliente.gc1 = '" . $crmEsc($usuario) . "'
            OR Cliente.gc2 = '" . $crmEsc($usuario) . "'
            OR Cliente.gc3 = '" . $crmEsc($usuario) . "')";
    }

    if ($crmAction == 'title') {
        $crmValue = substr($crmValue, 0, 1000);
        $crmSqlUpdate = "UPDATE Atividade
                         LEFT JOIN Cliente ON Cliente.idCliente = Atividade.idCliente
                         SET Atividade.titulo = '" . $crmValue . "'
                         WHERE Atividade.idAtividade = " . $crmId
                           . " AND Atividade.idProprietario IN ([proprietario]) " . $crmPermissionSql;
    } else {
        // Status recebido corresponde ao ID da coluna de destino do Kanban.
        $crmStatus = (int)$_POST['value'];

        // Update conforme a regra enviada: status da atividade pelo ID da atividade.
        // Mantém o proprietário e as restrições adicionais para o grupo 4.
        $crmSqlUpdate = "UPDATE Atividade
                         SET status = " . $crmStatus . "
                         WHERE idAtividade = " . $crmId
                           . " AND idProprietario IN ([proprietario])";

        if ($crmGrupo == 4) {
            $crmSqlUpdate .= " AND (
                criadoPor = '" . $crmEsc($usuario) . "'
                OR participante LIKE '%;" . $crmEsc($usuario) . ";%'
                OR participante LIKE '%;" . $crmEsc($usuario) . "'
                OR participante LIKE '" . $crmEsc($usuario) . ";%'
                OR participante = '" . $crmEsc($usuario) . "'
                OR idCliente IN (
                    SELECT Cliente.idCliente
                    FROM Cliente
                    WHERE Cliente.gc1 = '" . $crmEsc($usuario) . "'
                       OR Cliente.gc2 = '" . $crmEsc($usuario) . "'
                       OR Cliente.gc3 = '" . $crmEsc($usuario) . "'
                )
            )";
        }
    }

    sc_exec_sql($crmSqlUpdate);
    echo json_encode(array('ok' => true));
    exit;
}

// -----------------------------------------------------------------------------
// Status/colunas da categoria selecionada
// -----------------------------------------------------------------------------
$sqlStatus = "SELECT
                AtividadeParametroStatus.id,
                AtividadeParametroStatus.atividadeStatus,
                AtividadeParametroStatus.ordenador
              FROM AtividadeParametroStatus
              LEFT JOIN AtividadeParametroCategoria
                ON AtividadeParametroStatus.categoria = AtividadeParametroCategoria.id
              WHERE AtividadeParametroStatus.kanban = 'Sim'
                AND AtividadeParametroStatus.status = 'ativo'
                AND AtividadeParametroCategoria.kanban = 'Sim'
                AND AtividadeParametroCategoria.id = " . (int)$crmCategoria . "
                AND AtividadeParametroStatus.idProprietario IN ([proprietario])
              ORDER BY AtividadeParametroStatus.ordenador ASC";
sc_lookup(crmStatus, $sqlStatus);

$crmBoards = array();
$crmStatusIds = array();
if (isset({crmStatus[0][0]})) {
    foreach ({crmStatus} as $crmStatusRow) {
        $crmStatusIds[] = (int)$crmStatusRow[0];
        $crmBoards[(int)$crmStatusRow[0]] = array(
            'id' => 'status_' . (int)$crmStatusRow[0],
            'status_id' => (int)$crmStatusRow[0],
            'name' => $crmStatusRow[1],
            'cards' => array()
        );
    }
}

// -----------------------------------------------------------------------------
// Atividades por status (limite de 10 cards/status, como no original)
// -----------------------------------------------------------------------------
foreach ($crmStatusIds as $crmStatusId) {
    $sqlCards = "SELECT
                    Atividade.idAtividade,
                    Atividade.titulo,
                    Atividade.data,
                    ultimaAtividadeDataKanban.dataUltimaAtividade,
                    AtividadeParametroAgrupador.agrupador,
                    AtividadeParametroAgrupador.termometroPositivo,
                    AtividadeParametroCategoria.categoria,
                    AtividadeParametroTipo.tipo
                 FROM Atividade
                 LEFT JOIN AtividadeProduto
                    ON AtividadeProduto.idAtividade = Atividade.idAtividade
                 LEFT JOIN AtividadeProdutoView
                    ON AtividadeProdutoView.idAtividadeProduto = Atividade.idAtividade
                 LEFT JOIN Orcamento
                    ON Orcamento.idAtividade = Atividade.idAtividade
                 LEFT JOIN Cliente
                    ON Atividade.idCliente = Cliente.idCliente
                 LEFT JOIN ultimaAtividadeDataKanban
                    ON Atividade.idAtividade = ultimaAtividadeDataKanban.IDAtividade
                 LEFT JOIN AtividadeParametroStatus
                    ON Atividade.status = AtividadeParametroStatus.id
                 LEFT JOIN AtividadeParametroAgrupador
                    ON AtividadeParametroStatus.agrupador = AtividadeParametroAgrupador.idAgrupador
                 LEFT JOIN AtividadeParametroCategoria
                    ON Atividade.categoria = AtividadeParametroCategoria.id
                 LEFT JOIN AtividadeParametroTipo
                    ON Atividade.tipo = AtividadeParametroTipo.idTipo
                 WHERE Atividade.idProprietario IN ([proprietario])
                   AND Atividade.status = " . (int)$crmStatusId . "
                   AND " . $filtroPorGrupo . "
                   AND [filtroKanban]
                 GROUP BY Atividade.idAtividade
                 ORDER BY Atividade.dataInclusao DESC
                 LIMIT 10";
    sc_lookup(crmCards, $sqlCards);

    if (isset({crmCards[0][0]})) {
        foreach ({crmCards} as $crmCardRow) {
            $crmCardId = (int)$crmCardRow[0];
            $crmCardTitle = (string)$crmCardRow[1];
            $crmLastActivity = $crmCardRow[3];
            $crmGroupStatus = $crmCardRow[4];
            $crmTermometroPositivo = $crmCardRow[5];

            $crmDaysAgo = 0;
            if (!empty($crmLastActivity)) {
                $crmDaysAgo = (int)floor((strtotime(date('Y-m-d')) - strtotime(substr($crmLastActivity, 0, 10))) / 86400);
            }

            if ($crmTermometroPositivo == 'Sim') {
                $crmColor = 'green';
            } elseif ($crmDaysAgo <= 2) {
                $crmColor = 'green';
            } elseif ($crmDaysAgo <= 4) {
                $crmColor = 'yellow';
            } elseif ($crmDaysAgo <= 6) {
                $crmColor = 'orange';
            } else {
                $crmColor = 'red';
            }

            $crmBoards[$crmStatusId]['cards'][] = array(
                'id' => $crmCardId,
                'title' => $crmCardTitle,
                'date' => $crmCardRow[2],
                'category' => $crmCardRow[6],
                'type' => $crmCardRow[7],
                'days' => $crmDaysAgo,
                'color' => $crmColor
            );
        }
    }

}

$crmJsonBoards = json_encode(array_values($crmBoards), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$crmJsonFilters = json_encode(array(
    'categoria' => $crmCategoria,
    'gc' => $crmGc,
    'hotel' => $crmHotel,
    'dias' => $crmDias,
    'data_inicio' => $crmDataInicio,
    'data_fim' => $crmDataFim
), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

// -----------------------------------------------------------------------------
// Renderização
// -----------------------------------------------------------------------------
?>
<style>
#crm-kanban{font-family:Arial,sans-serif;color:#1f2937;padding:12px;box-sizing:border-box}
.crm-filterbar{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:10px;margin-bottom:12px}
.crm-filter label{display:block;font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px}
.crm-filter select,.crm-filter input[type="date"]{width:100%;padding:8px 10px;border:1px solid #d7dee8;border-radius:7px;background:#fff;font-size:12px;box-sizing:border-box}
.crm-period-row{grid-column:1/-1;display:flex;justify-content:center;align-items:flex-end;gap:12px;margin-top:2px}\n.crm-period-row .crm-filter{width:220px;max-width:28vw}\n.crm-filter-period-actions{display:flex;gap:6px;align-items:flex-end}
.crm-filter-period-actions button{padding:8px 10px;border:1px solid #d7dee8;border-radius:7px;background:#fff;font-size:12px;cursor:pointer}
.crm-filter-period-actions .crm-apply-period{background:#0f766e;color:#fff;border-color:#0f766e}
.crm-legend{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:8px 10px;background:#f8fafc;border:1px solid #e5eaf0;border-radius:8px;margin-bottom:12px;font-size:11px}
.crm-legend-item{display:flex;align-items:center;gap:5px}
.crm-dot{width:12px;height:12px;border-radius:3px;display:inline-block}
.crm-green{background:#22c55e}.crm-yellow{background:#eab308}.crm-orange{background:#f97316}.crm-red{background:#ef4444}
.crm-columns{display:flex;align-items:flex-start;gap:10px;overflow-x:auto;padding-bottom:12px;min-height:70vh}
.crm-column{flex:1 0 245px;max-width:320px;background:#f3f6fa;border:1px solid #e0e6ed;border-radius:10px;min-height:250px}
.crm-column-head{padding:10px;background:#fff;border-radius:10px 10px 0 0;border-bottom:1px solid #e3e8ef}
.crm-column-title{font-size:13px;font-weight:700;display:flex;justify-content:space-between;gap:8px}

.crm-card-list{padding:8px;min-height:180px}
.crm-card{background:white;border:1px solid #e2e8f0;border-left:5px solid #22c55e;border-radius:8px;padding:9px;margin-bottom:8px;box-shadow:0 1px 2px #0000000b;cursor:grab}
.crm-card.yellow{border-left-color:#eab308}.crm-card.orange{border-left-color:#f97316}.crm-card.red{border-left-color:#ef4444}
.crm-card-title{font-size:12px;font-weight:700;line-height:1.35;margin-bottom:6px;display:flex;gap:6px;align-items:flex-start}
.crm-title-text{flex:1;min-width:0;overflow-wrap:anywhere}
.crm-edit-title{border:0;background:#f1f5f9;border-radius:4px;padding:1px 5px;color:#64748b;cursor:pointer;font-size:11px}
.crm-card-title input{width:100%;font-size:12px;border:1px solid #93c5fd;border-radius:4px;padding:3px}
.crm-card-id{font-size:10px;color:#64748b;white-space:nowrap}
.crm-card-info{display:flex;flex-direction:column;gap:2px}
.crm-card-date{font-size:12px;font-weight:700;color:#0f766e;margin-bottom:2px}
.crm-drop-hint{font-size:10px;color:#94a3b8;text-align:center;padding:12px}
.crm-empty{font-size:11px;color:#94a3b8;text-align:center;padding:14px}
.crm-modal{position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:99999;display:none;align-items:center;justify-content:center;padding:2vh}
.crm-modal.open{display:flex}
.crm-modal-box{background:#fff;width:min(1350px,96vw);height:min(800px,96vh);border-radius:10px;overflow:hidden;display:flex;flex-direction:column}
.crm-modal-head{display:flex;justify-content:flex-end;padding:6px;background:#f1f5f9}
.crm-modal-close{border:0;background:#fff;border-radius:6px;padding:6px 12px;cursor:pointer}
.crm-modal-box iframe{border:0;width:100%;height:100%}
@media(max-width:850px){.crm-filterbar{grid-template-columns:repeat(2,minmax(130px,1fr))}.crm-period-row{flex-wrap:wrap}.crm-period-row .crm-filter{width:min(220px,44vw);max-width:none}.crm-column{flex-basis:240px}}
</style>

<div id="crm-kanban">
  <form class="crm-filterbar" method="get">
    <div class="crm-filter"><label>Categoria</label><select name="crm_categoria" onchange="this.form.submit()">
      <?php foreach ({crmCategorias} as $crmRow) { ?>
        <option value="<?php echo (int)$crmRow[0]; ?>" <?php echo ((int)$crmRow[0] === $crmCategoria ? 'selected' : ''); ?>><?php echo htmlspecialchars($crmRow[1], ENT_QUOTES, 'UTF-8'); ?></option>
      <?php } ?>
    </select></div>
    <div class="crm-filter"><label>GC / Responsável</label><select name="crm_gc" onchange="this.form.submit()">
      <option value="">Todos</option>
      <?php foreach ({crmGcs} as $crmRow) { ?>
        <option value="<?php echo htmlspecialchars($crmRow[0], ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($crmRow[0] === $crmGc ? 'selected' : ''); ?>><?php echo htmlspecialchars($crmRow[1], ENT_QUOTES, 'UTF-8'); ?></option>
      <?php } ?>
    </select></div>
    <div class="crm-filter"><label>Hotel</label><select name="crm_hotel" onchange="this.form.submit()">
      <option value="0">Todos</option>
      <?php foreach ({crmHoteis} as $crmRow) { ?>
        <option value="<?php echo (int)$crmRow[0]; ?>" <?php echo ((int)$crmRow[0] === $crmHotel ? 'selected' : ''); ?>><?php echo htmlspecialchars($crmRow[1], ENT_QUOTES, 'UTF-8'); ?></option>
      <?php } ?>
    </select></div>
    <div class="crm-filter"><label>Dias / Termômetro</label><select name="crm_dias" onchange="this.form.submit()">
      <option value="0">Todos</option>
      <?php foreach ({crmIntervalosDias} as $crmRow) { ?>
        <option value="<?php echo (int)$crmRow[0]; ?>" <?php echo ((int)$crmRow[0] === $crmDias ? 'selected' : ''); ?>><?php echo htmlspecialchars($crmRow[1], ENT_QUOTES, 'UTF-8'); ?></option>
      <?php } ?>
    </select></div>
    <div class="crm-period-row">
      <div class="crm-filter"><label>Período - De</label><input type="date" name="crm_data_inicio" value="<?php echo htmlspecialchars($crmDataInicio, ENT_QUOTES, 'UTF-8'); ?>"></div>
      <div class="crm-filter"><label>Período - Até</label><input type="date" name="crm_data_fim" value="<?php echo htmlspecialchars($crmDataFim, ENT_QUOTES, 'UTF-8'); ?>"></div>
      <div class="crm-filter crm-filter-period-actions"><button type="submit" class="crm-apply-period">Aplicar período</button><button type="button" onclick="document.querySelector('[name=crm_data_inicio]').value='';document.querySelector('[name=crm_data_fim]').value='';this.form.submit();">Limpar</button></div>
    </div>
  </form>

  <div class="crm-legend">
    <strong>Termômetro:</strong>
    <span class="crm-legend-item"><i class="crm-dot crm-green"></i>0–2 dias</span>
    <span class="crm-legend-item"><i class="crm-dot crm-yellow"></i>3–4 dias</span>
    <span class="crm-legend-item"><i class="crm-dot crm-orange"></i>5–6 dias</span>
    <span class="crm-legend-item"><i class="crm-dot crm-red"></i>7+ dias</span>
    <span style="color:#64748b">Termômetro positivo permanece verde.</span>
  </div>
  <div id="crm-columns" class="crm-columns"></div>
</div>

<div id="crm-modal" class="crm-modal" onclick="if(event.target===this)crmCloseModal()">
  <div class="crm-modal-box">
    <iframe id="crm-modal-frame"></iframe>
  </div>
</div>

<script>
(function(){
  const boards = <?php echo $crmJsonBoards ?: '[]'; ?>;
  const filters = <?php echo $crmJsonFilters ?: '{}'; ?>;
  const container = document.getElementById('crm-columns');

  function date(v){if(!v)return '—';const d=new Date(String(v).replace(' ','T'));if(isNaN(d))return String(v);return d.toLocaleDateString('pt-BR');}
  function escapeHtml(v){return String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
  function render(){
    container.innerHTML='';
    boards.forEach(board=>{
      const col=document.createElement('section');
      col.className='crm-column';
      col.dataset.status=board.status_id;
      col.innerHTML='<header class="crm-column-head"><div class="crm-column-title"><span>'+escapeHtml(board.name)+'</span><span>'+board.cards.length+'</span></div></header><div class="crm-card-list" data-status="'+board.status_id+'"></div>';
      const list=col.querySelector('.crm-card-list');
      board.cards.forEach(card=>{
        const el=document.createElement('article');
        el.className='crm-card '+card.color;
        el.draggable=true;
        el.dataset.id=card.id;
        el.innerHTML='<div class="crm-card-title"><span class="crm-card-id">#'+card.id+'</span><span class="crm-title-text">'+escapeHtml(card.title)+'</span><button class="crm-edit-title" type="button" title="Editar título">✎</button></div><div class="crm-card-info"><span class="crm-card-date">'+date(card.date)+'</span><span class="crm-card-date">'+escapeHtml(card.category||'—')+'</span><span class="crm-card-date">'+escapeHtml(card.type||'—')+'</span></div>';
        el.querySelector('.crm-edit-title').addEventListener('click',e=>{e.stopPropagation();crmEditTitle(el,card.title);});
        el.addEventListener('click',e=>{if(e.target.closest('input,button'))return;crmOpenActivity(card.id);});
        el.addEventListener('dragstart',e=>{e.dataTransfer.setData('text/plain',String(card.id));e.dataTransfer.effectAllowed='move';});
        list.appendChild(el);
      });
      list.addEventListener('dragover',e=>{e.preventDefault();list.style.background='#e8f1ff';});
      list.addEventListener('dragleave',()=>list.style.background='');
      list.addEventListener('drop',async e=>{
        e.preventDefault();list.style.background='';
        const id=Number(e.dataTransfer.getData('text/plain'));
        const old=document.querySelector('.crm-card[data-id="'+id+'"]');
        if(!old)return;
        const from=old.closest('.crm-card-list');
        if(from===list)return;
        list.appendChild(old);
        const ok=await crmPost('status',id,board.status_id);
        if(!ok)location.reload();
      });
      if(!board.cards.length)list.innerHTML='<div class="crm-empty">Nenhuma atividade</div>';
      container.appendChild(col);
    });
  }
  async function crmPost(action,id,value){
    const fd=new FormData();fd.append('crm_action',action);fd.append('id',id);fd.append('value',value);
    try{const r=await fetch(location.href,{method:'POST',body:fd,credentials:'same-origin'});const j=await r.json();return !!j.ok;}catch(e){return false;}
  }
  window.crmEditTitle=function(card,title){
    const target=card.querySelector('.crm-title-text');if(!target)return;
    const input=document.createElement('input');input.value=title;
    target.replaceWith(input);input.focus();input.select();
    const finish=async save=>{
      if(save){const val=input.value.trim();if(val&&val!==title){const ok=await crmPost('title',card.dataset.id,val);if(!ok){alert('Não foi possível salvar o título.');location.reload();return;}target.textContent=val;}}
      input.replaceWith(target);
    };
    input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();finish(true);}if(e.key==='Escape')finish(false);});
    input.addEventListener('blur',()=>finish(true),{once:true});
  };
  window.crmOpenActivity=function(id){
    const modal=document.getElementById('crm-modal');document.getElementById('crm-modal-frame').src='../AtividadeRegistro/?idAtiv='+encodeURIComponent(id);
    modal.classList.add('open');
  };
  window.crmCloseModal=function(){document.getElementById('crm-modal').classList.remove('open');document.getElementById('crm-modal-frame').src='';};
  render();
})();
</script>
<?php
