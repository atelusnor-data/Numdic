<?php 
// Script d'export d'une ligne de données en CSV
if (isset($_POST['ligne'])) {
    // Décodage des données: base64 puis JSON vers tableau associatif
    $data = json_decode(base64_decode($_POST['ligne']), true);
    
    // Configuration des en-têtes pour le téléchargement CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="ligne_dictee.csv"');
    
    // Ouverture d'un flux de sortie
    $output = fopen("php://output", "w");
    
    // Écriture des en-têtes (noms des colonnes)
    fputcsv($output, array_keys($data), ";");
    
    // Écriture des données (une seule ligne)
    fputcsv($output, array_values($data), ";");
    
    // Fermeture et fin du script
    fclose($output);
    exit;
}
?>