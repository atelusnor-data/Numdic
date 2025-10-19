<?php
//  CONNEXION À LA BASE DE DONNÉES 
// Utilisation d'un bloc try-catch pour capturer les éventuelles erreurs de connexion
try {
    // Connexion à la base de données MySQL avec PDO (host, nom de la base, utilisateur, mot de passe)
    $pdo = new PDO('mysql:host=localhost;dbname=xxx', 'xxx', '&xxx;');
} catch (Exception $e) {
    // En cas d'erreur, le script s'arrête et affiche le message d'erreur
    die('Erreur : ' . $e->getMessage());
}

// ==================== PHASE 1 : TÉLÉVERSEMENT ET ANALYSE OCR ====================
if (isset($_FILES['image'])) {
    // Récupération des données du formulaire envoyées en POST
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $id_dictee = $_POST['id_dictee'];
    $image = $_FILES['image']; // Image envoyée par l'utilisateur

    // Création du dossier "uploads/" s'il n'existe pas déjà pour stocker les images
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0775, true); // Droits 775

    // Construction du chemin complet vers le fichier image final
    $target_file = $target_dir . basename($image["name"]);

    // Déplacement de l'image depuis le dossier temporaire vers le dossier "uploads/"
    if (move_uploaded_file($image["tmp_name"], $target_file)) {
        // --- ANALYSE OCR via API Azure Computer Vision ---

        // Clé d'API personnelle pour accéder au service
        $subscriptionKey = 'xxxxx';
        
        // URL de l'endpoint du service Azure (version et options spécifiées dans l’URL)
        $endpoint = 'https://yoursxxx.cognitiveservices.azure.com/';
        $url = $endpoint . 'xxx';

        // Lecture du contenu binaire de l'image
        $imageData = file_get_contents($target_file);

        // Configuration des en-têtes HTTP requis pour l'API
        $headers = [
            "Ocp-Apim-Subscription-Key: $subscriptionKey", // Authentification
            "Content-Type: application/octet-stream"       // Type de contenu : binaire
        ];

        // Initialisation de la session CURL pour envoyer la requête HTTP POST
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $imageData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Exécution de la requête et récupération de la réponse
        $response = curl_exec($ch);
        curl_close($ch);

        // Décodage de la réponse JSON en tableau PHP
        $result = json_decode($response, true);

        // Initialisation de la variable qui contiendra le texte reconnu par l'OCR
        $texte_reconnu = "";
        if (isset($result['readResult']['blocks'])) {
            // Parcours des blocs et lignes pour reconstruire le texte ligne par ligne
            foreach ($result['readResult']['blocks'] as $block) {
                foreach ($block['lines'] as $line) {
                    $texte_reconnu .= $line['text'] . "\n";
                }
            }
        }

        // Nettoyage des données pour éviter les injections HTML
        $nom = htmlspecialchars($nom);
        $prenom = htmlspecialchars($prenom);
        $texte_reconnu = htmlspecialchars($texte_reconnu);

        // Affichage d'un formulaire HTML avec le texte reconnu pour que l'utilisateur puisse corriger
        echo <<<HTML
<form method="POST" action="ocr-handler.php">
    <input type="hidden" name="nom" value="{$nom}">
    <input type="hidden" name="prenom" value="{$prenom}">
    <input type="hidden" name="id_dictee" value="{$id_dictee}">
    <input type="hidden" name="image_path" value="{$target_file}">

    <label for="texte_reconnu">Texte reconnu (modifiable) :</label><br>
    <textarea name="texte_reconnu" rows="12" cols="80">{$texte_reconnu}</textarea><br><br>

    <label for="texte_corrige">Texte corrigé (si besoin) :</label><br>
    <textarea name="texte_corrige" rows="12" cols="80">{$texte_reconnu}</textarea><br><br>

    <button type="submit">Soumettre la dictée</button>
</form>
HTML;
        exit; // Arrêt du script ici pour éviter que la phase 2 ne s'exécute juste après
    } else {
        // Affichage d’un message si le téléchargement a échoué
        echo "Erreur lors du téléversement de l'image.";
    }
}

// ==================== PHASE 2 : ENREGISTREMENT DES DONNÉES ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['texte_corrige'])) {
    // Normalisation du nom et prénom (première lettre en majuscule)
    $nom = trim(ucfirst(strtolower($_POST['nom'])));
    $prenom = trim(ucfirst(strtolower($_POST['prenom'])));

    // Récupération des autres champs
    $id_dictee = $_POST['id_dictee'];
    $texte_reconnu = $_POST['texte_reconnu'];
    $texte_corrige = $_POST['texte_corrige'];
    $image_path = $_POST['image_path'];
    $date = date("Y-m-d H:i:s"); // Date et heure actuelles

    // Vérifie si un élève portant ce nom existe déjà dans la base (insensible à la casse)
    $stmt = $pdo->prepare("SELECT id_eleve FROM eleves WHERE LOWER(nom) = LOWER(?) AND LOWER(prenom) = LOWER(?)");
    $stmt->execute([$nom, $prenom]);
    $eleve = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($eleve) {
        // Si l’élève existe déjà, on récupère son ID
        $id_eleve = $eleve['id_eleve'];
    } else {
        // Sinon, on insère le nouvel élève et on récupère son ID
        $stmt = $pdo->prepare("INSERT INTO eleves (nom, prenom) VALUES (?, ?)");
        $stmt->execute([$nom, $prenom]);
        $id_eleve = $pdo->lastInsertId(); // Récupération de l'ID automatiquement généré
    }

    // Insertion de la production (dictée reconnue + corrigée) dans la table `productions`
    $stmt2 = $pdo->prepare("
        INSERT INTO productions 
        (id_dictee, id_eleve, image_path, texte_reconnu, texte_corrige, date_soumission) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt2->execute([$id_dictee, $id_eleve, $image_path, $texte_reconnu, $texte_corrige, $date]);

    // Affichage d’un message de confirmation
    echo "<h2>Dictée enregistrée avec succès !</h2>";
    echo "<p><a href='gestionnaire.php'>Voir le gestionnaire</a></p>";
}
?>