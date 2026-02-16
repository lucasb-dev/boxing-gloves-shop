<?php
/**
 * Modifier un produit existant
 * Accessible uniquement aux administrateurs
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
$errors = [];
$success = '';

// Récupérer les informations actuelles du produit
try {
    $stmt = $pdo->prepare("
        SELECT i.*, s.quantite, s.id as stock_id
        FROM items i 
        LEFT JOIN stock s ON i.id = s.id_item 
        WHERE i.id = ?
    ");
    $stmt->execute([$product_id]);
    $produit = $stmt->fetch();
    
    if (!$produit) {
        redirect('gestion-produits.php');
    }
} catch(PDOException $e) {
    redirect('gestion-produits.php');
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = clean_input($_POST['nom']);
    $description = clean_input($_POST['description']);
    $prix = floatval($_POST['prix']);
    $taille = clean_input($_POST['taille']);
    $poids = clean_input($_POST['poids']);
    $marque = clean_input($_POST['marque']);
    $couleur = clean_input($_POST['couleur']);
    $categorie = clean_input($_POST['categorie']);
    $quantite = intval($_POST['quantite']);
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom du produit est obligatoire.";
    }
    
    if ($prix <= 0) {
        $errors[] = "Le prix doit être supérieur à 0.";
    }
    
    if ($quantite < 0) {
        $errors[] = "La quantité ne peut pas être négative.";
    }
    
    // Gestion de l'upload d'image
    $image_name = $produit['image']; // Garder l'image actuelle par défaut
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $errors[] = "Format d'image non autorisé.";
        } else {
            $image_name = uniqid() . '.' . $file_extension;
            $upload_path = '../assets/images/products/' . $image_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Supprimer l'ancienne image si elle existe
                $old_image_path = '../assets/images/products/' . $produit['image'];
                if (file_exists($old_image_path) && $produit['image'] !== 'default.jpg') {
                    unlink($old_image_path);
                }
            } else {
                $errors[] = "Erreur lors de l'upload de l'image.";
                $image_name = $produit['image'];
            }
        }
    }
    
    // Si aucune erreur, mettre à jour la base de données
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Mettre à jour le produit
            $stmt = $pdo->prepare("
                UPDATE items 
                SET nom = ?, description = ?, prix = ?, taille = ?, poids = ?, 
                    marque = ?, couleur = ?, categorie = ?, image = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $nom, $description, $prix, $taille, $poids, 
                $marque, $couleur, $categorie, $image_name, $product_id
            ]);
            
            // Mettre à jour le stock
            if ($produit['stock_id']) {
                $stmt = $pdo->prepare("UPDATE stock SET quantite = ? WHERE id = ?");
                $stmt->execute([$quantite, $produit['stock_id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO stock (id_item, quantite) VALUES (?, ?)");
                $stmt->execute([$product_id, $quantite]);
            }
            
            $pdo->commit();
            
            $success = "Produit modifié avec succès !";
            
            // Recharger les données
            $stmt = $pdo->prepare("
                SELECT i.*, s.quantite, s.id as stock_id
                FROM items i 
                LEFT JOIN stock s ON i.id = s.id_item 
                WHERE i.id = ?
            ");
            $stmt->execute([$product_id]);
            $produit = $stmt->fetch();
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <h1 class="mb-4">
            <i class="fas fa-edit"></i> Modifier le Produit
        </h1>
        
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="gestion-produits.php">Gestion des produits</a></li>
                <li class="breadcrumb-item active">Modifier</li>
            </ol>
        </nav>
        
        <!-- Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire -->
        <div class="card">
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateProduit()">
                    
                    <!-- Nom -->
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom du produit *</label>
                        <input type="text" class="form-control" id="nom" name="nom" 
                               value="<?php echo htmlspecialchars($produit['nom']); ?>" required>
                    </div>
                    
                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($produit['description']); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <!-- Prix -->
                        <div class="col-md-6 mb-3">
                            <label for="prix" class="form-label">Prix (€) *</label>
                            <input type="number" step="0.01" class="form-control" id="prix" name="prix" 
                                   value="<?php echo $produit['prix']; ?>" required>
                        </div>
                        
                        <!-- Quantité -->
                        <div class="col-md-6 mb-3">
                            <label for="quantite" class="form-label">Quantité en stock *</label>
                            <input type="number" class="form-control" id="quantite" name="quantite" 
                                   value="<?php echo $produit['quantite'] ?? 0; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Marque -->
                        <div class="col-md-4 mb-3">
                            <label for="marque" class="form-label">Marque</label>
                            <input type="text" class="form-control" id="marque" name="marque" 
                                   value="<?php echo htmlspecialchars($produit['marque']); ?>">
                        </div>
                        
                        <!-- Poids -->
                        <div class="col-md-4 mb-3">
                            <label for="poids" class="form-label">Poids (oz)</label>
                            <select class="form-select" id="poids" name="poids">
                                <option value="8oz" <?php echo $produit['poids'] === '8oz' ? 'selected' : ''; ?>>8 oz</option>
                                <option value="10oz" <?php echo $produit['poids'] === '10oz' ? 'selected' : ''; ?>>10 oz</option>
                                <option value="12oz" <?php echo $produit['poids'] === '12oz' ? 'selected' : ''; ?>>12 oz</option>
                                <option value="14oz" <?php echo $produit['poids'] === '14oz' ? 'selected' : ''; ?>>14 oz</option>
                                <option value="16oz" <?php echo $produit['poids'] === '16oz' ? 'selected' : ''; ?>>16 oz</option>
                                <option value="N/A" <?php echo $produit['poids'] === 'N/A' ? 'selected' : ''; ?>>N/A</option>
                            </select>
                        </div>
                        
                        <!-- Taille -->
                        <div class="col-md-4 mb-3">
                            <label for="taille" class="form-label">Taille</label>
                            <select class="form-select" id="taille" name="taille">
                                <option value="S" <?php echo $produit['taille'] === 'S' ? 'selected' : ''; ?>>S</option>
                                <option value="M" <?php echo $produit['taille'] === 'M' ? 'selected' : ''; ?>>M</option>
                                <option value="L" <?php echo $produit['taille'] === 'L' ? 'selected' : ''; ?>>L</option>
                                <option value="XL" <?php echo $produit['taille'] === 'XL' ? 'selected' : ''; ?>>XL</option>
                                <option value="Unique" <?php echo $produit['taille'] === 'Unique' ? 'selected' : ''; ?>>Unique</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Couleur -->
                        <div class="col-md-6 mb-3">
                            <label for="couleur" class="form-label">Couleur</label>
                            <input type="text" class="form-control" id="couleur" name="couleur" 
                                   value="<?php echo htmlspecialchars($produit['couleur']); ?>">
                        </div>
                        
                        <!-- Catégorie -->
                        <div class="col-md-6 mb-3">
                            <label for="categorie" class="form-label">Catégorie *</label>
                            <select class="form-select" id="categorie" name="categorie" required>
                                <option value="entrainement" <?php echo $produit['categorie'] === 'entrainement' ? 'selected' : ''; ?>>Entraînement</option>
                                <option value="competition" <?php echo $produit['categorie'] === 'competition' ? 'selected' : ''; ?>>Compétition</option>
                                <option value="sac" <?php echo $produit['categorie'] === 'sac' ? 'selected' : ''; ?>>Sac de frappe</option>
                                <option value="mma" <?php echo $produit['categorie'] === 'mma' ? 'selected' : ''; ?>>MMA</option>
                                <option value="accessoires" <?php echo $produit['categorie'] === 'accessoires' ? 'selected' : ''; ?>>Accessoires</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Image actuelle -->
                    <div class="mb-3">
                        <label class="form-label">Image actuelle</label>
                        <div>
                            <?php 
                            $image_path = '../assets/images/products/' . $produit['image'];
                            if (file_exists($image_path)) {
                                echo '<img src="' . $image_path . '" class="img-thumbnail" style="max-width: 200px;">';
                            } else {
                                echo '<p class="text-muted">Aucune image</p>';
                            }
                            ?>
                        </div>
                    </div>
                    
                    <!-- Nouvelle image -->
                    <div class="mb-3">
                        <label for="image" class="form-label">Changer l'image</label>
                        <input type="file" class="form-control" id="image" name="image" 
                               accept="image/*" onchange="previewImage(this)">
                        <small class="text-muted">Laissez vide pour conserver l'image actuelle</small>
                        
                        <img id="image-preview" class="image-preview mt-3" style="display: none;">
                    </div>
                    
                    <hr>
                    
                    <!-- Boutons -->
                    <div class="d-flex justify-content-between">
                        <a href="gestion-produits.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>