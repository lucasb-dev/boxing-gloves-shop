<?php
/**
 * Page Produit - Fiche détaillée d'un produit
 * Permet de voir tous les détails et d'ajouter au panier
 */

session_start();
require_once '../config/database.php';

$message = '';
$error = '';

// Vérifier si un ID de produit est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: articles.php");
    exit();
}

$product_id = intval($_GET['id']);

// Récupérer les informations du produit
try {
    $stmt = $pdo->prepare("
        SELECT i.*, s.quantite 
        FROM items i 
        LEFT JOIN stock s ON i.id = s.id_item 
        WHERE i.id = ?
    ");
    $stmt->execute([$product_id]);
    $produit = $stmt->fetch();
    
    if (!$produit) {
        header("Location: articles.php");
        exit();
    }
} catch(PDOException $e) {
    $error = "Erreur lors du chargement du produit.";
}

// Traitement de l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_panier'])) {
    if (!is_logged_in()) {
        $error = "Vous devez être connecté pour ajouter des articles au panier.";
    } else {
        $quantite = intval($_POST['quantite'] ?? 1);
        
        // Vérifier le stock disponible
        if ($quantite > $produit['quantite']) {
            $error = "Quantité demandée supérieure au stock disponible.";
        } elseif ($quantite <= 0) {
            $error = "Quantité invalide.";
        } else {
            // Initialiser le panier s'il n'existe pas
            if (!isset($_SESSION['panier'])) {
                $_SESSION['panier'] = [];
            }
            
            // Ajouter ou mettre à jour la quantité dans le panier
            if (isset($_SESSION['panier'][$product_id])) {
                $_SESSION['panier'][$product_id]['quantite'] += $quantite;
            } else {
                $_SESSION['panier'][$product_id] = [
                    'nom' => $produit['nom'],
                    'prix' => $produit['prix'],
                    'quantite' => $quantite,
                    'image' => $produit['image']
                ];
            }
            
            $message = "Produit ajouté au panier avec succès !";
        }
    }
}

include '../includes/header.php';
?>

<!-- Message de confirmation ou d'erreur -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        <a href="panier.php" class="alert-link">Voir mon panier</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Fil d'Ariane -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="../index.php">Accueil</a></li>
        <li class="breadcrumb-item"><a href="articles.php">Articles</a></li>
        <li class="breadcrumb-item active"><?php echo htmlspecialchars($produit['nom']); ?></li>
    </ol>
</nav>

<!-- Détails du produit -->
<div class="row">
    <!-- Image du produit -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <?php 
            $image_path = '../assets/images/products/' . $produit['image'];
            if (file_exists($image_path)) {
                echo '<img src="' . $image_path . '" class="card-img-top" alt="' . htmlspecialchars($produit['nom']) . '">';
            } else {
                echo '<img src="https://via.placeholder.com/600x500?text=' . urlencode($produit['nom']) . '" class="card-img-top" alt="' . htmlspecialchars($produit['nom']) . '">';
            }
            ?>
        </div>
    </div>
    
    <!-- Informations du produit -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <span class="badge badge-category"><?php echo htmlspecialchars($produit['categorie']); ?></span>
                </div>
                
                <h1 class="card-title h2 mb-3"><?php echo htmlspecialchars($produit['nom']); ?></h1>
                
                <div class="product-price mb-3">
                    <?php echo number_format($produit['prix'], 2); ?> €
                </div>
                
                <!-- État du stock -->
                <div class="mb-4">
                    <?php
                    if ($produit['quantite'] > 10) {
                        echo '<span class="badge badge-stock-ok fs-6">
                                <i class="fas fa-check-circle"></i> En stock (' . $produit['quantite'] . ' disponibles)
                              </span>';
                    } elseif ($produit['quantite'] > 0) {
                        echo '<span class="badge badge-stock-low fs-6">
                                <i class="fas fa-exclamation-triangle"></i> Stock limité (' . $produit['quantite'] . ' restants)
                              </span>';
                    } else {
                        echo '<span class="badge badge-stock-out fs-6">
                                <i class="fas fa-times-circle"></i> Rupture de stock
                              </span>';
                    }
                    ?>
                </div>
                
                <hr>
                
                <!-- Caractéristiques -->
                <h5 class="mb-3">Caractéristiques</h5>
                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between">
                        <span><i class="fas fa-tag text-danger"></i> Marque</span>
                        <strong><?php echo htmlspecialchars($produit['marque']); ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><i class="fas fa-weight-hanging text-danger"></i> Poids</span>
                        <strong><?php echo htmlspecialchars($produit['poids']); ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><i class="fas fa-ruler text-danger"></i> Taille</span>
                        <strong><?php echo htmlspecialchars($produit['taille']); ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><i class="fas fa-palette text-danger"></i> Couleur</span>
                        <strong><?php echo htmlspecialchars($produit['couleur']); ?></strong>
                    </li>
                </ul>
                
                <!-- Formulaire d'ajout au panier -->
                <?php if ($produit['quantite'] > 0): ?>
                    <form method="POST" action="">
                        <div class="input-group mb-3">
                            <span class="input-group-text">Quantité</span>
                            <input type="number" name="quantite" class="form-control" 
                                   value="1" min="1" max="<?php echo $produit['quantite']; ?>" required>
                            <button type="submit" name="ajouter_panier" class="btn btn-primary">
                                <i class="fas fa-cart-plus"></i> Ajouter au panier
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary w-100" disabled>
                        <i class="fas fa-times"></i> Produit indisponible
                    </button>
                <?php endif; ?>
                
                <?php if (!is_logged_in()): ?>
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i>
                        <a href="connexion.php">Connectez-vous</a> pour ajouter cet article au panier.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Description complète -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title">Description</h3>
                <p class="card-text"><?php echo nl2br(htmlspecialchars($produit['description'])); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Produits similaires -->
<div class="row mt-5">
    <div class="col-12">
        <h3 class="mb-4">Produits similaires</h3>
    </div>
    
    <?php
    // Récupérer 4 produits de la même catégorie
    try {
        $stmt = $pdo->prepare("
            SELECT i.*, s.quantite 
            FROM items i 
            LEFT JOIN stock s ON i.id = s.id_item 
            WHERE i.categorie = ? AND i.id != ? 
            ORDER BY RAND() 
            LIMIT 4
        ");
        $stmt->execute([$produit['categorie'], $product_id]);
        $produits_similaires = $stmt->fetchAll();
        
        foreach ($produits_similaires as $similaire):
    ?>
        <div class="col-md-3 mb-4">
            <div class="card product-card h-100">
                <?php 
                $image_path = '../assets/images/products/' . $similaire['image'];
                if (file_exists($image_path)) {
                    echo '<img src="' . $image_path . '" class="card-img-top" alt="' . htmlspecialchars($similaire['nom']) . '">';
                } else {
                    echo '<img src="https://via.placeholder.com/300x250?text=' . urlencode($similaire['nom']) . '" class="card-img-top" alt="' . htmlspecialchars($similaire['nom']) . '">';
                }
                ?>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($similaire['nom']); ?></h5>
                    <p class="product-price"><?php echo number_format($similaire['prix'], 2); ?> €</p>
                    <a href="produit.php?id=<?php echo $similaire['id']; ?>" class="btn btn-primary w-100">
                        <i class="fas fa-eye"></i> Voir
                    </a>
                </div>
            </div>
        </div>
    <?php 
        endforeach;
    } catch(PDOException $e) {
        // Ignorer les erreurs silencieusement
    }
    ?>
</div>

<?php include '../includes/footer.php'; ?>