<?php
/**
 * Page de connexion utilisateur
 * Permet aux utilisateurs de se connecter à leur compte
 */

session_start();
require_once '../config/database.php';

// Si l'utilisateur est déjà connecté, rediriger vers l'accueil
if (is_logged_in()) {
    redirect('../index.php');
}

$errors = [];

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    
    // Validation côté serveur
    if (empty($email)) {
        $errors[] = "L'email est obligatoire.";
    }
    
    if (empty($password)) {
        $errors[] = "Le mot de passe est obligatoire.";
    }
    
    // Si aucune erreur de validation, vérifier les identifiants
    if (empty($errors)) {
        try {
            // Rechercher l'utilisateur par email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            // Vérifier si l'utilisateur existe et si le mot de passe est correct
            if ($user && password_verify($password, $user['password'])) {
                // Connexion réussie - Créer les variables de session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nom'] = $user['nom'];
                $_SESSION['prenom'] = $user['prenom'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Rediriger en fonction du rôle
                if ($user['role'] === 'admin') {
                    redirect('../admin/dashboard.php');
                } else {
                    redirect('../index.php');
                }
            } else {
                $errors[] = "Email ou mot de passe incorrect.";
            }
            
        } catch(PDOException $e) {
            $errors[] = "Erreur lors de la connexion : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-5 mx-auto">
        <div class="form-container">
            <h2 class="text-center mb-4">
                <i class="fas fa-sign-in-alt text-danger"></i> Connexion
            </h2>
            
            <!-- Affichage des erreurs -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" onsubmit="return validateConnexion()">
                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo $_POST['email'] ?? ''; ?>" 
                               placeholder="votre@email.com" required>
                    </div>
                </div>
                
                <!-- Mot de passe -->
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" class="form-control" id="password" 
                               name="password" placeholder="••••••••" required>
                    </div>
                </div>
                
                <!-- Bouton de soumission -->
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
                
                <div class="text-center">
                    <p class="mb-2">
                        <a href="#" class="text-muted">Mot de passe oublié ?</a>
                    </p>
                    <p class="mb-0">
                        Pas encore de compte ? 
                        <a href="inscription.php">S'inscrire</a>
                    </p>
                </div>
            </form>
            
            <!-- Section pour test rapide (à supprimer en production) -->
            <div class="alert alert-info mt-4">
                <strong><i class="fas fa-info-circle"></i> Comptes de test :</strong>
                <ul class="mb-0 small">
                    <li><strong>Admin:</strong> admin@boxinggloves.com / Admin123!</li>
                    <li><strong>User:</strong> user@test.com / User123!</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>