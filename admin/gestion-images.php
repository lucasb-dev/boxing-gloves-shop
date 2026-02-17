<?php
/**
 * Gestion des images d'un produit (carrousel)
 * Permet d'ajouter, réorganiser et supprimer les images
 */

session_start();
require_once '../config/database.php';

// Vérifier que l'utilisateur est administrateur
if (!is_admin()) {
    redirect('../pages/connexion.php');
}

// Vérifier l'ID du produit
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('gestion-produits.php');
}

$product_id = intval($_GET['id']);
$message = '';
$error = '';

// Récupérer le produit
try {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$product_id]);
    $produit = $stmt->fetch();
    if (!$produit) redirect('gestion-produits.php');
} catch(PDOException $e) {
    redirect('gestion-produits.php');
}

// ===== TRAITEMENT : Upload de nouvelles images =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // Uploader plusieurs images
    if ($_POST['action'] === 'upload' && isset($_FILES['images'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $uploaded = 0;
        $errors_upload = [];

        // Récupérer l'ordre max actuel
        $stmt = $pdo->prepare("SELECT MAX(ordre) as max_ordre FROM product_images WHERE id_item = ?");
        $stmt->execute([$product_id]);
        $max_ordre = $stmt->fetch()['max_ordre'] ?? 0;

        // Boucler sur chaque fichier uploadé
        $nb_fichiers = count($_FILES['images']['name']);
        for ($i = 0; $i < $nb_fichiers; $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed)) {
                    $errors_upload[] = $_FILES['images']['name'][$i] . " : format non autorisé";
                    continue;
                }

                // Vérifier la taille (max 5MB)
                if ($_FILES['images']['size'][$i] > 5 * 1024 * 1024) {
                    $errors_upload[] = $_FILES['images']['name'][$i] . " : fichier trop lourd (max 5MB)";
                    continue;
                }

                // Nom unique pour éviter les conflits
                $nom_fichier = 'prod' . $product_id . '_' . uniqid() . '.' . $ext;
                $destination = '../assets/images/products/' . $nom_fichier;

                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $destination)) {
                    $max_ordre++;
                    $stmt = $pdo->prepare("INSERT INTO product_images (id_item, image, ordre) VALUES (?, ?, ?)");
                    $stmt->execute([$product_id, $nom_fichier, $max_ordre]);
                    $uploaded++;
                } else {
                    $errors_upload[] = $_FILES['images']['name'][$i] . " : erreur lors de l'upload";
                }
            }
        }

        if ($uploaded > 0) {
            $message = "$uploaded image(s) ajoutée(s) avec succès !";
        }
        if (!empty($errors_upload)) {
            $error = implode('<br>', $errors_upload);
        }
    }

    // Supprimer une image
    if ($_POST['action'] === 'supprimer' && isset($_POST['image_id'])) {
        $image_id = intval($_POST['image_id']);
        try {
            // Récupérer le nom du fichier avant suppression
            $stmt = $pdo->prepare("SELECT image FROM product_images WHERE id = ? AND id_item = ?");
            $stmt->execute([$image_id, $product_id]);
            $img = $stmt->fetch();

            if ($img) {
                // Supprimer le fichier physique
                $fichier = '../assets/images/products/' . $img['image'];
                if (file_exists($fichier)) {
                    unlink($fichier);
                }
                // Supprimer de la BDD
                $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ? AND id_item = ?");
                $stmt->execute([$image_id, $product_id]);
                $message = "Image supprimée.";
            }
        } catch(PDOException $e) {
            $error = "Erreur lors de la suppression.";
        }
    }

    // Changer l'ordre
    if ($_POST['action'] === 'reorder' && isset($_POST['ordre'])) {
        try {
            foreach ($_POST['ordre'] as $img_id => $ordre) {
                $stmt = $pdo->prepare("UPDATE product_images SET ordre = ? WHERE id = ? AND id_item = ?");
                $stmt->execute([intval($ordre), intval($img_id), $product_id]);
            }
            $message = "Ordre mis à jour !";
        } catch(PDOException $e) {
            $error = "Erreur lors de la mise à jour de l'ordre.";
        }
    }
}

// Récupérer toutes les images du produit
try {
    $stmt = $pdo->prepare("SELECT * FROM product_images WHERE id_item = ? ORDER BY ordre ASC");
    $stmt->execute([$product_id]);
    $images = $stmt->fetchAll();
} catch(PDOException $e) {
    $images = [];
}

include '../includes/header.php';
?>

<div class="container py-4">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/boxing-gloves-shop/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="/boxing-gloves-shop/admin/gestion-produits.php">Produits</a></li>
            <li class="breadcrumb-item"><a href="/boxing-gloves-shop/admin/modifier-produit.php?id=<?php echo $product_id; ?>"><?php echo htmlspecialchars($produit['nom']); ?></a></li>
            <li class="breadcrumb-item active">Gérer les images</li>
        </ol>
    </nav>

    <!-- Titre -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="section-label">Administration</span>
            <h1 style="font-family: 'Bebas Neue', cursive; font-size: 2.5rem; letter-spacing: 3px;">
                GÉRER LES IMAGES
            </h1>
            <p style="color: #666; font-family: 'Oswald', sans-serif; letter-spacing: 1px;">
                Produit : <span style="color: var(--rouge);"><?php echo htmlspecialchars($produit['nom']); ?></span>
            </p>
        </div>
        <a href="/boxing-gloves-shop/pages/produit.php?id=<?php echo $product_id; ?>" 
           class="btn-rouge" target="_blank">
            <i class="fas fa-eye me-2"></i> Voir le produit
        </a>
    </div>

    <!-- Messages -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="fas fa-check-circle me-2"></i> <?php echo $message; ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- ===== COLONNE GAUCHE : Upload ===== -->
        <div class="col-lg-4">

            <!-- Image principale -->
            <div class="upload-card mb-4">
                <h5 class="upload-card-title">
                    <i class="fas fa-star me-2" style="color: var(--rouge);"></i>
                    Image Principale
                </h5>
                <?php
                $img_principale = '../assets/images/products/' . $produit['image'];
                $src_principale = file_exists($img_principale)
                    ? '/boxing-gloves-shop/assets/images/products/' . $produit['image']
                    : 'https://via.placeholder.com/400x300/1a1a1a/e31010?text=Principale';
                ?>
                <img src="<?php echo $src_principale; ?>" class="img-fluid rounded mb-2" style="width: 100%; height: 200px; object-fit: cover;">
                <p style="color: #555; font-size: 0.8rem; font-family: 'Oswald', sans-serif; letter-spacing: 1px;">
                    Cette image est définie dans la fiche produit.
                    <a href="/boxing-gloves-shop/admin/modifier-produit.php?id=<?php echo $product_id; ?>" style="color: var(--rouge);">
                        Modifier →
                    </a>
                </p>
            </div>

            <!-- Zone d'upload -->
            <div class="upload-card">
                <h5 class="upload-card-title">
                    <i class="fas fa-cloud-upload-alt me-2" style="color: var(--rouge);"></i>
                    Ajouter des images
                </h5>
                <p style="color: #555; font-size: 0.82rem; margin-bottom: 1rem;">
                    Vous pouvez uploader <strong>plusieurs images</strong> en même temps. Elles apparaîtront dans le carrousel.
                </p>

                <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="action" value="upload">

                    <!-- Zone de drop -->
                    <div class="drop-zone" id="dropZone" onclick="document.getElementById('fileInput').click()">
                        <i class="fas fa-images fa-3x mb-3" style="color: #333;"></i>
                        <p style="color: #555; font-family: 'Oswald', sans-serif; letter-spacing: 2px; font-size: 0.85rem;">
                            CLIQUER POUR SÉLECTIONNER
                        </p>
                        <p style="color: #333; font-size: 0.75rem; margin: 0;">
                            JPG, PNG, WEBP — Max 5MB par image
                        </p>
                    </div>

                    <input type="file" id="fileInput" name="images[]" multiple
                           accept="image/*" style="display: none;"
                           onchange="previewFiles(this)">

                    <!-- Prévisualisation avant upload -->
                    <div id="preview-container" class="preview-grid mt-3" style="display: none;"></div>

                    <!-- Bouton upload -->
                    <button type="submit" class="btn-add-cart mt-3" id="uploadBtn" style="display: none;">
                        <i class="fas fa-upload me-2"></i> Uploader les images
                    </button>
                </form>
            </div>

        </div>

        <!-- ===== COLONNE DROITE : Images existantes ===== -->
        <div class="col-lg-8">
            <div class="upload-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="upload-card-title mb-0">
                        <i class="fas fa-images me-2" style="color: var(--rouge);"></i>
                        Images du Carrousel
                        <span class="images-count"><?php echo count($images); ?></span>
                    </h5>
                    <?php if (count($images) > 1): ?>
                        <p style="color: #555; font-size: 0.75rem; margin: 0; font-family: 'Oswald', sans-serif; letter-spacing: 1px;">
                            <i class="fas fa-arrows-alt me-1"></i> Glisser pour réorganiser
                        </p>
                    <?php endif; ?>
                </div>

                <?php if (count($images) === 0): ?>
                    <!-- Aucune image -->
                    <div class="text-center py-5">
                        <i class="fas fa-images fa-4x mb-3" style="color: #222;"></i>
                        <p style="color: #444; font-family: 'Oswald', sans-serif; letter-spacing: 2px; font-size: 0.9rem;">
                            AUCUNE IMAGE SUPPLÉMENTAIRE
                        </p>
                        <p style="color: #333; font-size: 0.82rem;">
                            Ajoutez des images via le formulaire à gauche pour créer un carrousel.
                        </p>
                    </div>

                <?php else: ?>
                    <!-- Grille d'images -->
                    <form method="POST" action="" id="reorderForm">
                        <input type="hidden" name="action" value="reorder">
                        <div class="images-grid" id="sortableGrid">
                            <?php foreach ($images as $index => $img): ?>
                                <?php
                                $img_src = '../assets/images/products/' . $img['image'];
                                $src = file_exists($img_src)
                                    ? '/boxing-gloves-shop/assets/images/products/' . $img['image']
                                    : 'https://via.placeholder.com/200x200/1a1a1a/e31010?text=Image';
                                ?>
                                <div class="image-card-admin" data-id="<?php echo $img['id']; ?>">

                                    <!-- Numéro d'ordre -->
                                    <div class="img-order-badge"><?php echo $index + 1; ?></div>

                                    <!-- Image -->
                                    <div class="img-preview-admin">
                                        <img src="<?php echo $src; ?>"
                                             alt="Image <?php echo $index + 1; ?>"
                                             onclick="openLightboxAdmin('<?php echo $src; ?>')">
                                        <div class="img-hover-overlay">
                                            <i class="fas fa-search-plus"></i>
                                        </div>
                                    </div>

                                    <!-- Nom du fichier -->
                                    <div class="img-filename">
                                        <?php echo htmlspecialchars($img['image']); ?>
                                    </div>

                                    <!-- Champ ordre caché -->
                                    <input type="hidden" name="ordre[<?php echo $img['id']; ?>]"
                                           class="ordre-input" value="<?php echo $img['ordre']; ?>">

                                    <!-- Actions -->
                                    <div class="img-actions">

                                        <!-- Monter -->
                                        <?php if ($index > 0): ?>
                                            <button type="button" class="img-action-btn"
                                                    onclick="moveImage(this, -1)" title="Monter">
                                                <i class="fas fa-arrow-up"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Descendre -->
                                        <?php if ($index < count($images) - 1): ?>
                                            <button type="button" class="img-action-btn"
                                                    onclick="moveImage(this, 1)" title="Descendre">
                                                <i class="fas fa-arrow-down"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Supprimer -->
                                        <form method="POST" action="" class="d-inline"
                                              onsubmit="return confirm('Supprimer cette image ?')">
                                            <input type="hidden" name="action" value="supprimer">
                                            <input type="hidden" name="image_id" value="<?php echo $img['id']; ?>">
                                            <button type="submit" class="img-action-btn danger" title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>

                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (count($images) > 1): ?>
                            <div class="mt-3 text-end">
                                <button type="submit" class="btn-rouge">
                                    <i class="fas fa-save me-2"></i> Sauvegarder l'ordre
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>

            </div>
        </div>

    </div><!-- fin row -->
</div><!-- fin container -->

<!-- Lightbox simple admin -->
<div id="lightboxAdmin" class="lightbox-overlay" onclick="closeLightboxAdmin()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <button class="lightbox-close" onclick="closeLightboxAdmin()"><i class="fas fa-times"></i></button>
        <img id="lightboxAdminImg" src="" alt="">
    </div>
</div>

<script>
// Prévisualisation des fichiers sélectionnés
function previewFiles(input) {
    const container = document.getElementById('preview-container');
    const btn = document.getElementById('uploadBtn');
    container.innerHTML = '';

    if (input.files.length === 0) {
        container.style.display = 'none';
        btn.style.display = 'none';
        return;
    }

    container.style.display = 'grid';
    btn.style.display = 'flex';

    Array.from(input.files).forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'preview-item';
            div.innerHTML = `
                <img src="${e.target.result}" alt="Preview ${i+1}">
                <span class="preview-name">${file.name}</span>
            `;
            container.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}

// Drag & drop sur la zone
const dropZone = document.getElementById('dropZone');
if (dropZone) {
    dropZone.addEventListener('dragover', e => {
        e.preventDefault();
        dropZone.classList.add('drag-over');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('drag-over');
    });

    dropZone.addEventListener('drop', e => {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
        const fileInput = document.getElementById('fileInput');
        fileInput.files = e.dataTransfer.files;
        previewFiles(fileInput);
    });
}

// Déplacer une image (monter/descendre)
function moveImage(btn, direction) {
    const grid = document.getElementById('sortableGrid');
    const cards = Array.from(grid.querySelectorAll('.image-card-admin'));
    const card = btn.closest('.image-card-admin');
    const index = cards.indexOf(card);
    const newIndex = index + direction;

    if (newIndex < 0 || newIndex >= cards.length) return;

    if (direction === -1) {
        grid.insertBefore(card, cards[newIndex]);
    } else {
        grid.insertBefore(cards[newIndex], card);
    }

    // Mettre à jour les numéros et les inputs d'ordre
    updateOrder();
}

function updateOrder() {
    const cards = document.querySelectorAll('.image-card-admin');
    cards.forEach((card, index) => {
        const badge = card.querySelector('.img-order-badge');
        const input = card.querySelector('.ordre-input');
        if (badge) badge.textContent = index + 1;
        if (input) input.value = index + 1;
    });
}

// Lightbox admin
function openLightboxAdmin(src) {
    document.getElementById('lightboxAdminImg').src = src;
    document.getElementById('lightboxAdmin').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeLightboxAdmin() {
    document.getElementById('lightboxAdmin').classList.remove('active');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeLightboxAdmin();
});
</script>

<?php include '../includes/footer.php'; ?>