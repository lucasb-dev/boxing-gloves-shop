<?php
/**
 * Page Articles - Catalogue des produits
 * Affiche tous les produits disponibles avec possibilité de filtrage
 */

session_start();
require_once '../config/database.php';

// Récupération des filtres
$categorie_filter = $_GET['categorie'] ?? '';
$search = $_GET['search'] ?? '';

// Construction de la requête SQL avec filtres
$sql = "
    SELECT i.*, s.quantite 
    FROM items i 
    LEFT JOIN stock s ON i.id = s.id_item 
    WHERE 1=1
";

$params = [];

if (!empty($categorie_filter)) {
    $sql .= " AND i.categorie = ?";
    $params[] = $categorie_filter;
}

if (!empty($search)) {
    $sql .= " AND (i.nom LIKE ? OR i.description LIKE ? OR i.marque LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " ORDER BY i.date_publication DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $produits = $stmt->fetchAll();
} catch(PDOException $e) {
    $produits = [];
    $error = "Erreur lors du chargement des produits.";
}

include '../includes/header.php';
?>

<!-- Header de la boutique -->
<div class="boutique-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-12">
                <span class="section-label">Notre Collection</span>
                <h1 class="boutique-title">BOUTIQUE</h1>
                <p class="boutique-subtitle">Équipements professionnels sélectionnés pour vous</p>
            </div>
        </div>
    </div>
</div>

<div class="container mt-4">

<!-- Barre de recherche -->
<div class="search-bar-container mb-4">
    <form method="GET" action="" class="search-form">
        <div class="search-wrapper">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Rechercher un produit, une marque..."
                   value="<?php echo htmlspecialchars($search); ?>"
                   id="search-input">
            <?php if (!empty($categorie_filter)): ?>
                <input type="hidden" name="categorie" value="<?php echo htmlspecialchars($categorie_filter); ?>">
            <?php endif; ?>
            <button type="submit" class="search-btn">Rechercher</button>
        </div>
    </form>
</div>

<!-- Filtres catégories -->
<div class="filter-bar mb-4">
    <div class="filter-label">
        <i class="fas fa-sliders-h me-2"></i> FILTRER
    </div>
    <div class="filter-buttons">
        <a href="/boxing-gloves-shop/pages/articles.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php echo empty($categorie_filter) ? 'active' : ''; ?>">
            <i class="fas fa-th me-1"></i> Tout
        </a>
        <a href="/boxing-gloves-shop/pages/articles.php?categorie=entrainement<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php echo $categorie_filter === 'entrainement' ? 'active' : ''; ?>">
            <i class="fas fa-dumbbell me-1"></i> Entraînement
        </a>
        <a href="/boxing-gloves-shop/pages/articles.php?categorie=competition<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php echo $categorie_filter === 'competition' ? 'active' : ''; ?>">
            <i class="fas fa-trophy me-1"></i> Compétition
        </a>
        <a href="/boxing-gloves-shop/pages/articles.php?categorie=sac<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php echo $categorie_filter === 'sac' ? 'active' : ''; ?>">
            <i class="fas fa-fist-raised me-1"></i> Sac de frappe
        </a>
        <a href="/boxing-gloves-shop/pages/articles.php?categorie=mma<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php echo $categorie_filter === 'mma' ? 'active' : ''; ?>">
            <i class="fas fa-hand-rock me-1"></i> MMA
        </a>
        <a href="/boxing-gloves-shop/pages/articles.php?categorie=accessoires<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
           class="filter-btn <?php echo $categorie_filter === 'accessoires' ? 'active' : ''; ?>">
            <i class="fas fa-box me-1"></i> Accessoires
        </a>
    </div>

    <!-- Résultats count -->
    <div class="results-count">
        <?php echo count($produits); ?> produit<?php echo count($produits) > 1 ? 's' : ''; ?>
    </div>
</div>

<!-- Tag filtre actif -->
<?php if (!empty($categorie_filter) || !empty($search)): ?>
    <div class="active-filters mb-3">
        <span class="active-filter-label"><i class="fas fa-filter me-1"></i> Filtres actifs :</span>
        <?php if (!empty($categorie_filter)): ?>
            <span class="active-filter-tag">
                <?php echo htmlspecialchars($categorie_filter); ?>
                <a href="/boxing-gloves-shop/pages/articles.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>" class="remove-filter">
                    <i class="fas fa-times"></i>
                </a>
            </span>
        <?php endif; ?>
        <?php if (!empty($search)): ?>
            <span class="active-filter-tag">
                "<?php echo htmlspecialchars($search); ?>"
                <a href="/boxing-gloves-shop/pages/articles.php<?php echo !empty($categorie_filter) ? '?categorie=' . urlencode($categorie_filter) : ''; ?>" class="remove-filter">
                    <i class="fas fa-times"></i>
                </a>
            </span>
        <?php endif; ?>
        <a href="/boxing-gloves-shop/pages/articles.php" class="clear-all-filters">
            <i class="fas fa-times me-1"></i> Tout effacer
        </a>
    </div>
<?php endif; ?>

<!-- Liste des produits -->
<div class="row">
    <?php if (count($produits) > 0): ?>
        <?php foreach ($produits as $produit): ?>
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card product-card h-100">
                    <?php 
                    // Affichage de l'image du produit
                    $image_path = '../assets/images/products/' . $produit['image'];
                    if (file_exists($image_path)) {
                        echo '<img src="' . $image_path . '" class="card-img-top" alt="' . htmlspecialchars($produit['nom']) . '">';
                    } else {
                        echo '<img src="https://via.placeholder.com/300x250?text=' . urlencode($produit['nom']) . '" class="card-img-top" alt="' . htmlspecialchars($produit['nom']) . '">';
                    }
                    ?>
                    <div class="card-body d-flex flex-column">
                        <div class="mb-2">
                            <span class="badge badge-category"><?php echo htmlspecialchars($produit['categorie']); ?></span>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($produit['marque']); ?></span>
                        </div>
                        
                        <h5 class="card-title"><?php echo htmlspecialchars($produit['nom']); ?></h5>
                        
                        <p class="card-text text-muted small flex-grow-1">
                            <?php echo htmlspecialchars(substr($produit['description'], 0, 100)) . '...'; ?>
                        </p>
                        
                        <div class="mb-2">
                            <span class="text-muted small">
                                <i class="fas fa-weight-hanging"></i> <?php echo htmlspecialchars($produit['poids']); ?>
                            </span>
                            <span class="text-muted small ms-2">
                                <i class="fas fa-palette"></i> <?php echo htmlspecialchars($produit['couleur']); ?>
                            </span>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="product-price"><?php echo number_format($produit['prix'], 2); ?> €</span>
                            <?php
                            // Badge de stock
                            if ($produit['quantite'] > 10) {
                                echo '<span class="badge badge-stock-ok">En stock</span>';
                            } elseif ($produit['quantite'] > 0) {
                                echo '<span class="badge badge-stock-low">Stock limité</span>';
                            } else {
                                echo '<span class="badge badge-stock-out">Rupture</span>';
                            }
                            ?>
                        </div>
                        
                        <a href="produit.php?id=<?php echo $produit['id']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-eye"></i> Voir le produit
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="empty-state text-center py-5">
                <i class="fas fa-search fa-4x mb-3" style="color: #333;"></i>
                <h3 style="font-family: 'Oswald', sans-serif; letter-spacing: 2px;">AUCUN RÉSULTAT</h3>
                <p style="color: #666;">Aucun produit ne correspond à vos critères.</p>
                <a href="/boxing-gloves-shop/pages/articles.php" class="btn-rouge mt-2">
                    <i class="fas fa-redo me-2"></i> Voir tous les produits
                </a>
            </div>
        </div>
    <?php endif; ?>
</div><!-- fin row produits -->

</div><!-- fin container -->

<?php include '../includes/footer.php'; ?>