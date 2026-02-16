<?php
/**
 * Page d'accueil du site Boxing Gloves Shop
 */

// Démarrer la session
session_start();

// Inclure la configuration de la base de données
require_once 'config/database.php';

// Inclure le header
include 'includes/header.php';

// Récupérer les 4 derniers produits pour la section "Produits en vedette"
try {
    $stmt = $pdo->query("
        SELECT i.*, s.quantite 
        FROM items i 
        LEFT JOIN stock s ON i.id = s.id_item 
        ORDER BY i.date_publication DESC 
        LIMIT 4
    ");
    $produits_vedette = $stmt->fetchAll();
} catch(PDOException $e) {
    $produits_vedette = [];
}
?>

<!-- Section Hero -->
<div class="hero-section">
    <div>
        <h1><i class="fas fa-boxing-glove"></i> BOXING GLOVES SHOP</h1>
        <p class="lead">Votre spécialiste en équipements de boxe professionnels</p>
        <a href="pages/articles.php" class="btn btn-primary btn-lg mt-3">
            <i class="fas fa-shopping-bag"></i> Découvrir nos produits
        </a>
    </div>
</div>

<!-- Section Bienvenue -->
<div class="row mb-5">
    <div class="col-lg-8 mx-auto text-center">
        <h2 class="mb-4">Bienvenue chez Boxing Gloves Shop</h2>
        <p class="lead">
            Nous sommes passionnés par la boxe et nous nous engageons à vous fournir 
            les meilleurs équipements pour votre entraînement et vos compétitions. 
            Découvrez notre sélection de gants de boxe de qualité professionnelle.
        </p>
    </div>
</div>

<!-- Section Catégories -->
<div class="row mb-5">
    <div class="col-12">
        <h2 class="text-center mb-4">Nos Catégories</h2>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-dumbbell fa-3x text-danger mb-3"></i>
                <h5 class="card-title">Entraînement</h5>
                <p class="card-text">Gants pour vos sessions d'entraînement</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-trophy fa-3x text-warning mb-3"></i>
                <h5 class="card-title">Compétition</h5>
                <p class="card-text">Gants professionnels pour compétitions</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-fist-raised fa-3x text-primary mb-3"></i>
                <h5 class="card-title">Sac de frappe</h5>
                <p class="card-text">Gants spéciaux pour sac de frappe</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-hand-rock fa-3x text-success mb-3"></i>
                <h5 class="card-title">MMA</h5>
                <p class="card-text">Équipements pour arts martiaux mixtes</p>
            </div>
        </div>
    </div>
</div>

<!-- Section Produits en vedette -->
<div class="row mb-5">
    <div class="col-12">
        <h2 class="text-center mb-4">Produits en Vedette</h2>
    </div>
    
    <?php if (count($produits_vedette) > 0): ?>
        <?php foreach ($produits_vedette as $produit): ?>
            <div class="col-md-3 mb-4">
                <div class="card product-card">
                    <?php 
                    // Affichage de l'image du produit
                    $image_path = 'assets/images/products/' . $produit['image'];
                    if (file_exists($image_path)) {
                        echo '<img src="' . $image_path . '" class="card-img-top" alt="' . htmlspecialchars($produit['nom']) . '">';
                    } else {
                        echo '<img src="https://via.placeholder.com/300x250?text=' . urlencode($produit['nom']) . '" class="card-img-top" alt="' . htmlspecialchars($produit['nom']) . '">';
                    }
                    ?>
                    <div class="card-body">
                        <span class="badge badge-category mb-2"><?php echo htmlspecialchars($produit['categorie']); ?></span>
                        <h5 class="card-title"><?php echo htmlspecialchars($produit['nom']); ?></h5>
                        <p class="card-text text-muted small">
                            <?php echo htmlspecialchars(substr($produit['description'], 0, 80)) . '...'; ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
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
                        <a href="pages/produit.php?id=<?php echo $produit['id']; ?>" class="btn btn-primary w-100 mt-3">
                            <i class="fas fa-eye"></i> Voir le produit
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center">
            <p class="text-muted">Aucun produit disponible pour le moment.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Section Avantages -->
<div class="row mb-5">
    <div class="col-md-4 text-center mb-3">
        <i class="fas fa-shipping-fast fa-3x text-danger mb-3"></i>
        <h5>Livraison Rapide</h5>
        <p class="text-muted">Livraison gratuite à partir de 50€</p>
    </div>
    <div class="col-md-4 text-center mb-3">
        <i class="fas fa-shield-alt fa-3x text-danger mb-3"></i>
        <h5>Paiement Sécurisé</h5>
        <p class="text-muted">Vos transactions sont protégées</p>
    </div>
    <div class="col-md-4 text-center mb-3">
        <i class="fas fa-headset fa-3x text-danger mb-3"></i>
        <h5>Support Client</h5>
        <p class="text-muted">Service client disponible 7j/7</p>
    </div>
</div>

<?php
// Inclure le footer
include 'includes/footer.php';
?>