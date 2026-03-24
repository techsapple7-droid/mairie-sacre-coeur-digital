<?php
// ============================================================
//  config.php — Connexion à la base de données
//  Mairie de Sacré-Cœur, Dakar
// ============================================================

// --- Paramètres de connexion (à adapter selon l'environnement) ---
define('DB_HOST',     'localhost');
define('DB_USER',     'root');        // Remplacer en production
define('DB_PASSWORD', '');            // Remplacer en production
define('DB_NAME',     'mairie_sacre_coeur');
define('DB_PORT',     3306);
define('DB_CHARSET',  'utf8mb4');

// --- Paramètres généraux de l'application ---
define('APP_NAME',    'Mairie de Sacré-Cœur');
define('APP_URL',     'http://localhost');   // Mettre l'URL réelle en prod
define('APP_VERSION', '1.0.0');

// --- Fuseau horaire ---
date_default_timezone_set('Africa/Dakar');

// --- Affichage des erreurs (désactiver en production) ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ============================================================
//  Fonction de connexion
//  Retourne un objet mysqli ou stoppe l'exécution en cas d'échec
// ============================================================
function get_db_connection() {
    $conn = mysqli_connect(
        DB_HOST,
        DB_USER,
        DB_PASSWORD,
        DB_NAME,
        DB_PORT
    );

    if (!$conn) {
        // En production : logger l'erreur, ne pas afficher les détails
        error_log('Erreur de connexion MySQL : ' . mysqli_connect_error());
        die(json_encode([
            'success' => false,
            'message' => 'Impossible de se connecter à la base de données. Veuillez réessayer plus tard.'
        ]));
    }

    // Forcer l'encodage UTF-8 multibyte
    mysqli_set_charset($conn, DB_CHARSET);

    // Activer le mode strict SQL
    mysqli_query($conn, "SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE'");

    return $conn;
}

// ============================================================
//  Fonctions utilitaires globales
// ============================================================

/**
 * Échappe et nettoie une chaîne avant usage dans les requêtes
 */
function clean_input($conn, $data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Génère un numéro de suivi unique (ex: MSC-2025-A3F7)
 */
function generate_numero_suivi() {
    $annee  = date('Y');
    $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    return "MSC-{$annee}-{$random}";
}

/**
 * Redirige vers une URL et stoppe l'exécution
 */
function redirect($url) {
    header("Location: {$url}");
    exit();
}

/**
 * Retourne un message flash stocké en session
 */
function set_flash($type, $message) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
