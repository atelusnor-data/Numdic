<?php
// Connexion à la base de données
try {
    // Création de l'objet PDO pour la connexion MySQL
    $pdo = new PDO('mysql:host=localhost;dbname=telusnora', 'telusnora', '&telusnora;');
} catch (Exception $e) {
    // Arrêt du script en cas d'erreur de connexion
    die('Erreur : ' . $e->getMessage());
}

// Récupération de toutes les productions avec les informations de dictées associées
// La jointure permet d'obtenir le titre et contenu de chaque dictée
$data = $pdo->query("SELECT p.*, d.titre, d.contenu 
                     FROM productions p 
                     JOIN dictees d ON p.id_dictee = d.id_dictee")->fetchAll(PDO::FETCH_ASSOC);

// Configuration des en-têtes pour le téléchargement CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="toutes_les_productions.csv"');

// Création du flux de sortie
$output = fopen("php://output", "w");

// Vérification que des données existent avant d'écrire
if (!empty($data)) {
    // Écriture de la ligne d'en-tête avec les noms des colonnes
    fputcsv($output, array_keys($data[0]), ";");
    
    // Parcours et écriture de toutes les lignes de données
    foreach ($data as $row) {
        fputcsv($output, $row, ";");
    }
}

// Fermeture du flux et fin du script
fclose($output);
exit;
?>