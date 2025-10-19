<?php
/**
 * Script d'enregistrement de dictées
 * 
 * Ce script permet d'ajouter de nouvelles dictées dans la base de données.
 * Il traite le formulaire d'ajout et affiche la page avec le formulaire.
 */

// ==========================================
// CONNEXION À LA BASE DE DONNÉES
// ==========================================
try {
    // Établissement de la connexion à la base MySQL
    // Paramètres: type de base:hôte;nom de la base, utilisateur, mot de passe
    $pdo = new PDO('mysql:host=localhost;dbname=XXX', 'XXX', '&XXX;');
    
    // Configuration du mode d'erreur pour lever des exceptions
    // Cela facilite la capture et la gestion des erreurs
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    // En cas d'erreur, on arrête l'exécution et on affiche le message d'erreur
    die('Erreur de connexion : ' . $e->getMessage());
}

// ==========================================
// TRAITEMENT DU FORMULAIRE
// ==========================================
$message = ''; // Variable pour stocker les messages de feedback

// Vérification si le formulaire a été soumis (méthode POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données soumises 
    // La fonction trim() supprime les espaces en début et fin de chaîne
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    
    // Validation des données: vérification que les champs ne sont pas vides
    if (!empty($titre) && !empty($contenu)) {
        try {
            // Préparation de la requête SQL avec des paramètres nommés (:titre, :contenu)
            // Cette méthode protège contre les injections SQL
            $stmt = $pdo->prepare("INSERT INTO dictees (titre, contenu) VALUES (:titre, :contenu)");
            
            // Exécution de la requête avec les valeurs réelles
            $stmt->execute([
                ':titre' => $titre,
                ':contenu' => $contenu
            ]);
            
            // Message de succès avec emoji 
            $message = "✅ Dictée enregistrée avec succès.";
        } catch (Exception $e) {
            // Gestion des erreurs SQL avec emoji 
            $message = "❌ Erreur : " . $e->getMessage();
        }
    } else {
        // Message d'erreur si des champs sont vides avec emoji ⚠️
        $message = "⚠️ Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nouvelle dictée</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Dictée Numérique</h1>
    <nav>
      <ul>
        <li><a href="index.html">Accueil</a></li>
        <li><a href="ocr.php">Numérisation et correction</a></li>
        <li><a href="gestionnaire.php">Gestionnaire de dictées</a></li>
        <li><a href="enregistrer-dictee.php">Ajouter des dictées</a></li>
      </ul>
    </nav>
  </header>
  <main>
    <?php if ($message): ?>
      <!-- Affichage du message de feedback s'il existe -->
      <!-- htmlspecialchars() prévient les attaques XSS en échappant les caractères spéciaux -->
      <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <!-- Formulaire d'ajout de dictée -->
	<!-- method="POST" indique que les données seront envoyées avec la méthode HTTP POST -->
    <!-- La classe "formulaire" est appliquée pour le style CSS -->

    <form method="POST" class="formulaire">
      <label for="titre">Titre de la dictée :</label>
      <input type="text" id="titre" name="titre" required>
    <!-- L'attribut placeholder affiche un texte d'aide qui disparaît quand l'utilisateur commence à taper -->

      <label for="contenu">Contenu de la dictée :</label>
      <textarea id="contenu" name="contenu" rows="10" required
                placeholder="Tapez ici le texte complet de la dictée..."></textarea>
				
      <!-- Bouton de soumission du formulaire -->
      <!-- Ce bouton, lorsqu'il est cliqué, déclenche l'envoi du formulaire -->
      <button type="submit">Enregistrer</button>
    </form>
  </main>
</body>
</html>