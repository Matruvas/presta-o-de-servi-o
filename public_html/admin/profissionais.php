<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/helpers/icons.php';

$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (mb_strlen($query, 'UTF-8') > 120) {
    $query = mb_substr($query, 0, 120, 'UTF-8');
}
$statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
if (!in_array($statusFilter, ['', 'pending', 'approved', 'rejected', 'blocked'], true)) {
    $statusFilter = '';
}
$pageNumber = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pageNumber = $pageNumber === false ? 1 : (int) $pageNumber;
$perPage = 20;
$where = [];
$parameters = [];
if ($query !== '') {
    $where[] = '(p.professional_name LIKE :name_search OR u.email LIKE :email_search OR p.city LIKE :city_search)';
    $like = '%' . $query . '%';
    $parameters['name_search'] = $like;
    $parameters['email_search'] = $like;
    $parameters['city_search'] = $like;
}
if ($statusFilter !== '') {
    $where[] = 'p.status = :status';
    $parameters['status'] = $statusFilter;
}
$whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
$countStatement = $database->prepare(
    'SELECT COUNT(*) FROM professionals p INNER JOIN users u ON u.id = p.user_id' . $whereSql
);
$countStatement->execute($parameters);
$totalResults = (int) $countStatement->fetchColumn();
$totalPages = max(1, (int) ceil($totalResults / $perPage));
$pageNumber = min($pageNumber, $totalPages);
$offset = ($pageNumber - 1) * $perPage;
$listStatement = $database->prepare(
    'SELECT p.id, p.professional_name, p.city, p.state, p.status, p.average_rating,
            p.review_count, p.created_at, p.rejection_reason, u.email,
            (SELECT COALESCE(GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR \', \'), \'\')
             FROM professional_categories pc
             INNER JOIN categories c ON c.id = pc.category_id
             WHERE pc.professional_id = p.id) AS category_names
     FROM professionals p
     INNER JOIN users u ON u.id = p.user_id
     ' . $whereSql . '
     ORDER BY FIELD(p.status, \'pending\', \'approved\', \'rejected\', \'blocked\'), p.created_at DESC
     LIMIT :limit OFFSET :offset'
);
foreach ($parameters as $key => $value) {
    $listStatement->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStatement->execute();
$professionals = $listStatement->fetchAll();
$statusLabels = ['pending' => 'Pendente', 'approved' => 'Aprovado', 'rejected' => 'Rejeitado', 'blocked' => 'Suspenso'];

$pageTitle = 'Profissionais | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page"><div class="container panel-layout">
    <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
    <section class="panel-content">
        <div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Profissionais</h1></div></div>
        <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form class="search-filters admin-professional-filters" method="get" action="<?= htmlspecialchars(appUrl('/admin/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">
            <label><span>Buscar por nome, e-mail ou cidade</span><span class="filter-input"><?= iconSvg('search') ?><input type="search" name="q" maxlength="120" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nome, e-mail ou cidade"></span></label>
            <label><span>Situação</span><select name="status"><option value="">Todas</option><?php foreach ($statusLabels as $value => $label): ?><option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $statusFilter === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
            <button class="button button-primary" type="submit">Filtrar</button>
            <?php if ($query !== '' || $statusFilter !== ''): ?><a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/admin/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Limpar</a><?php endif; ?>
        </form>
        <p class="results-count"><?= $totalResults === 1 ? '1 profissional encontrado' : $totalResults . ' profissionais encontrados' ?></p>
        <?php if ($professionals === []): ?>
            <div class="empty-state"><div class="empty-state-inner"><h2>Nenhum profissional cadastrado</h2></div></div>
        <?php else: ?>
            <div class="admin-table">
                <?php foreach ($professionals as $professional): ?>
                    <article class="admin-row">
                        <div><h2><?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars((string) ($professional['category_names'] ?: 'Sem categoria'), ENT_QUOTES, 'UTF-8') ?></p><small><?= htmlspecialchars((string) $professional['city'], ENT_QUOTES, 'UTF-8') ?><?= $professional['state'] ? ' · ' . htmlspecialchars((string) $professional['state'], ENT_QUOTES, 'UTF-8') : '' ?> · <?= htmlspecialchars((string) $professional['email'], ENT_QUOTES, 'UTF-8') ?></small><?php if ($professional['status'] === 'rejected' && !empty($professional['rejection_reason'])): ?><p class="admin-rejection-reason"><?= htmlspecialchars((string) $professional['rejection_reason'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?></div>
                        <span class="status-badge status-<?= htmlspecialchars((string) $professional['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$professional['status']] ?? (string) $professional['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <a class="button button-primary button-small" href="<?= htmlspecialchars(appUrl('/admin/profissional.php?id=' . (int) $professional['id']), ENT_QUOTES, 'UTF-8') ?>">Detalhes e moderação</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($totalPages > 1): ?><nav class="pagination" aria-label="Paginação de profissionais"><?php for ($pageLink = 1; $pageLink <= $totalPages; $pageLink++): ?><?php $pageParams = ['pagina' => $pageLink]; if ($query !== '') { $pageParams['q'] = $query; } if ($statusFilter !== '') { $pageParams['status'] = $statusFilter; } ?><a class="<?= $pageLink === $pageNumber ? 'is-active' : '' ?>" href="<?= htmlspecialchars(appUrl('/admin/profissionais.php?' . http_build_query($pageParams)), ENT_QUOTES, 'UTF-8') ?>" <?= $pageLink === $pageNumber ? 'aria-current="page"' : '' ?>><?= $pageLink ?></a><?php endfor; ?></nav><?php endif; ?>
    </section>
</div></main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
