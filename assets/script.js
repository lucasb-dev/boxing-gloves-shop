// Fichier JavaScript pour Boxing Gloves Shop

/**
 * Validation du formulaire d'inscription côté client
 */
function validateInscription() {
    const nom = document.getElementById('nom').value.trim();
    const prenom = document.getElementById('prenom').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Vérification que tous les champs sont remplis
    if (!nom || !prenom || !email || !password || !confirmPassword) {
        alert('Veuillez remplir tous les champs obligatoires.');
        return false;
    }
    
    // Validation de l'email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Veuillez entrer une adresse email valide.');
        return false;
    }
    
    // Vérification de la longueur du mot de passe
    if (password.length < 8) {
        alert('Le mot de passe doit contenir au moins 8 caractères.');
        return false;
    }
    
    // Vérification que les mots de passe correspondent
    if (password !== confirmPassword) {
        alert('Les mots de passe ne correspondent pas.');
        return false;
    }
    
    return true;
}

/**
 * Validation du formulaire de connexion
 */
function validateConnexion() {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    
    if (!email || !password) {
        alert('Veuillez remplir tous les champs.');
        return false;
    }
    
    return true;
}

/**
 * Validation du formulaire d'ajout de produit
 */
function validateProduit() {
    const nom = document.getElementById('nom').value.trim();
    const prix = document.getElementById('prix').value;
    const quantite = document.getElementById('quantite').value;
    
    if (!nom) {
        alert('Le nom du produit est obligatoire.');
        return false;
    }
    
    if (prix <= 0) {
        alert('Le prix doit être supérieur à 0.');
        return false;
    }
    
    if (quantite < 0) {
        alert('La quantité ne peut pas être négative.');
        return false;
    }
    
    return true;
}

/**
 * Confirmation avant suppression
 */
function confirmDelete(itemName) {
    return confirm(`Êtes-vous sûr de vouloir supprimer "${itemName}" ?`);
}

/**
 * Prévisualisation de l'image avant upload
 */
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('image-preview');
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * Mise à jour automatique du total du panier
 */
function updateCartTotal() {
    let total = 0;
    const items = document.querySelectorAll('.cart-item');
    
    items.forEach(item => {
        const price = parseFloat(item.dataset.price);
        const quantity = parseInt(item.querySelector('.quantity-input').value);
        total += price * quantity;
    });
    
    const totalElement = document.getElementById('cart-total');
    if (totalElement) {
        totalElement.textContent = total.toFixed(2) + ' €';
    }
}

/**
 * Animation au scroll
 */
document.addEventListener('DOMContentLoaded', function() {
    // Animation des cartes produits au scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    });
    
    const cards = document.querySelectorAll('.product-card');
    cards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.5s, transform 0.5s';
        observer.observe(card);
    });
    
    // Auto-hide des alertes après 5 secondes
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

/**
 * Recherche de produits en temps réel
 */
function searchProducts() {
    const input = document.getElementById('search-input');
    const filter = input.value.toLowerCase();
    const products = document.querySelectorAll('.product-card');
    
    products.forEach(product => {
        const name = product.querySelector('.card-title').textContent.toLowerCase();
        const description = product.querySelector('.card-text').textContent.toLowerCase();
        
        if (name.includes(filter) || description.includes(filter)) {
            product.parentElement.style.display = '';
        } else {
            product.parentElement.style.display = 'none';
        }
    });
}