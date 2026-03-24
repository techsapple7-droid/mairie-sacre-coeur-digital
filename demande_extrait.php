<?php
// ============================================================
//  demande_extrait.php — Demande d'extrait de naissance
//  Mairie de Sacré-Cœur, Dakar
// ============================================================
require_once 'config.php';
session_start();

// ── État initial
$success      = false;
$numero_suivi = '';
$errors       = [];
$old          = [];   // repopulation du formulaire en cas d'erreur

// ============================================================
//  TRAITEMENT DU FORMULAIRE (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $conn = get_db_connection();

    // ── 1. Récupération et nettoyage des champs
    $demandeur_nom       = trim(mysqli_real_escape_string($conn, $_POST['demandeur_nom']       ?? ''));
    $demandeur_prenom    = trim(mysqli_real_escape_string($conn, $_POST['demandeur_prenom']    ?? ''));
    $demandeur_telephone = trim(mysqli_real_escape_string($conn, $_POST['demandeur_telephone'] ?? ''));
    $demandeur_email     = trim(mysqli_real_escape_string($conn, $_POST['demandeur_email']     ?? ''));

    $concerne_nom            = trim(mysqli_real_escape_string($conn, $_POST['concerne_nom']            ?? ''));
    $concerne_prenom         = trim(mysqli_real_escape_string($conn, $_POST['concerne_prenom']         ?? ''));
    $concerne_date_naissance = trim(mysqli_real_escape_string($conn, $_POST['concerne_date_naissance'] ?? ''));
    $concerne_lieu_naissance = trim(mysqli_real_escape_string($conn, $_POST['concerne_lieu_naissance'] ?? ''));
    $numero_acte_original    = trim(mysqli_real_escape_string($conn, $_POST['numero_acte_original']    ?? ''));

    $motif          = trim(mysqli_real_escape_string($conn, $_POST['motif']          ?? ''));
    $nombre_copies  = (int)($_POST['nombre_copies'] ?? 1);
    $mode_reception = trim(mysqli_real_escape_string($conn, $_POST['mode_reception'] ?? ''));

    // Sauvegarde pour repopulation
    $old = [
        'demandeur_nom'           => $_POST['demandeur_nom']           ?? '',
        'demandeur_prenom'        => $_POST['demandeur_prenom']        ?? '',
        'demandeur_telephone'     => $_POST['demandeur_telephone']     ?? '',
        'demandeur_email'         => $_POST['demandeur_email']         ?? '',
        'concerne_nom'            => $_POST['concerne_nom']            ?? '',
        'concerne_prenom'         => $_POST['concerne_prenom']         ?? '',
        'concerne_date_naissance' => $_POST['concerne_date_naissance'] ?? '',
        'concerne_lieu_naissance' => $_POST['concerne_lieu_naissance'] ?? '',
        'numero_acte_original'    => $_POST['numero_acte_original']    ?? '',
        'motif'                   => $_POST['motif']                   ?? '',
        'nombre_copies'           => $_POST['nombre_copies']           ?? '1',
        'mode_reception'          => $_POST['mode_reception']          ?? '',
    ];

    // ── 2. Validation
    if (empty($demandeur_nom))       $errors['demandeur_nom']       = 'Le nom du demandeur est obligatoire.';
    if (empty($demandeur_prenom))    $errors['demandeur_prenom']    = 'Le prénom du demandeur est obligatoire.';
    if (empty($demandeur_telephone)) $errors['demandeur_telephone'] = 'Le téléphone est obligatoire.';

    if (!empty($demandeur_email) && !filter_var($_POST['demandeur_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['demandeur_email'] = 'Adresse email invalide.';
    }

    if (empty($concerne_nom))    $errors['concerne_nom']    = 'Le nom de la personne concernée est obligatoire.';
    if (empty($concerne_prenom)) $errors['concerne_prenom'] = 'Le prénom est obligatoire.';

    if (empty($concerne_date_naissance)) {
        $errors['concerne_date_naissance'] = 'La date de naissance est obligatoire.';
    } elseif (strtotime($concerne_date_naissance) > time()) {
        $errors['concerne_date_naissance'] = 'La date de naissance ne peut pas être dans le futur.';
    }

    if (empty($concerne_lieu_naissance)) $errors['concerne_lieu_naissance'] = 'Le lieu de naissance est obligatoire.';
    if (empty($numero_acte_original))    $errors['numero_acte_original']    = 'Le numéro d\'acte original est obligatoire.';

    if ($nombre_copies < 1 || $nombre_copies > 10) {
        $errors['nombre_copies'] = 'Le nombre de copies doit être entre 1 et 10.';
    }

    if (!in_array($mode_reception, ['Email', 'WhatsApp'])) {
        $errors['mode_reception'] = 'Veuillez choisir un mode de réception valide.';
    }

    // Vérifier email requis si mode Email
    if ($mode_reception === 'Email' && empty($demandeur_email)) {
        $errors['demandeur_email'] = 'L\'email est requis pour la réception par email.';
    }

    // ── 3. Insertion si aucune erreur
    if (empty($errors)) {

        // Générer un numéro de suivi unique
        do {
            $numero_suivi_gen = generate_numero_suivi();
            $check = mysqli_query($conn,
                "SELECT id FROM demandes WHERE numero_suivi = '$numero_suivi_gen' LIMIT 1");
        } while (mysqli_num_rows($check) > 0);

        // Stocker le mode réception dans le motif (champ libre étendu)
        $motif_complet = $motif;
        $motif_note    = "Mode réception : $mode_reception | N° acte original : $numero_acte_original";
        if (!empty($motif_complet)) {
            $motif_complet .= " — $motif_note";
        } else {
            $motif_complet = $motif_note;
        }
        $motif_complet = mysqli_real_escape_string($conn, $motif_complet);

        $sql = "INSERT INTO demandes (
                    demandeur_nom, demandeur_prenom, demandeur_telephone, demandeur_email,
                    concerne_nom, concerne_prenom, concerne_date_naissance, concerne_lieu_naissance,
                    motif, nombre_copies, statut, numero_suivi
                ) VALUES (
                    '$demandeur_nom', '$demandeur_prenom', '$demandeur_telephone', '$demandeur_email',
                    '$concerne_nom', '$concerne_prenom', '$concerne_date_naissance', '$concerne_lieu_naissance',
                    '$motif_complet', $nombre_copies, 'en_attente', '$numero_suivi_gen'
                )";

        if (mysqli_query($conn, $sql)) {
            $success      = true;
            $numero_suivi = $numero_suivi_gen;
            $old          = []; // Vider le formulaire
        } else {
            $errors['global'] = 'Erreur lors de l\'enregistrement : ' . mysqli_error($conn);
        }
    }

    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Demande d'extrait de naissance — Mairie de Sacré-Cœur</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet"/>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['"Playfair Display"', 'serif'],
                        body:    ['"DM Sans"', 'sans-serif'],
                    },
                    colors: {
                        marine: { DEFAULT: '#0D2B55', light: '#1A3F7A', dark: '#091D3A' },
                        or:     { DEFAULT: '#C9941A', light: '#E8B84B', pale: '#FDF4E3' },
                        sable:  '#F5F0E8',
                        encre:  '#1C1C2E',
                    },
                    animation: {
                        'fade-up':   'fadeUp 0.6s ease forwards',
                        'pop':       'pop 0.5s cubic-bezier(.34,1.56,.64,1) forwards',
                        'draw':      'draw 1.2s ease forwards',
                        'spin-slow': 'spin 8s linear infinite',
                    },
                    keyframes: {
                        fadeUp: { from: { opacity: 0, transform: 'translateY(20px)' }, to: { opacity: 1, transform: 'translateY(0)' } },
                        pop:    { from: { opacity: 0, transform: 'scale(0.85)' },      to: { opacity: 1, transform: 'scale(1)' } },
                        draw:   { from: { 'stroke-dashoffset': '200' },                to: { 'stroke-dashoffset': '0' } },
                    },
                }
            }
        };
    </script>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2, h3 { font-family: 'Playfair Display', serif; }

        /* Champ focus animé */
        .field-input {
            transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
        }
        .field-input:focus {
            outline: none;
            border-color: #C9941A;
            box-shadow: 0 0 0 3px rgba(201,148,26,.15);
            background-color: #FFFDF7;
        }
        .field-input.error {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239,68,68,.1);
        }

        /* Step indicator */
        .step-dot { transition: all .3s ease; }
        .step-dot.active  { background: #C9941A; transform: scale(1.15); }
        .step-dot.done    { background: #15803d; }
        .step-dot.pending { background: #D1D5DB; }

        /* Mode réception card */
        .mode-card { cursor: pointer; transition: all .25s ease; }
        .mode-card:has(input:checked) {
            border-color: #C9941A;
            background-color: #FDF4E3;
            box-shadow: 0 0 0 3px rgba(201,148,26,.15);
        }

        /* Cercle SVG check success */
        .check-circle { stroke-dasharray: 200; stroke-dashoffset: 200; }
        .animate-draw  { animation: draw 1.2s ease .3s forwards; }

        /* Gold separator */
        .gold-line { width: 48px; height: 3px; background: linear-gradient(90deg,#C9941A,#E8B84B); border-radius: 2px; }

        /* Bouton submit */
        .btn-submit {
            background: linear-gradient(135deg,#C9941A 0%,#E8B84B 100%);
            transition: all .25s ease;
        }
        .btn-submit:hover:not(:disabled) {
            box-shadow: 0 8px 28px rgba(201,148,26,.45);
            transform: translateY(-2px);
        }
        .btn-submit:disabled { opacity: .6; cursor: not-allowed; }

        /* Section header stripe */
        .section-stripe {
            position: relative;
        }
        .section-stripe::before {
            content: '';
            position: absolute; left: 0; top: 50%; transform: translateY(-50%);
            width: 4px; height: 70%; border-radius: 2px;
            background: linear-gradient(180deg,#C9941A,#E8B84B);
        }
    </style>
</head>

<body class="bg-sable min-h-screen antialiased">

<!-- ══ HEADER ══════════════════════════════════════════════ -->
<header class="bg-marine shadow-lg">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center gap-3">
                <a href="index.php" class="flex items-center gap-3 group">
                    <div class="w-9 h-9">
                        <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="24" cy="24" r="22" stroke="#C9941A" stroke-width="2"/>
                            <path d="M24 8L28 18H38L30 24L33 34L24 28L15 34L18 24L10 18H20L24 8Z" fill="#C9941A" opacity=".85"/>
                            <circle cx="24" cy="24" r="4" fill="#E8B84B"/>
                        </svg>
                    </div>
                    <span class="text-white font-display text-lg group-hover:text-or transition-colors">
                        Mairie de Sacré-Cœur
                    </span>
                </a>
            </div>
            <a href="index.php"
               class="flex items-center gap-2 text-white/60 hover:text-or text-sm transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 19l-7-7 7-7"/>
                </svg>
                Retour à l'accueil
            </a>
        </div>
    </div>
</header>

<!-- ══ HERO BARRE ══════════════════════════════════════════ -->
<div class="bg-gradient-to-r from-marine to-marine-light py-10 px-4 relative overflow-hidden">
    <div class="absolute inset-0 opacity-5"
         style="background-image:repeating-linear-gradient(45deg,#fff 0,#fff 1px,transparent 0,transparent 50%);background-size:20px 20px;"></div>
    <div class="max-w-5xl mx-auto relative z-10">
        <div class="flex items-center gap-3 mb-2">
            <div class="w-10 h-10 rounded-xl bg-or/20 flex items-center justify-center">
                <svg class="w-5 h-5 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-or text-xs font-semibold tracking-widest uppercase">État civil</p>
                <h1 class="text-white font-display text-2xl md:text-3xl">Demande d'extrait de naissance</h1>
            </div>
        </div>
        <p class="text-white/50 text-sm ml-14 max-w-xl">
            Remplissez le formulaire ci-dessous. Votre demande sera traitée sous 48 h ouvrées.
        </p>
    </div>
</div>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

<?php if ($success): ?>
<!-- ════════════════════════════════════════════════════════ -->
<!--                  MESSAGE DE SUCCÈS                      -->
<!-- ════════════════════════════════════════════════════════ -->
<div class="animate-pop flex flex-col items-center text-center py-16 px-6
            bg-white rounded-3xl shadow-xl border border-green-100 max-w-2xl mx-auto">

    <!-- Cercle check animé -->
    <div class="relative w-28 h-28 mb-8">
        <div class="absolute inset-0 rounded-full bg-green-50 animate-ping opacity-25"></div>
        <svg class="w-28 h-28" viewBox="0 0 100 100">
            <circle cx="50" cy="50" r="44" fill="#f0fdf4" stroke="#bbf7d0" stroke-width="2"/>
            <circle cx="50" cy="50" r="44" fill="none" stroke="#15803d" stroke-width="4"
                    stroke-linecap="round" class="check-circle animate-draw"/>
            <path d="M30 52 L44 66 L70 36" fill="none" stroke="#15803d" stroke-width="5"
                  stroke-linecap="round" stroke-linejoin="round"
                  class="check-circle animate-draw" style="animation-delay:.6s"/>
        </svg>
    </div>

    <h2 class="font-display text-3xl text-marine mb-2">Demande enregistrée !</h2>
    <div class="w-12 h-0.5 bg-or mx-auto mb-4 rounded-full"></div>
    <p class="text-encre/60 mb-8 max-w-md">
        Votre demande d'extrait de naissance a été soumise avec succès.
        Conservez précieusement votre numéro de suivi.
    </p>

    <!-- Numéro de suivi mis en valeur -->
    <div class="bg-or/8 border-2 border-or/30 rounded-2xl px-10 py-5 mb-8 w-full max-w-sm">
        <p class="text-xs font-semibold text-encre/50 uppercase tracking-widest mb-1">
            Numéro de suivi
        </p>
        <p class="font-mono text-3xl font-bold text-marine tracking-widest">
            <?= htmlspecialchars($numero_suivi) ?>
        </p>
    </div>

    <!-- Timeline du traitement -->
    <div class="w-full max-w-md mb-8 text-left">
        <p class="text-xs font-semibold uppercase tracking-wider text-encre/40 mb-4">
            Étapes de traitement
        </p>
        <?php
        $steps = [
            ['done',    'Demande reçue',              'À l\'instant'],
            ['active',  'Vérification administrative', 'Sous 24 h'],
            ['pending', 'Traitement & signature',      'Sous 48 h'],
            ['pending', 'Disponible au retrait',       'Notification SMS/email'],
        ];
        foreach ($steps as $s):
        ?>
        <div class="flex items-start gap-3 mb-3">
            <span class="w-6 h-6 rounded-full flex-shrink-0 flex items-center justify-center mt-0.5
                <?= $s[0] === 'done'    ? 'bg-green-100 text-green-700' :
                   ($s[0] === 'active'  ? 'bg-or/20 text-or' :
                                          'bg-gray-100 text-gray-400') ?>">
                <?php if ($s[0] === 'done'): ?>
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                <?php elseif ($s[0] === 'active'): ?>
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                    </svg>
                <?php else: ?>
                    <span class="w-2 h-2 rounded-full bg-gray-300 block"></span>
                <?php endif; ?>
            </span>
            <div class="flex-1 flex items-center justify-between">
                <span class="text-sm <?= $s[0] === 'pending' ? 'text-encre/40' : 'text-encre/80 font-medium' ?>">
                    <?= htmlspecialchars($s[1]) ?>
                </span>
                <span class="text-xs text-encre/35"><?= htmlspecialchars($s[2]) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 w-full max-w-sm">
        <a href="suivi.php?numero=<?= urlencode($numero_suivi) ?>"
           class="flex-1 btn-submit text-white text-sm font-semibold px-6 py-3 rounded-xl
                  text-center flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            Suivre ma demande
        </a>
        <a href="index.php"
           class="flex-1 border border-marine/20 text-marine text-sm font-medium px-6 py-3
                  rounded-xl text-center hover:bg-marine hover:text-white transition-colors">
            Accueil
        </a>
    </div>
</div>

<?php else: ?>
<!-- ════════════════════════════════════════════════════════ -->
<!--                      FORMULAIRE                         -->
<!-- ════════════════════════════════════════════════════════ -->

<!-- Erreur globale -->
<?php if (!empty($errors['global'])): ?>
<div class="mb-6 flex items-start gap-3 bg-red-50 border border-red-200 text-red-800
            text-sm rounded-xl px-4 py-3 animate-fade-up">
    <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
    </svg>
    <?= htmlspecialchars($errors['global']) ?>
</div>
<?php endif; ?>

<?php if (!empty($errors) && !isset($errors['global'])): ?>
<div class="mb-6 flex items-start gap-3 bg-amber-50 border border-amber-200 text-amber-900
            text-sm rounded-xl px-4 py-3 animate-fade-up">
    <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
    </svg>
    Veuillez corriger les <?= count($errors) ?> erreur(s) ci-dessous avant de soumettre.
</div>
<?php endif; ?>

<form action="demande_extrait.php" method="POST" id="form-demande" novalidate>

    <!-- ───────────────────────────────────────────────── -->
    <!-- SECTION 1 : Identité du demandeur               -->
    <!-- ───────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden
                animate-fade-up" style="animation-delay:.05s">
        <div class="px-6 pt-6 pb-4 border-b border-gray-50 flex items-center gap-3">
            <div class="section-stripe pl-5">
                <h2 class="font-display text-xl text-marine">Vos informations</h2>
                <p class="text-encre/50 text-xs mt-0.5">Coordonnées de la personne qui fait la demande</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            <!-- Nom -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Nom <span class="text-red-400">*</span>
                </label>
                <input type="text" name="demandeur_nom"
                       value="<?= htmlspecialchars($old['demandeur_nom'] ?? '') ?>"
                       placeholder="DIALLO"
                       class="field-input w-full border <?= isset($errors['demandeur_nom']) ? 'error border-red-300' : 'border-gray-200' ?>
                              rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                <?php if (isset($errors['demandeur_nom'])): ?>
                <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <?= htmlspecialchars($errors['demandeur_nom']) ?>
                </p>
                <?php endif; ?>
            </div>

            <!-- Prénom -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Prénom <span class="text-red-400">*</span>
                </label>
                <input type="text" name="demandeur_prenom"
                       value="<?= htmlspecialchars($old['demandeur_prenom'] ?? '') ?>"
                       placeholder="Mamadou"
                       class="field-input w-full border <?= isset($errors['demandeur_prenom']) ? 'error border-red-300' : 'border-gray-200' ?>
                              rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                <?php if (isset($errors['demandeur_prenom'])): ?>
                <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <?= htmlspecialchars($errors['demandeur_prenom']) ?>
                </p>
                <?php endif; ?>
            </div>

            <!-- Téléphone -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Téléphone <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-encre/40 text-sm select-none">🇸🇳</span>
                    <input type="tel" name="demandeur_telephone"
                           value="<?= htmlspecialchars($old['demandeur_telephone'] ?? '') ?>"
                           placeholder="+221 77 000 00 00"
                           class="field-input w-full border <?= isset($errors['demandeur_telephone']) ? 'error border-red-300' : 'border-gray-200' ?>
                                  rounded-xl pl-10 pr-4 py-3 text-sm text-encre bg-white"/>
                </div>
                <?php if (isset($errors['demandeur_telephone'])): ?>
                <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <?= htmlspecialchars($errors['demandeur_telephone']) ?>
                </p>
                <?php endif; ?>
            </div>

            <!-- Email -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Adresse email
                    <span class="text-encre/30 font-normal normal-case tracking-normal ml-1">(requis si réception par email)</span>
                </label>
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-encre/30"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <input type="email" name="demandeur_email"
                           value="<?= htmlspecialchars($old['demandeur_email'] ?? '') ?>"
                           placeholder="exemple@email.com"
                           class="field-input w-full border <?= isset($errors['demandeur_email']) ? 'error border-red-300' : 'border-gray-200' ?>
                                  rounded-xl pl-10 pr-4 py-3 text-sm text-encre bg-white"/>
                </div>
                <?php if (isset($errors['demandeur_email'])): ?>
                <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <?= htmlspecialchars($errors['demandeur_email']) ?>
                </p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ───────────────────────────────────────────────── -->
    <!-- SECTION 2 : Personne concernée                   -->
    <!-- ───────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden
                animate-fade-up" style="animation-delay:.12s">
        <div class="px-6 pt-6 pb-4 border-b border-gray-50 flex items-center gap-3">
            <div class="section-stripe pl-5">
                <h2 class="font-display text-xl text-marine">Personne concernée par l'extrait</h2>
                <p class="text-encre/50 text-xs mt-0.5">Informations figurant sur l'acte de naissance original</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            <!-- Nom concerné -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Nom complet <span class="text-red-400">*</span>
                </label>
                <input type="text" name="concerne_nom"
                       value="<?= htmlspecialchars($old['concerne_nom'] ?? '') ?>"
                       placeholder="Nom de naissance"
                       class="field-input w-full border <?= isset($errors['concerne_nom']) ? 'error border-red-300' : 'border-gray-200' ?>
                              rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                <?php if (isset($errors['concerne_nom'])): ?>
                <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['concerne_nom']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Prénom concerné -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Prénom(s) <span class="text-red-400">*</span>
                </label>
                <input type="text" name="concerne_prenom"
                       value="<?= htmlspecialchars($old['concerne_prenom'] ?? '') ?>"
                       placeholder="Prénom(s) de la personne"
                       class="field-input w-full border <?= isset($errors['concerne_prenom']) ? 'error border-red-300' : 'border-gray-200' ?>
                              rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                <?php if (isset($errors['concerne_prenom'])): ?>
                <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['concerne_prenom']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Date de naissance -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Date de naissance <span class="text-red-400">*</span>
                </label>
                <input type="date" name="concerne_date_naissance"
                       value="<?= htmlspecialchars($old['concerne_date_naissance'] ?? '') ?>"
                       max="<?= date('Y-m-d') ?>"
                       class="field-input w-full border <?= isset($errors['concerne_date_naissance']) ? 'error border-red-300' : 'border-gray-200' ?>
                              rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                <?php if (isset($errors['concerne_date_naissance'])): ?>
                <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['concerne_date_naissance']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Lieu de naissance -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Lieu de naissance <span class="text-red-400">*</span>
                </label>
                <input type="text" name="concerne_lieu_naissance"
                       value="<?= htmlspecialchars($old['concerne_lieu_naissance'] ?? '') ?>"
                       placeholder="Dakar, Thiès…"
                       class="field-input w-full border <?= isset($errors['concerne_lieu_naissance']) ? 'error border-red-300' : 'border-gray-200' ?>
                              rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                <?php if (isset($errors['concerne_lieu_naissance'])): ?>
                <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['concerne_lieu_naissance']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Numéro d'acte original -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Numéro d'acte de naissance original <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-encre/30"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                    </svg>
                    <input type="text" name="numero_acte_original"
                           value="<?= htmlspecialchars($old['numero_acte_original'] ?? '') ?>"
                           placeholder="Ex: 2024-SC-04521"
                           class="field-input w-full border <?= isset($errors['numero_acte_original']) ? 'error border-red-300' : 'border-gray-200' ?>
                                  rounded-xl pl-10 pr-4 py-3 text-sm font-mono text-encre bg-white
                                  tracking-wider uppercase"/>
                </div>
                <p class="text-encre/35 text-xs mt-1.5">
                    Numéro inscrit sur votre acte de naissance ou carnet de famille.
                </p>
                <?php if (isset($errors['numero_acte_original'])): ?>
                <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['numero_acte_original']) ?></p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ───────────────────────────────────────────────── -->
    <!-- SECTION 3 : Détails de la demande                -->
    <!-- ───────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden
                animate-fade-up" style="animation-delay:.19s">
        <div class="px-6 pt-6 pb-4 border-b border-gray-50">
            <div class="section-stripe pl-5">
                <h2 class="font-display text-xl text-marine">Détails de la demande</h2>
                <p class="text-encre/50 text-xs mt-0.5">Précisez le nombre de copies et l'usage prévu</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            <!-- Motif -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Motif / Usage
                </label>
                <select name="motif"
                        class="field-input w-full border border-gray-200 rounded-xl px-4 py-3
                               text-sm text-encre bg-white cursor-pointer">
                    <option value="">— Sélectionner un motif —</option>
                    <?php
                    $motifs = ['Inscription scolaire','Passeport / Visa','CNI / CEDEAO','Mariage',
                               'Pension / Retraite','Succession / Héritage','Autre'];
                    foreach ($motifs as $m):
                        $sel = (($old['motif'] ?? '') === $m) ? 'selected' : '';
                    ?>
                    <option value="<?= htmlspecialchars($m) ?>" <?= $sel ?>>
                        <?= htmlspecialchars($m) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Nombre de copies -->
            <div>
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                    Nombre de copies <span class="text-red-400">*</span>
                </label>
                <div class="flex items-center gap-3">
                    <button type="button" onclick="changeQty(-1)"
                            class="w-10 h-10 rounded-xl border border-gray-200 flex items-center
                                   justify-center text-encre/60 hover:bg-or/10 hover:border-or/40
                                   hover:text-or transition-all text-lg font-bold">−</button>
                    <input type="number" name="nombre_copies" id="nombre_copies"
                           value="<?= (int)($old['nombre_copies'] ?? 1) ?>"
                           min="1" max="10" readonly
                           class="w-16 text-center border border-gray-200 rounded-xl py-2.5
                                  text-sm font-semibold text-marine bg-white field-input"/>
                    <button type="button" onclick="changeQty(1)"
                            class="w-10 h-10 rounded-xl border border-gray-200 flex items-center
                                   justify-center text-encre/60 hover:bg-or/10 hover:border-or/40
                                   hover:text-or transition-all text-lg font-bold">+</button>
                    <span class="text-xs text-encre/40">copie(s) — max. 10</span>
                </div>
                <?php if (isset($errors['nombre_copies'])): ?>
                <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['nombre_copies']) ?></p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ───────────────────────────────────────────────── -->
    <!-- SECTION 4 : Mode de réception                    -->
    <!-- ───────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-8 overflow-hidden
                animate-fade-up" style="animation-delay:.25s">
        <div class="px-6 pt-6 pb-4 border-b border-gray-50">
            <div class="section-stripe pl-5">
                <h2 class="font-display text-xl text-marine">Mode de réception de la notification</h2>
                <p class="text-encre/50 text-xs mt-0.5">
                    Comment souhaitez-vous être notifié(e) quand votre document est prêt ?
                </p>
            </div>
        </div>
        <div class="p-6">
            <?php if (isset($errors['mode_reception'])): ?>
            <p class="text-red-500 text-xs mb-3 flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <?= htmlspecialchars($errors['mode_reception']) ?>
            </p>
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                <!-- Email -->
                <label class="mode-card border-2 rounded-2xl p-5 flex items-start gap-4
                              <?= ($old['mode_reception'] ?? '') === 'Email'
                                  ? 'border-or bg-or/5' : 'border-gray-200' ?>">
                    <input type="radio" name="mode_reception" value="Email"
                           <?= ($old['mode_reception'] ?? '') === 'Email' ? 'checked' : '' ?>
                           class="sr-only"/>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-semibold text-marine text-sm">Notification par Email</p>
                        <p class="text-encre/50 text-xs mt-0.5 leading-relaxed">
                            Recevez une confirmation et un lien de suivi sur votre adresse email.
                        </p>
                    </div>
                </label>

                <!-- WhatsApp -->
                <label class="mode-card border-2 rounded-2xl p-5 flex items-start gap-4
                              <?= ($old['mode_reception'] ?? '') === 'WhatsApp'
                                  ? 'border-or bg-or/5' : 'border-gray-200' ?>">
                    <input type="radio" name="mode_reception" value="WhatsApp"
                           <?= ($old['mode_reception'] ?? '') === 'WhatsApp' ? 'checked' : '' ?>
                           class="sr-only"/>
                    <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6 text-green-500" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-semibold text-marine text-sm">Notification par WhatsApp</p>
                        <p class="text-encre/50 text-xs mt-0.5 leading-relaxed">
                            Recevez un message WhatsApp sur le numéro de téléphone renseigné.
                        </p>
                    </div>
                </label>

            </div>
        </div>
    </div>

    <!-- ───────────────────────────────────────────────── -->
    <!-- BOUTON DE SOUMISSION                             -->
    <!-- ───────────────────────────────────────────────── -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4
                animate-fade-up" style="animation-delay:.32s">
        <p class="text-xs text-encre/40 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955
                         0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622
                         5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            Vos données sont protégées et traitées de façon confidentielle.
        </p>
        <button type="submit" id="btn-submit"
                class="btn-submit w-full sm:w-auto text-white font-semibold text-sm
                       px-10 py-4 rounded-2xl flex items-center justify-center gap-2.5
                       shadow-gold">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
            </svg>
            Soumettre ma demande
        </button>
    </div>

</form>
<?php endif; ?>

</div><!-- /max-w-5xl -->

<!-- ══ FOOTER MINIMAL ══════════════════════════════════ -->
<footer class="mt-16 border-t border-gray-200 py-6 text-center text-xs text-encre/35">
    © <?= date('Y') ?> Mairie de Sacré-Cœur — Dakar, Sénégal
</footer>

<script>
    // ── Compteur copies
    function changeQty(delta) {
        const input = document.getElementById('nombre_copies');
        let val = parseInt(input.value) + delta;
        val = Math.min(10, Math.max(1, val));
        input.value = val;
    }

    // ── Soumission avec spinner
    const form = document.getElementById('form-demande');
    const btn  = document.getElementById('btn-submit');
    if (form && btn) {
        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.innerHTML = `
                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Envoi en cours…`;
        });
    }

    // ── Sélection visuelle des cartes mode réception
    document.querySelectorAll('input[name="mode_reception"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.mode-card').forEach(function(card) {
                card.classList.remove('border-or', 'bg-or/5');
                card.classList.add('border-gray-200');
            });
            const parent = this.closest('.mode-card');
            if (parent) {
                parent.classList.add('border-or', 'bg-or/5');
                parent.classList.remove('border-gray-200');
            }
        });
    });
</script>

</body>
</html>
