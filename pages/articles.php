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

<div class="row">
    <div class="col-12">
        <h1 class="text-center mb-4">
            <i class="fas fa-shopping-bag"></i> Notre Catalogue
        </h1>
    </div>
</div>

<!-- Barre de recherche et filtres -->
<div class="row mb-4">
    <div class="col-md-8 mb-3">
        <form method="GET" action="" class="d-flex">
            <input type="text" name="search" class="form-control" 
                   placeholder="Rechercher un produit..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   id="search-input">
            <button type="submit" class="btn btn-primary ms-2">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>
    <div class="col-md-4 mb-3">
        <form method="GET" action="">
            <select name="categorie" class="form-select" onchange="this.form.submit()">
                <option value="">Toutes les catégories</option>
                <option value="entrainement" <?php echo $categorie_filter === 'entrainement' ? 'selected' : ''; ?>>
                    Entraînement
                </option>
                <option value="competition" <?php echo $categorie_filter === 'competition' ? 'selected' : ''; ?>>
                    Compétition
                </option>
                <option value="sac" <?php echo $categorie_filter === 'sac' ? 'selected' : ''; ?>>
                    Sac de frappe
                </option>
                <option value="mma" <?php echo $categorie_filter === 'mma' ? 'selected' : ''; ?>>
                    MMA
                </option>
                <option value="accessoires" <?php echo $categorie_filter === 'accessoires' ? 'selected' : ''; ?>>
                    Accessoires
                </option>
            </select>
            <?php if (!empty($search)): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Affichage des filtres actifs -->
<?php if (!empty($categorie_filter) || !empty($search)): ?>
    <div class="row mb-3">
        <div class="col-12">
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <span>
                    <i class="fas fa-filter"></i> Filtres actifs : 
                    <?php if (!empty($categorie_filter)): ?>
                        <strong><?php echo htmlspecialchars($categorie_filter); ?></strong>
                    <?php endif; ?>
                    <?php if (!empty($search)): ?>
                        <strong>"<?php echo htmlspecialchars($search); ?>"</strong>
                    <?php endif; ?>
                </span>
                <a href="articles.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times"></i> Effacer les filtres
                </a>
            </div>
        </div>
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
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle"></i>
                Aucun produit ne correspond à vos critères de recherche.
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>