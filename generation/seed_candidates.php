<?php

// ==========================================
// Configuration de la connexion
// ==========================================
$host    = 'localhost';
$db      = 'mes_tests';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// ==========================================
// Connexion
// ==========================================
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log($e->getMessage());
    die("❌ Impossible de se connecter à la base de données.");
}

// ==========================================
// Préparation des données
// ==========================================
$totalCandidats = 1000;
$batchSize      = 200;

$allCandidates = [];
for ($i = 1; $i <= $totalCandidats; $i++) {
    $allCandidates[] = "Candidate " . $i;
}

// ==========================================
// Insertion par lots avec transaction
// ==========================================
try {
    $pdo->beginTransaction();

    $lotsTraites  = 0;
    $insertions   = 0;

    foreach (array_chunk($allCandidates, $batchSize) as $batch) {
        // Génère les placeholders : (?), (?), (?) ...
        $placeholders = implode(', ', array_fill(0, count($batch), '(?)'));
        $sql  = "INSERT INTO candidates (name) VALUES $placeholders";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($batch);

        $insertions  += count($batch);
        $lotsTraites++;

        echo "✅ Lot $lotsTraites inséré — $insertions / $totalCandidats candidats traités." . PHP_EOL;
    }

    $pdo->commit();

    echo PHP_EOL . "🎉 Insertion terminée : $insertions candidats insérés avec succès dans 'mes_tests'.";

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    echo "❌ Erreur lors de l'insertion. Rollback effectué." . PHP_EOL;
    echo "   Détail : " . $e->getMessage();
}