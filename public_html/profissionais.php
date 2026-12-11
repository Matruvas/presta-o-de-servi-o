<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/public_data.php';

$query = trim((string) ($_GET['q'] ?? ''));
$neighborhood = trim((string) ($_GET['bairro'] ?? ''));
$city = trim((string) ($_GET['cidade'] ?? ''));
$categorySlug = trim((string) ($_GET['categoria'] ?? ''));
$sort = (string) ($_GET['ordem'] ?? 'avaliacao');
$pageNumber = max(1, filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
$perPage = 12;
$professionals = [];
$categories = [];
$totalResults = 0;
$totalPages = 1;
$databaseError = false;

try {
    $database = getDatabaseConnection();

    $categories = $database->query(
        "SELECT id, name, slug FROM categories WHERE status = 'active' ORDER BY sort_order, name"
    )->fetchAll();

    $sql = "SELECT p.id, p.professional_name, p.slug, p.neighborhood, p.city,
                   p.average_rating, p.review_count,
                   COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
            FROM professionals p
            INNER JOIN users public_user ON public_user.id = p.user_id
                AND public_user.status = 'active' AND public_user.role = 'professional'
            LEFT JOIN professional_categories pc ON pc.professional_id = p.id
            LEFT JOIN categories c ON c.id = pc.category_id
            WHERE p.status = 'approved' AND p.is_available = 1";
    $parameters = [];

    if ($query !== '') {
        $sql .= " AND (p.professional_name LIKE :query_name OR p.description LIKE :query_description
                  OR c.name LIKE :query_category
                  OR EXISTS (
                      SELECT 1 FROM services service_search
                      WHERE service_search.professional_id = p.id
                        AND service_search.status = 'active'
                        AND (service_search.title LIKE :query_service_title OR service_search.description LIKE :query_service_description)
                  ))";
        $parameters['query_name'] = '%' . $query . '%';
        $parameters['query_description'] = '%' . $query . '%';
        $parameters['query_category'] = '%' . $query . '%';
        $parameters['query_service_title'] = '%' . $query . '%';
        $parameters['query_service_description'] = '%' . $query . '%';
    }

    if ($neighborhood !== '') {
        $sql .= " AND p.neighborhood LIKE :neighborhood";
        $parameters['neighborhood'] = '%' . $neighborhood . '%';
    }

    if ($city !== '') {
        $sql .= " AND p.city LIKE :city";
        $parameters['city'] = '%' . $city . '%';
    }

    if ($categorySlug !== '') {
        $sql .= " AND EXISTS (
            SELECT 1 FROM professional_categories pc_filter
            INNER JOIN categories cf ON cf.id = pc_filter.category_id
            WHERE pc_filter.professional_id = p.id AND cf.slug = :category_slug
        )";
        $parameters['category_slug'] = $categorySlug;
    }

    $countSql = "SELECT COUNT(DISTINCT p.id)
                 FROM professionals p
                 INNER JOIN users public_user ON public_user.id = p.user_id
                     AND public_user.status = 'active' AND public_user.role = 'professional'
                 LEFT JOIN professional_categories pc ON pc.professional_id = p.id
                 LEFT JOIN categories c ON c.id = pc.category_id
                 WHERE p.status = 'approved' AND p.is_available = 1";

    if ($query !== '') {
        $countSql .= " AND (p.professional_name LIKE :query_name OR p.description LIKE :query_description
                       OR c.name LIKE :query_category
                       OR EXISTS (
                           SELECT 1 FROM services service_count
                           WHERE service_count.professional_id = p.id
                             AND service_count.status = 'active'
                             AND (service_count.title LIKE :query_service_title OR service_count.description LIKE :query_service_description)
                       ))";
    }
    if ($neighborhood !== '') {
        $countSql .= " AND p.neighborhood LIKE :neighborhood";
    }
    if ($city !== '') {
        $countSql .= " AND p.city LIKE :city";
    }
    if ($categorySlug !== '') {
        $countSql .= " AND EXISTS (
            SELECT 1 FROM professional_categories pc_count
            INNER JOIN categories cf_count ON cf_count.id = pc_count.category_id
            WHERE pc_count.professional_id = p.id AND cf_count.slug = :category_slug
        )";
    }

    $sql .= " GROUP BY p.id";

    $orderClause = match ($sort) {
        'nome' => 'p.professional_name ASC',
        'mais-avaliados' => 'p.review_count DESC, p.average_rating DESC',
        default => 'p.average_rating DESC, p.review_count DESC',
    };

    $countStatement = $database->prepare($countSql);
    $countStatement->execute($parameters);
    $totalResults = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalResults / $perPage));
    $pageNumber = min($pageNumber, $totalPages);

    $offset = ($pageNumber - 1) * $perPage;
    $sql .= ' ORDER BY ' . $orderClause . ' LIMIT :limit OFFSET :offset';
    $parameters['limit'] = $perPage;
    $parameters['offset'] = $offset;

    $statement = $database->prepare($sql);
    foreach ($parameters as $key => $value) {
        $statement->bindValue(
            ':' . $key,
            $value,
            in_array($key, ['limit', 'offset'], true) ? PDO::PARAM_INT : PDO::PARAM_STR
        );
    }
    $statement->execute();
    $professionals = $statement->fetchAll();
} catch (Throwable $exception) {
    $databaseError = true;
    error_log('[profissionais] ' . $exception->getMessage());
}

$pageTitle = 'Encontrar profissionais | ' . $appConfig['name'];
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-heading">Encontrar profissionais</h1>
                <p>Use os filtros para localizar serviços em sua região.</p>
            </div>
        </div>

        <form class="search-filters" action="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>" method="get" role="search">
            <label>
                <span>Nome ou serviço</span>
                <span class="filter-input"><?= iconSvg('search') ?><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: eletricista"></span>
            </label>
            <label>
                <span>Cidade</span>
                <span class="filter-input"><?= iconSvg('map-pin') ?><input type="text" name="cidade" value="<?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?>" placeholder="Sua cidade"></span>
            </label>
            <label>
                <span>Categoria</span>
                <select name="categoria">
                    <option value="">Todas as categorias</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= htmlspecialchars((string) $category['slug'], ENT_QUOTES, 'UTF-8') ?>" <?= $categorySlug === (string) $category['slug'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Ordenar por</span>
                <select name="ordem">
                    <option value="avaliacao" <?= $sort === 'avaliacao' ? 'selected' : '' ?>>Melhor avaliação</option>
                    <option value="mais-avaliados" <?= $sort === 'mais-avaliados' ? 'selected' : '' ?>>Mais avaliados</option>
                    <option value="nome" <?= $sort === 'nome' ? 'selected' : '' ?>>Nome A-Z</option>
                </select>
            </label>
            <input type="hidden" name="bairro" value="<?= htmlspecialchars($neighborhood, ENT_QUOTES, 'UTF-8') ?>">
            <button class="button button-primary" type="submit">Pesquisar</button>
            <?php if ($query !== '' || $city !== '' || $neighborhood !== '' || $categorySlug !== '' || $sort !== 'avaliacao'): ?>
                <a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Limpar filtros</a>
            <?php endif; ?>
        </form>

        <?php if ($databaseError): ?>
            <div class="form-alert form-alert-error" role="alert">Não foi possível consultar os profissionais neste momento.</div>
        <?php endif; ?>

        <p class="results-count"><?= $totalResults === 1 ? '1 profissional encontrado' : $totalResults . ' profissionais encontrados' ?></p>
        <div class="professional-grid" style="margin-top: 30px;">
            <?php if ($professionals === []): ?>
                <div class="empty-state">
                    <div class="empty-state-inner">
                        <span class="empty-state-icon"><?= iconSvg('search') ?></span>
                        <h3>Nenhum profissional encontrado</h3>
                        <p>Amplie os filtros ou aguarde novos perfis aprovados pela plataforma.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($professionals as $professional): ?>
                    <?php require __DIR__ . '/../app/views/partials/professional-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Paginação dos profissionais">
                <?php for ($pageLink = 1; $pageLink <= $totalPages; $pageLink++): ?>
                    <?php
                    $queryParams = [
                        'q' => $query,
                        'cidade' => $city,
                        'bairro' => $neighborhood,
                        'categoria' => $categorySlug,
                        'ordem' => $sort,
                        'pagina' => (string) $pageLink,
                    ];
                    $queryString = http_build_query(array_filter($queryParams, static fn ($value) => $value !== ''));
                    ?>
                    <a class="<?= $pageLink === $pageNumber ? 'is-active' : '' ?>" href="<?= htmlspecialchars(appUrl('/profissionais.php?' . $queryString), ENT_QUOTES, 'UTF-8') ?>" <?= $pageLink === $pageNumber ? 'aria-current="page"' : '' ?>><?= $pageLink ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
