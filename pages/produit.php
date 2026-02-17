<?php
/**
 * Page Produit - Fiche détaillée avec carrousel d'images
 */

session_start();
require_once '../config/database.php';

$message = '';
$error = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: articles.php");
    exit();
}

$product_id = intval($_GET['id']);

// Récupérer le produit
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

    // Récupérer les images supplémentaires
    try {
        $stmt2 = $pdo->prepare("SELECT * FROM product_images WHERE id_item = ? ORDER BY ordre ASC");
        $stmt2->execute([$product_id]);
        $images_sup = $stmt2->fetchAll();
    } catch(PDOException $e) {
        $images_sup = [];
    }

} catch(PDOException $e) {
    $error = "Erreur lors du chargement du produit.";
}

// Construire la liste complète des images pour le carrousel
$toutes_images = [];

// Image principale en premier
$img_principale = '../assets/images/products/' . $produit['image'];
if (file_exists($img_principale)) {
    $toutes_images[] = '/boxing-gloves-shop/assets/images/products/' . $produit['image'];
} else {
    $toutes_images[] = 'https://via.placeholder.com/800x600/1a1a1a/e31010?text=' . urlencode($produit['nom']);
}

// Images supplémentaires
foreach ($images_sup as $img) {
    $chemin = '../assets/images/products/' . $img['image'];
    if (file_exists($chemin)) {
        $toutes_images[] = '/boxing-gloves-shop/assets/images/products/' . $img['image'];
    }
}

// Si pas d'images supplémentaires, générer des placeholders colorés pour demo
if (count($toutes_images) === 1) {
    $toutes_images[] = 'https://via.placeholder.com/800x600/2a0000/e31010?text=' . urlencode($produit['nom']) . '+Vue+2';
    $toutes_images[] = 'https://via.placeholder.com/800x600/0a1a0a/28a745?text=' . urlencode($produit['nom']) . '+Vue+3';
}

// Ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_panier'])) {
    if (!is_logged_in()) {
        $error = "Vous devez être connecté pour ajouter des articles au panier.";
    } else {
        $quantite = intval($_POST['quantite'] ?? 1);
        if ($quantite > $produit['quantite']) {
            $error = "Quantité demandée supérieure au stock disponible.";
        } elseif ($quantite <= 0) {
            $error = "Quantité invalide.";
        } else {
            if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];
            if (isset($_SESSION['panier'][$product_id])) {
                $_SESSION['panier'][$product_id]['quantite'] += $quantite;
            } else {
                $_SESSION['panier'][$product_id] = [
                    'nom'      => $produit['nom'],
                    'prix'     => $produit['prix'],
                    'quantite' => $quantite,
                    'image'    => $produit['image']
                ];
            }
            $message = "Produit ajouté au panier !";
        }
    }
}

include '../includes/header.php';
?>

<div class="produit-page">
    <div class="container py-4">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/boxing-gloves-shop/index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="/boxing-gloves-shop/pages/articles.php">Boutique</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($produit['nom']); ?></li>
            </ol>
        </nav>

        <!-- Alertes -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4">
                <i class="fas fa-check-circle me-2"></i> <?php echo $message; ?>
                <a href="/boxing-gloves-shop/pages/panier.php" class="alert-link ms-2">Voir le panier →</a>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Layout principal -->
        <div class="row g-5">

            <!-- ========== COLONNE GAUCHE : CARROUSEL ========== -->
            <div class="col-lg-6">
                <div class="carrousel-wrapper">

                    <!-- Image principale grande -->
                    <div class="carrousel-main">
                        <div id="mainCarousel" class="carousel slide" data-bs-ride="false">
                            <div class="carousel-inner">
                                <?php foreach ($toutes_images as $index => $img): ?>
                                    <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                        <div class="carousel-img-container">
                                            <img src="<?php echo $img; ?>"
                                                 alt="<?php echo htmlspecialchars($produit['nom']); ?> - Vue <?php echo $index + 1; ?>"
                                                 class="carousel-main-img"
                                                 onclick="openLightbox(<?php echo $index; ?>)">
                                            <div class="zoom-hint"><i class="fas fa-search-plus"></i> Cliquer pour agrandir</div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Contrôles carrousel -->
                            <?php if (count($toutes_images) > 1): ?>
                                <button class="carousel-control-prev carousel-ctrl" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button class="carousel-control-next carousel-ctrl" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            <?php endif; ?>

                            <!-- Compteur -->
                            <div class="carousel-counter">
                                <span id="currentSlide">1</span> / <?php echo count($toutes_images); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Miniatures -->
                    <?php if (count($toutes_images) > 1): ?>
                        <div class="thumbnails-row">
                            <?php foreach ($toutes_images as $index => $img): ?>
                                <div class="thumbnail-item <?php echo $index === 0 ? 'active' : ''; ?>"
                                     onclick="goToSlide(<?php echo $index; ?>)"
                                     data-index="<?php echo $index; ?>">
                                    <img src="<?php echo $img; ?>"
                                         alt="Vue <?php echo $index + 1; ?>">
                                    <div class="thumbnail-overlay"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div><!-- fin carrousel-wrapper -->
            </div>

            <!-- ========== COLONNE DROITE : INFOS PRODUIT ========== -->
            <div class="col-lg-6">
                <div class="produit-infos">

                    <!-- Badge catégorie + marque -->
                    <div class="d-flex gap-2 mb-3">
                        <span class="badge badge-category"><?php echo htmlspecialchars($produit['categorie']); ?></span>
                        <span class="badge badge-marque"><?php echo htmlspecialchars($produit['marque']); ?></span>
                    </div>

                    <!-- Nom du produit -->
                    <h1 class="produit-nom"><?php echo htmlspecialchars($produit['nom']); ?></h1>

                    <!-- Prix -->
                    <div class="produit-prix-bloc">
                        <span class="produit-prix"><?php echo number_format($produit['prix'], 2); ?> €</span>
                        <span class="produit-prix-ttc">TTC, livraison incluse</span>
                    </div>

                    <!-- Stock -->
                    <div class="stock-indicator mb-4">
                        <?php if ($produit['quantite'] > 10): ?>
                            <span class="stock-ok"><i class="fas fa-circle me-2"></i>En stock — <?php echo $produit['quantite']; ?> disponibles</span>
                        <?php elseif ($produit['quantite'] > 0): ?>
                            <span class="stock-low"><i class="fas fa-circle me-2"></i>Stock limité — <?php echo $produit['quantite']; ?> restants</span>
                        <?php else: ?>
                            <span class="stock-out"><i class="fas fa-circle me-2"></i>Rupture de stock</span>
                        <?php endif; ?>
                    </div>

                    <hr class="produit-divider">

                    <!-- Caractéristiques -->
                    <div class="specs-grid mb-4">
                        <div class="spec-item">
                            <span class="spec-label"><i class="fas fa-tag me-1"></i> Marque</span>
                            <span class="spec-value"><?php echo htmlspecialchars($produit['marque']); ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label"><i class="fas fa-weight-hanging me-1"></i> Poids</span>
                            <span class="spec-value"><?php echo htmlspecialchars($produit['poids']); ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label"><i class="fas fa-ruler me-1"></i> Taille</span>
                            <span class="spec-value"><?php echo htmlspecialchars($produit['taille']); ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label"><i class="fas fa-palette me-1"></i> Couleur</span>
                            <span class="spec-value"><?php echo htmlspecialchars($produit['couleur']); ?></span>
                        </div>
                    </div>

                    <!-- Ajout au panier -->
                    <?php if ($produit['quantite'] > 0): ?>
                        <form method="POST" action="" class="add-to-cart-form">
                            <div class="quantite-selector mb-3">
                                <span class="quantite-label">Quantité</span>
                                <div class="quantite-controls">
                                    <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                                    <input type="number" name="quantite" id="qty-input"
                                           value="1" min="1" max="<?php echo $produit['quantite']; ?>"
                                           class="qty-input" readonly>
                                    <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
                                </div>
                            </div>
                            <button type="submit" name="ajouter_panier" class="btn-add-cart">
                                <i class="fas fa-shopping-cart me-2"></i>
                                Ajouter au panier
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn-add-cart disabled" disabled>
                            <i class="fas fa-times me-2"></i> Produit indisponible
                        </button>
                    <?php endif; ?>

                    <?php if (!is_logged_in()): ?>
                        <div class="login-required-msg mt-3">
                            <i class="fas fa-lock me-2"></i>
                            <a href="/boxing-gloves-shop/pages/connexion.php">Connectez-vous</a> pour ajouter au panier
                        </div>
                    <?php endif; ?>

                    <!-- Garanties -->
                    <div class="garanties-row mt-4">
                        <div class="garantie-item">
                            <i class="fas fa-shipping-fast"></i>
                            <span>Livraison gratuite</span>
                        </div>
                        <div class="garantie-item">
                            <i class="fas fa-undo"></i>
                            <span>Retour 30j</span>
                        </div>
                        <div class="garantie-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Paiement sécurisé</span>
                        </div>
                    </div>

                </div>
            </div>
        </div><!-- fin row -->

        <!-- Description -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="description-bloc">
                    <h3 class="description-titre">Description du produit</h3>
                    <p class="description-texte"><?php echo nl2br(htmlspecialchars($produit['description'])); ?></p>
                </div>
            </div>
        </div>

        <!-- Produits similaires -->
        <?php
        try {
            $stmt = $pdo->prepare("
                SELECT i.*, s.quantite FROM items i
                LEFT JOIN stock s ON i.id = s.id_item
                WHERE i.categorie = ? AND i.id != ?
                ORDER BY RAND() LIMIT 4
            ");
            $stmt->execute([$produit['categorie'], $product_id]);
            $similaires = $stmt->fetchAll();
        } catch(PDOException $e) { $similaires = []; }
        ?>
        <?php if (count($similaires) > 0): ?>
        <div class="row mt-5">
            <div class="col-12 mb-4">
                <span class="section-label">Dans la même catégorie</span>
                <h2 class="section-titre">PRODUITS SIMILAIRES</h2>
            </div>
            <?php foreach ($similaires as $s): ?>
                <div class="col-md-3 mb-4">
                    <div class="product-card">
                        <?php
                        $simg = '../assets/images/products/' . $s['image'];
                        $src = file_exists($simg)
                            ? '/boxing-gloves-shop/assets/images/products/' . $s['image']
                            : 'https://via.placeholder.com/300x250/1a1a1a/e31010?text=' . urlencode($s['nom']);
                        ?>
                        <div class="product-img-wrapper">
                            <img src="<?php echo $src; ?>" alt="<?php echo htmlspecialchars($s['nom']); ?>">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($s['nom']); ?></h5>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="product-price"><?php echo number_format($s['prix'], 2); ?> €</span>
                                <a href="/boxing-gloves-shop/pages/produit.php?id=<?php echo $s['id']; ?>" class="btn-rouge-sm">Voir</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div><!-- fin container -->
</div><!-- fin produit-page -->

<!-- ========== LIGHTBOX ========== -->
<div id="lightbox" class="lightbox-overlay" onclick="closeLightbox()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <button class="lightbox-close" onclick="closeLightbox()"><i class="fas fa-times"></i></button>
        <button class="lightbox-prev" onclick="lightboxNav(-1)"><i class="fas fa-chevron-left"></i></button>
        <img id="lightbox-img" src="" alt="">
        <button class="lightbox-next" onclick="lightboxNav(1)"><i class="fas fa-chevron-right"></i></button>
        <div class="lightbox-counter">
            <span id="lightbox-current">1</span> / <?php echo count($toutes_images); ?>
        </div>
    </div>
</div>

<!-- JS Carrousel + Lightbox -->
<script>
// Images du produit
const images = <?php echo json_encode(array_values($toutes_images)); ?>;
let currentIndex = 0;
let lightboxIndex = 0;

// Synchroniser les miniatures avec le carrousel Bootstrap
const carousel = document.getElementById('mainCarousel');
if (carousel) {
    carousel.addEventListener('slid.bs.carousel', function(e) {
        currentIndex = e.to;
        updateThumbnails(currentIndex);
        updateCounter(currentIndex);
    });
}

// Aller à un slide depuis une miniature
function goToSlide(index) {
    const bsCarousel = bootstrap.Carousel.getInstance(carousel) || new bootstrap.Carousel(carousel);
    bsCarousel.to(index);
    updateThumbnails(index);
    currentIndex = index;
}

// Mettre à jour les miniatures actives
function updateThumbnails(index) {
    document.querySelectorAll('.thumbnail-item').forEach((t, i) => {
        t.classList.toggle('active', i === index);
    });
}

// Mettre à jour le compteur
function updateCounter(index) {
    const el = document.getElementById('currentSlide');
    if (el) el.textContent = index + 1;
}

// Modifier la quantité
function changeQty(delta) {
    const input = document.getElementById('qty-input');
    if (!input) return;
    let val = parseInt(input.value) + delta;
    const max = parseInt(input.max);
    const min = parseInt(input.min);
    if (val < min) val = min;
    if (val > max) val = max;
    input.value = val;
}

// ========== LIGHTBOX ==========
function openLightbox(index) {
    lightboxIndex = index;
    document.getElementById('lightbox-img').src = images[lightboxIndex];
    document.getElementById('lightbox-current').textContent = lightboxIndex + 1;
    document.getElementById('lightbox').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').classList.remove('active');
    document.body.style.overflow = '';
}

function lightboxNav(dir) {
    lightboxIndex = (lightboxIndex + dir + images.length) % images.length;
    document.getElementById('lightbox-img').src = images[lightboxIndex];
    document.getElementById('lightbox-current').textContent = lightboxIndex + 1;
}

// Fermer lightbox avec Échap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') lightboxNav(-1);
    if (e.key === 'ArrowRight') lightboxNav(1);
});
</script>

<?php include '../includes/footer.php'; ?>