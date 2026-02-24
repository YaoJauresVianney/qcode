<?php
require '../vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

// ==========================
// Connexion BDD
// ==========================
$pdo = new PDO(
    "mysql:host=localhost;dbname=mes_tests;charset=utf8mb4",
    "root",
    "",
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

// ==========================
// Dossier de sortie
// ==========================
$qrDirectory = __DIR__ . '/imgs/';
if (!is_dir($qrDirectory)) {
    mkdir($qrDirectory, 0755, true);
}

// ==========================
// Récupération des candidats
// ==========================
$stmt       = $pdo->query("SELECT id, name FROM candidates");
$candidates = $stmt->fetchAll();
$total      = count($candidates);

echo "🔄 Génération de $total QR codes...\n\n";

// ==========================
// Préparation unique du UPDATE
// ==========================
$update  = $pdo->prepare("UPDATE candidates SET qr_code_path = ? WHERE id = ?");
$success = 0;
$errors  = [];

$pdo->beginTransaction();

foreach ($candidates as $candidate) {
    try {
        $qrFileName = 'candidate_' . $candidate['id'] . '.png';
        $qrFilePath = $qrDirectory . $qrFileName;

        // ✅ On encode l'ID plutôt que le nom
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data('candidate_id:' . $candidate['id'])
            ->size(300)
            ->margin(10)
            ->build();

        $result->saveToFile($qrFilePath);

        // Vérification que le fichier existe bien
        if (!file_exists($qrFilePath)) {
            throw new \RuntimeException("Fichier non créé : $qrFilePath");
        }

        $update->execute(['imgs/' . $qrFileName, $candidate['id']]);
        $success++;

        echo "✅ [{$success}/{$total}] QR généré : {$candidate['name']}\n";

    } catch (\Exception $e) {
        $errors[] = "❌ Erreur pour {$candidate['name']} (ID {$candidate['id']}) : " . $e->getMessage();
    }
}

// ==========================
// Commit ou rollback
// ==========================
if (empty($errors)) {
    $pdo->commit();
    echo "\n🎉 Succès total : $success QR codes générés et enregistrés.";
} else {
    $pdo->rollBack();
    echo "\n⚠️ Rollback effectué. Erreurs rencontrées :\n";
    foreach ($errors as $error) {
        echo $error . "\n";
    }
}