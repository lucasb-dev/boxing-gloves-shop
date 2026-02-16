<?php
/**
 * Page Panier - Gestion du panier d'achat
 * Permet de visualiser, modifier et valider les articles du panier
 */

session_start();
require_once '../config/database.php';

// Vérifier que l'utilisateur est connecté
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = 'panier.php';
    redirect('connexion.php');
}

$message = '';
$error = '';

// Traitement des actions sur le panier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Supprimer un article du panier
    if (isset($_POST['supprimer'])) {
        $product_id = intval($_POST['product_id']);
        if (isset($_SESSION['panier'][$product_id])) {
            unset($_SESSION['panier'][$product_id]);
            $message = "Article supprimé du panier.";
        }
    }
    
    // Vider le panier
    if (isset($_POST['vider_panier'])) {
        $_SESSION['panier'] = [];
        $message = "Panier vidé avec succès.";
    }
    
    // Mettre à jour la quantité
    if (isset($_POST['update_quantite'])) {
        $product_id = intval($_POST['product_id']);
        $nouvelle_quantite = intval($_POST['quantite']);
        
        if (isset($_SESSION['panier'][$product_id])) {
            // Vérifier le stock disponible
            $stmt = $pdo->prepare("SELECT s.quantite FROM stock s WHERE s.id_item = ?");
            $stmt->execute([$product_id]);
            $stock = $stmt->fetch();
            
            if ($nouvelle_quantite <= 0) {
                unset($_SESSION['panier'][$product_id]);
                $message = "Article supprimé du panier.";
            } elseif ($nouvelle_quantite > $stock['quantite']) {
                $error = "Stock insuffisant. Maximum disponible : " . $stock['quantite'];
            } else {
                $_SESSION['panier'][$product_id]['quantite'] = $nouvelle_quantite;
                $message = "Quantité mise à jour.";
            }
        }
    }
    
    // Valider la commande
    if (isset($_POST['valider_commande'])) {
        if (empty($_SESSION['panier'])) {
            $error = "Votre panier est vide.";
        } else {
            try {
                // Démarrer une transaction
                $pdo->beginTransaction();
                
                $total = 0;
                $user_id = $_SESSION['user_id'];
                
                // Insérer chaque article dans la table orders
                foreach ($_SESSION['panier'] as $product_id => $item) {
                    // Vérifier le stock
                    $stmt = $pdo->prepare("SELECT quantite FROM stock WHERE id_item = ?");
                    $stmt->execute([$product_id]);
                    $stock = $stmt->fetch();
                    
                    if ($stock['quantite'] < $item['quantite']) {
                        throw new Exception("Stock insuffisant pour " . $item['nom']);
                    }
                    
                    // Insérer la commande
                    $stmt = $pdo->prepare("
                        INSERT INTO orders (id_user, id_item, quantite, prix_unitaire) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $user_id,
                        $product_id,
                        $item['quantite'],
                        $item['prix']
                    ]);
                    
                    // Mettre à jour le stock
                    $stmt = $pdo->prepare("
                        UPDATE stock 
                        SET quantite = quantite - ? 
                        WHERE id_item = ?
                    ");
                    $stmt->execute([$item['quantite'], $product_id]);
                    
                    $total += $item['prix'] * $item['quantite'];
                }
                
                // Récupérer les informations de facturation de l'utilisateur
                $stmt = $pdo->prepare("SELECT adresse, ville, code_postal FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user_info = $stmt->fetch();
                
                // Créer la facture
                $stmt = $pdo->prepare("
                    INSERT INTO invoice (id_user, montant, adresse_facturation, ville, code_postal, statut) 
                    VALUES (?, ?, ?, ?, ?, 'payee')
                ");
                $stmt->execute([
                    $user_id,
                    $total,
                    $user_info['adresse'],
                    $user_info['ville'],
                    $user_info['code_postal']
                ]);
                
                // Valider la transaction
                $pdo->commit();
                
                // Vider le panier
                $_SESSION['panier'] = [];
                
                $message = "Commande validée avec succès ! Montant total : " . number_format($total, 2) . " €";
                
            } catch(Exception $e) {
                // Annuler la transaction en cas d'erreur
                $pdo->rollBack();
                $error = "Erreur lors de la validation : " . $e->getMessage();
            }
        }
    }
}

// Calculer le total du panier
$total_panier = 0;
if (isset($_SESSION['panier']) && !empty($_SESSION['panier'])) {
    foreach ($_SESSION['panier'] as $item) {
        $total_panier += $item['prix'] * $item['quantite'];
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-shopping-cart"></i> Mon Panier
        </h1>
    </div>
</div>

<!-- Messages -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (empty($_SESSION['panier'])): ?>
    <!-- Panier vide -->
    <div class="row">
        <div class="col-md-6 mx-auto text-center">
            <div class="card">
                <div class="card-body py-5">
                    <i class="fas fa-shopping-cart fa-5x text-muted mb-4"></i>
                    <h3>Votre panier est vide</h3>
                    <p class="text-muted">Découvrez nos produits et ajoutez-les à votre panier.</p>
                    <a href="articles.php" class="btn btn-primary mt-3">
                        <i class="fas fa-shopping-bag"></i> Voir nos produits
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Articles du panier -->
    <div class="row">
        <div class="col-lg-8">
            <?php foreach ($_SESSION['panier'] as $product_id => $item): ?>
                <div class="cart-item" data-price="<?php echo $item['prix']; ?>">
                    <div class="row align-items-center">
                        <!-- Image -->
                        <div class="col-md-2">
                            <?php 
                            $image_path = '../assets/images/products/' . $item['image'];
                            if (file_exists($image_path)) {
                                echo '<img src="' . $image_path . '" class="img-fluid rounded" alt="' . htmlspecialchars($item['nom']) . '">';
                            } else {
                                echo '<img src="https://via.placeholder.com/100?text=Produit" class="img-fluid rounded" alt="' . htmlspecialchars($item['nom']) . '">';
                            }
                            ?>
                        </div>
                        
                        <!-- Détails -->
                        <div class="col-md-4">
                            <h5><?php echo htmlspecialchars($item['nom']); ?></h5>
                            <p class="text-muted mb-0">Prix unitaire : <?php echo number_format($item['prix'], 2); ?> €</p>
                        </div>
                        
                        <!-- Quantité -->
                        <div class="col-md-3">
                            <form method="POST" action="" class="d-flex align-items-center">
                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                <input type="number" name="quantite" class="form-control quantity-input" 
                                       value="<?php echo $item['quantite']; ?>" min="1" style="width: 80px;">
                                <button type="submit" name="update_quantite" class="btn btn-sm btn-outline-primary ms-2">
                                    <i class="fas fa-sync"></i>
                                </button>
                            </form>
                        </div>
                        
                        <!-- Total et actions -->
                        <div class="col-md-3 text-end">
                            <p class="h5 mb-2">
                                <?php echo number_format($item['prix'] * $item['quantite'], 2); ?> €
                            </p>
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                <button type="submit" name="supprimer" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Bouton vider le panier -->
            <div class="text-end mt-3">
                <form method="POST" action="" class="d-inline">
                    <button type="submit" name="vider_panier" class="btn btn-outline-danger"
                            onclick="return confirm('Êtes-vous sûr de vouloir vider votre panier ?');">
                        <i class="fas fa-trash-alt"></i> Vider le panier
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Récapitulatif -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Récapitulatif</h4>
                    <hr>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Sous-total</span>
                        <strong><?php echo number_format($total_panier, 2); ?> €</strong>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Livraison</span>
                        <strong class="text-success">Gratuite</strong>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between mb-4">
                        <h5>Total</h5>
                        <h5 class="text-danger" id="cart-total"><?php echo number_format($total_panier, 2); ?> €</h5>
                    </div>
                    
                    <form method="POST" action="">
                        <button type="submit" name="valider_commande" class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-check"></i> Valider la commande
                        </button>
                    </form>
                    
                    <a href="articles.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left"></i> Continuer mes achats
                    </a>
                    
                    <div class="alert alert-info mt-3 mb-0 small">
                        <i class="fas fa-truck"></i> Livraison gratuite pour toute commande !
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>