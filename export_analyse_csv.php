<?php
// Connexion à la base de données avec PDO
$pdo = new PDO('mysql:host=localhost;dbname=xxx', 'xxx', '&xxx;');

// Configuration des en-têtes HTTP pour forcer le téléchargement d'un fichier CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename="analyse_productions.csv"');

// Ouverture d'un flux de sortie pour écrire le CSV directement dans la réponse HTTP
$output = fopen("php://output", "w");

// Écriture de la ligne d'en-tête du CSV avec les noms des colonnes
fputcsv($output, ['ID', 'Élève', 'Dictée', 'Mots corrects', 'Mots omis', 'Fautes orthographe', 'Score']);

// Récupération des productions avec jointures sur les tables eleves et dictees
// pour obtenir les informations sur l'élève et le texte original de la dictée
$productions = $pdo->query("SELECT p.id_production, p.texte_corrige, d.contenu AS texte_original, e.nom, e.prenom, d.titre
                             FROM productions p
                             JOIN eleves e ON p.id_eleve = e.id_eleve
                             JOIN dictees d ON p.id_dictee = d.id_dictee")->fetchAll(PDO::FETCH_ASSOC);

// Traitement de chaque production pour l'analyse et l'export CSV
foreach ($productions as $p) {
    // Conversion des textes en tableaux de mots, en minuscules pour faciliter la comparaison
    $original = preg_split('/\s+/', strtolower(trim($p['texte_original'])));
    $corrige = preg_split('/\s+/', strtolower(trim($p['texte_corrige'])));
    
    // Initialisation des compteurs et tableaux pour l'analyse
    $correct = 0;
    $omissions = [];
    $fautes = [];
    
    // Parcours des mots du texte original pour les comparer avec ceux du texte corrigé
    foreach ($original as $i => $mot) {
        if (!isset($corrige[$i])) {
            // Cas où le mot est absent du texte corrigé (omission)
            $omissions[] = $mot;
        } elseif ($corrige[$i] !== $mot) {
            // Cas où le mot est différent (faute d'orthographe)
            $fautes[] = $corrige[$i];
        } else {
            // Cas où le mot est correctement écrit
            $correct++;
        }
    }
    
    // Calcul du nombre total de mots dans le texte original
    $total = count($original);
    
    // Formatage du score (mots corrects / total des mots)
    $score = "$correct / $total";
    
    // Écriture d'une ligne dans le fichier CSV pour cette production
    // Note: les mots omis et les fautes sont concaténés avec des espaces entre eux
    fputcsv($output, [
        $p['id_production'],
        $p['prenom'] . ' ' . $p['nom'],
        $p['titre'],
        $correct,
        implode(' ', $omissions),
        implode(' ', $fautes),
        $score
    ]);
}

// Fermeture du flux de sortie CSV
fclose($output);

// Arrêt de l'exécution du script PHP pour éviter tout contenu supplémentaire
exit;