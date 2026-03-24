<?php
// ============================================================
//  suivi.php — Suivi de dossier citoyen
//  Mairie de Sacré-Cœur, Dakar
// ============================================================
require_once 'config.php';

$demande       = null;
$error_message = '';
$numero_saisi  = trim($_GET['numero'] ?? '');

// ══════════════════════════════════════════════════════════
//  RECHERCHE DE LA DEMANDE
// ══════════════════════════════════════════════════════════
if (!empty($numero_saisi)) {

    $conn = get_db_connection();
    $num  = mysqli_real_escape_string($conn, strtoupper($numero_saisi));

    $sql = "SELECT d.*,
                   CONCAT(u.prenom, ' ', u.nom) AS agent_nom
            FROM demandes d
            LEFT JOIN utilisateurs u ON u.id = d.traite_par
            WHERE d.numero_suivi = '$num'
            LIMIT 1";

    $res = mysqli_query($conn, $sql);

    if ($res && mysqli_num_rows($res) > 0) {
        $demande = mysqli_fetch_assoc($res);
    } else {
        $error_message = "Aucune demande trouvée pour le numéro <strong>"
            . htmlspecialchars($numero_saisi) . "</strong>.<br>"
            . "Vérifiez l'orthographe ou contactez le guichet.";
    }

    mysqli_close($conn);
}

// ── Helpers

// Retourne la config complète d'un statut
function statut_config($statut) {
    return [
        'en_attente' => [
            'label'    => 'En attente',
            'sublabel' => 'Votre demande a été reçue et est en attente de traitement.',
            'color'    => 'amber',
            'icon'     => 'clock',
            'step'     => 1,
            'ring'     => 'ring-amber-300',
            'bg'       => 'bg-amber-50',
            'border'   => 'border-amber-200',
            'text'     => 'text-amber-800',
            'dot'      => 'bg-amber-400',
            'badge'    => 'bg-amber-100 text-amber-800 border-amber-300',
        ],
        'en_traitement' => [
            'label'    => 'En traitement',
            'sublabel' => 'Un agent examine actuellement votre dossier.',
            'color'    => 'blue',
            'icon'     => 'refresh',
            'step'     => 2,
            'ring'     => 'ring-blue-300',
            'bg'       => 'bg-blue-50',
            'border'   => 'border-blue-200',
            'text'     => 'text-blue-800',
            'dot'      => 'bg-blue-500',
            'badge'    => 'bg-blue-100 text-blue-800 border-blue-300',
        ],
        'approuvee' => [
            'label'    => 'Approuvée',
            'sublabel' => 'Votre document est prêt ! Présentez-vous au guichet avec une pièce d\'identité.',
            'color'    => 'green',
            'icon'     => 'check',
            'step'     => 3,
            'ring'     => 'ring-green-300',
            'bg'       => 'bg-green-50',
            'border'   => 'border-green-200',
            'text'     => 'text-green-800',
            'dot'      => 'bg-green-500',
            'badge'    => 'bg-green-100 text-green-800 border-green-300',
        ],
        'rejetee' => [
            'label'    => 'Rejetée',
            'sublabel' => 'Votre demande a été rejetée. Consultez les observations ci-dessous.',
            'color'    => 'red',
            'icon'     => 'x',
            'step'     => 0,
            'ring'     => 'ring-red-300',
            'bg'       => 'bg-red-50',
            'border'   => 'border-red-200',
            'text'     => 'text-red-800',
            'dot'      => 'bg-red-500',
            'badge'    => 'bg-red-100 text-red-800 border-red-300',
        ],
        'retiree' => [
            'label'    => 'Retirée',
            'sublabel' => 'Vous avez récupéré votre document au guichet. Merci !',
            'color'    => 'gray',
            'icon'     => 'archive',
            'step'     => 4,
            'ring'     => 'ring-gray-300',
            'bg'       => 'bg-gray-50',
            'border'   => 'border-gray-200',
            'text'     => 'text-gray-700',
            'dot'      => 'bg-gray-400',
            'badge'    => 'bg-gray-100 text-gray-700 border-gray-300',
        ],
    ][$statut] ?? [
        'label' => ucfirst($statut), 'sublabel' => '', 'color' => 'gray',
        'icon' => 'clock', 'step' => 0,
        'ring' => 'ring-gray-300', 'bg' => 'bg-gray-50',
        'border' => 'border-gray-200', 'text' => 'text-gray-700',
        'dot' => 'bg-gray-400', 'badge' => 'bg-gray-100 text-gray-700 border-gray-300',
    ];
}

// SVG icons inline
function icon_svg($name, $class = 'w-5 h-5') {
    $icons = [
        'clock'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'refresh' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>',
        'check'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'x'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'archive' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>',
        'doc'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        'user'    => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
        'phone'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>',
        'pin'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>',
        'cal'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
        'copies'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
        'pdf'     => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        'info'    => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'agent'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>',
    ];
    $path = $icons[$name] ?? $icons['doc'];
    return "<svg class=\"$class\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\">$path</svg>";
}

$cfg = $demande ? statut_config($demande['statut']) : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Suivi de dossier — Mairie de Sacré-Cœur</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>

    <script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    display: ['"Libre Baskerville"', 'serif'],
                    body:    ['"DM Sans"', 'sans-serif'],
                },
                colors: {
                    marine: { DEFAULT:'#0D2B55', light:'#1A3F7A', dark:'#091D3A', 50:'#EEF2F9' },
                    or:     { DEFAULT:'#C9941A', light:'#E8B84B', pale:'#FDF4E3' },
                    sable:  '#F5F0E8',
                    encre:  '#1C1C2E',
                },
                animation: {
                    'fade-up'     : 'fadeUp .55s ease forwards',
                    'fade-in'     : 'fadeIn .4s ease forwards',
                    'pop'         : 'pop .5s cubic-bezier(.34,1.56,.64,1) forwards',
                    'pulse-ring'  : 'pulseRing 2s ease-out infinite',
                    'slide-right' : 'slideRight .5s ease forwards',
                    'progress'    : 'progress 1.2s cubic-bezier(.4,0,.2,1) forwards',
                    'bounce-dot'  : 'bounceDot .8s ease-in-out infinite',
                },
                keyframes: {
                    fadeUp     : { from:{ opacity:0, transform:'translateY(18px)' }, to:{ opacity:1, transform:'translateY(0)' } },
                    fadeIn     : { from:{ opacity:0 }, to:{ opacity:1 } },
                    pop        : { from:{ opacity:0, transform:'scale(.85)' }, to:{ opacity:1, transform:'scale(1)' } },
                    pulseRing  : { '0%':{ transform:'scale(.9)', opacity:.8 }, '70%':{ transform:'scale(1.4)', opacity:0 }, '100%':{ opacity:0 } },
                    slideRight : { from:{ opacity:0, transform:'translateX(-16px)' }, to:{ opacity:1, transform:'translateX(0)' } },
                    progress   : { from:{ width:'0%' }, to:{ width:'var(--tw-progress-w)' } },
                    bounceDot  : { '0%,100%':{ transform:'translateY(0)' }, '50%':{ transform:'translateY(-5px)' } },
                },
            }
        }
    };
    </script>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2, h3 { font-family: 'Libre Baskerville', serif; }

        /* Input suivi */
        .suivi-input {
            letter-spacing: .12em;
            transition: border-color .2s, box-shadow .2s, background .2s;
        }
        .suivi-input:focus {
            outline: none;
            border-color: #C9941A;
            box-shadow: 0 0 0 4px rgba(201,148,26,.15);
            background: #FFFDF7;
        }

        /* Timeline */
        .timeline-step { position: relative; }
        .timeline-step::before {
            content: '';
            position: absolute;
            left: 19px; top: 38px;
            width: 2px; bottom: -8px;
            background: #E5E7EB;
            z-index: 0;
        }
        .timeline-step:last-child::before { display: none; }
        .timeline-step.done::before   { background: linear-gradient(180deg,#15803d,#86efac); }
        .timeline-step.active::before { background: linear-gradient(180deg,#C9941A,#E5E7EB); }

        /* Icône step */
        .step-icon {
            width: 40px; height: 40px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            position: relative; z-index: 1;
            transition: all .3s ease;
        }

        /* Barre de progression */
        .progress-bar {
            height: 6px; border-radius: 3px;
            background: #E5E7EB;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%; border-radius: 3px;
            background: linear-gradient(90deg, #C9941A, #E8B84B);
            animation: progress 1.4s cubic-bezier(.4,0,.2,1) forwards;
            width: 0;
        }

        /* Carte infos */
        .info-card { transition: box-shadow .2s, transform .2s; }
        .info-card:hover { box-shadow: 0 6px 24px rgba(13,43,85,.1); transform: translateY(-2px); }

        /* Gold line */
        .gold-line { width: 40px; height: 3px; background: linear-gradient(90deg,#C9941A,#E8B84B); border-radius:2px; }

        /* Chip */
        .chip {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 11px; font-weight: 600;
            padding: 4px 10px; border-radius: 20px; border-width: 1px;
        }
    </style>
</head>

<body class="bg-sable min-h-screen antialiased">

<!-- ══ HEADER ══════════════════════════════════════════════ -->
<header class="bg-marine shadow-lg sticky top-0 z-50">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="index.php" class="flex items-center gap-3 group">
                <div class="w-9 h-9 flex-shrink-0">
                    <svg viewBox="0 0 48 48" fill="none">
                        <circle cx="24" cy="24" r="22" stroke="#C9941A" stroke-width="2"/>
                        <path d="M24 8L28 18H38L30 24L33 34L24 28L15 34L18 24L10 18H20L24 8Z" fill="#C9941A" opacity=".85"/>
                        <circle cx="24" cy="24" r="4" fill="#E8B84B"/>
                    </svg>
                </div>
                <span class="text-white font-display text-lg group-hover:text-or transition-colors">
                    Mairie de Sacré-Cœur
                </span>
            </a>
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
                <a href="index.php"                   class="text-white/60 hover:text-white transition-colors">Accueil</a>
                <a href="demande_extrait.php"          class="text-white/60 hover:text-white transition-colors">Extraits</a>
                <a href="declaration_naissance.php"    class="text-white/60 hover:text-white transition-colors">Naissances</a>
                <a href="suivi.php"                    class="text-or border-b border-or pb-0.5">Suivi</a>
            </nav>
            <a href="index.php"
               class="flex items-center gap-1.5 text-white/60 hover:text-or text-sm transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Retour
            </a>
        </div>
    </div>
</header>

<!-- ══ HERO ════════════════════════════════════════════════ -->
<div class="bg-gradient-to-br from-marine-dark via-marine to-marine-light overflow-hidden relative">
    <!-- Motif géométrique -->
    <div class="absolute inset-0"
         style="background-image:radial-gradient(circle,rgba(255,255,255,.04) 1px,transparent 1px);background-size:30px 30px"></div>
    <!-- Halo doré -->
    <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-or/10 blur-3xl"></div>
    <div class="absolute -left-10 bottom-0 w-60 h-60 rounded-full bg-or/5 blur-2xl"></div>

    <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
        <div class="text-center mb-10">
            <div class="inline-flex items-center gap-2 bg-or/15 border border-or/30 text-or
                        text-xs font-semibold tracking-widest uppercase rounded-full px-4 py-1.5 mb-5">
                <span class="w-1.5 h-1.5 rounded-full bg-or inline-block"></span>
                Suivi en temps réel
            </div>
            <h1 class="font-display text-3xl md:text-4xl text-white mb-3">
                Suivez votre dossier
            </h1>
            <p class="text-white/55 text-sm md:text-base max-w-md mx-auto">
                Entrez votre numéro de suivi pour connaître l'état d'avancement
                de votre demande d'extrait de naissance.
            </p>
        </div>

        <!-- ── FORMULAIRE DE RECHERCHE ── -->
        <form method="GET" action="suivi.php"
              class="max-w-xl mx-auto animate-fade-up" style="animation-delay:.1s">
            <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-2 flex gap-2
                        shadow-2xl">
                <div class="flex-1 relative">
                    <!-- Icône loupe -->
                    <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-white/40"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                    </svg>
                    <input type="text"
                           name="numero"
                           id="input-numero"
                           value="<?= htmlspecialchars($numero_saisi) ?>"
                           placeholder="MSC-2025-XXXX"
                           maxlength="20"
                           autocomplete="off"
                           class="suivi-input w-full bg-white/15 border border-white/20 text-white
                                  placeholder-white/35 rounded-xl pl-11 pr-4 py-3.5 text-sm
                                  font-mono tracking-widest uppercase focus:bg-white focus:text-encre
                                  focus:placeholder-encre/30"/>
                </div>
                <button type="submit"
                        class="flex-shrink-0 bg-gradient-to-r from-or to-or-light text-white
                               font-semibold text-sm px-6 py-3.5 rounded-xl
                               hover:shadow-lg hover:shadow-or/40 transition-all hover:-translate-y-0.5
                               flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                    </svg>
                    <span class="hidden sm:inline">Rechercher</span>
                </button>
            </div>
            <p class="text-center text-white/35 text-xs mt-3 font-mono tracking-wider">
                Format : MSC-ANNÉE-XXXX &nbsp;·&nbsp; ex : MSC-2025-A3F7
            </p>
        </form>
    </div>
</div>

<!-- ══ CONTENU PRINCIPAL ═══════════════════════════════════ -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

<?php if (!empty($error_message)): ?>
<!-- ════════ ERREUR : AUCUN RÉSULTAT ════════ -->
<div class="max-w-xl mx-auto animate-pop">
    <div class="bg-white rounded-2xl shadow-lg border border-red-100 p-8 text-center">
        <div class="w-16 h-16 rounded-2xl bg-red-50 flex items-center justify-center mx-auto mb-5">
            <svg class="w-8 h-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
            </svg>
        </div>
        <h2 class="font-display text-xl text-encre mb-2">Dossier introuvable</h2>
        <div class="gold-line mx-auto mb-4"></div>
        <p class="text-encre/60 text-sm leading-relaxed mb-6">
            <?= $error_message ?>
        </p>
        <div class="bg-amber-50 border border-amber-100 rounded-xl p-4 text-left mb-6">
            <p class="text-amber-900 text-xs font-semibold mb-2 flex items-center gap-1.5">
                <?= icon_svg('info', 'w-3.5 h-3.5 flex-shrink-0') ?>
                Conseils de recherche
            </p>
            <ul class="text-amber-800 text-xs space-y-1 list-none">
                <li>• Vérifiez que le numéro est au format <code class="bg-amber-100 px-1 rounded font-mono">MSC-2025-XXXX</code></li>
                <li>• Consultez l'email/SMS de confirmation reçu à la soumission</li>
                <li>• Contactez le guichet si vous n'avez pas reçu votre numéro</li>
            </ul>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="suivi.php"
               class="flex-1 border border-marine/20 text-marine text-sm font-medium py-2.5
                      rounded-xl text-center hover:bg-marine hover:text-white transition-colors">
                Nouvelle recherche
            </a>
            <a href="demande_extrait.php"
               class="flex-1 bg-marine text-white text-sm font-semibold py-2.5 rounded-xl
                      text-center hover:bg-marine-light transition-colors">
                Faire une demande
            </a>
        </div>
    </div>
</div>

<?php elseif ($demande): ?>
<!-- ════════ RÉSULTAT TROUVÉ ════════ -->
<?php
$step      = $cfg['step'];
$is_rejected = $demande['statut'] === 'rejetee';
$is_done     = $demande['statut'] === 'approuvee' || $demande['statut'] === 'retiree';

// Calcul % progression pour la barre
$progress_pct = match($demande['statut']) {
    'en_attente'    => 25,
    'en_traitement' => 55,
    'approuvee'     => 85,
    'retiree'       => 100,
    'rejetee'       => 100,
    default         => 0,
};

// Délai écoulé depuis la soumission
$jours_depuis = floor((time() - strtotime($demande['created_at'])) / 86400);
$delai_label  = $jours_depuis === 0 ? "Aujourd'hui" : "Il y a $jours_depuis jour" . ($jours_depuis > 1 ? 's' : '');
?>

<!-- ── ALERTE STATUT ── -->
<div class="<?= $cfg['bg'] ?> border <?= $cfg['border'] ?> rounded-2xl p-5 mb-6
            flex items-start gap-4 animate-slide-right shadow-sm">
    <!-- Icône pulsante -->
    <div class="relative flex-shrink-0">
        <div class="step-icon <?= $cfg['bg'] ?> border-2 <?= $cfg['border'] ?>
                   w-12 h-12 <?= !$is_rejected && !$is_done ? 'ring-4 ' . $cfg['ring'] : '' ?>">
            <?php if ($demande['statut'] === 'en_traitement'): ?>
                <!-- Spinner animé -->
                <svg class="w-6 h-6 <?= $cfg['text'] ?> animate-spin"
                     fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
            <?php else: ?>
                <span class="<?= $cfg['text'] ?>">
                    <?= icon_svg($cfg['icon'], 'w-6 h-6') ?>
                </span>
            <?php endif; ?>
        </div>
        <?php if ($demande['statut'] === 'en_attente'): ?>
        <!-- Anneau pulsant -->
        <div class="absolute inset-0 rounded-full border-2 border-amber-400 animate-pulse-ring"></div>
        <?php endif; ?>
    </div>

    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-3 flex-wrap mb-1">
            <h2 class="font-display text-xl <?= $cfg['text'] ?>">
                <?= $cfg['label'] ?>
            </h2>
            <span class="chip border <?= $cfg['badge'] ?>">
                <?= htmlspecialchars($demande['numero_suivi']) ?>
            </span>
        </div>
        <p class="text-sm <?= $cfg['text'] ?> opacity-80 leading-relaxed">
            <?= $cfg['sublabel'] ?>
        </p>
        <?php if ($demande['statut'] === 'approuvee'): ?>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="generer_pdf.php?id=<?= $demande['id'] ?>"
               class="inline-flex items-center gap-1.5 bg-green-700 hover:bg-green-800
                      text-white text-xs font-semibold px-4 py-2 rounded-lg transition-colors">
                <?= icon_svg('pdf', 'w-3.5 h-3.5') ?>
                Télécharger l'extrait PDF
            </a>
            <a href="generer_pdf.php?id=<?= $demande['id'] ?>&preview=1"
               target="_blank"
               class="inline-flex items-center gap-1.5 border border-green-300 text-green-700
                      text-xs font-semibold px-4 py-2 rounded-lg hover:bg-green-50 transition-colors">
                <?= icon_svg('doc', 'w-3.5 h-3.5') ?>
                Aperçu dans le navigateur
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── BARRE DE PROGRESSION ── -->
<?php if (!$is_rejected): ?>
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 mb-6 animate-fade-in" style="animation-delay:.1s">
    <div class="flex items-center justify-between mb-2.5">
        <p class="text-xs font-semibold text-encre/60 uppercase tracking-wider">Avancement du dossier</p>
        <span class="text-xs font-bold <?= $cfg['text'] ?>"><?= $progress_pct ?>%</span>
    </div>
    <div class="progress-bar">
        <div class="progress-fill <?= $demande['statut'] === 'retiree' ? 'bg-gradient-to-r from-green-500 to-green-400' : '' ?>"
             style="--tw-progress-w:<?= $progress_pct ?>%; width:<?= $progress_pct ?>%">
        </div>
    </div>
    <div class="flex justify-between mt-2 text-[10px] text-encre/35 font-medium">
        <span>Soumise</span>
        <span>En traitement</span>
        <span>Approuvée</span>
        <span>Retirée</span>
    </div>
</div>
<?php endif; ?>

<!-- ── GRILLE PRINCIPALE ── -->
<div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

    <!-- COLONNE GAUCHE : Timeline + infos dossier -->
    <div class="lg:col-span-3 space-y-6">

        <!-- Timeline -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 animate-fade-up" style="animation-delay:.15s">
            <h3 class="font-display text-lg text-marine mb-1">Historique du dossier</h3>
            <div class="gold-line mb-5"></div>

            <?php
            // Définition des étapes de la timeline
            $etapes = [
                [
                    'key'   => 'soumise',
                    'titre' => 'Demande soumise',
                    'desc'  => 'Votre demande a été enregistrée dans notre système.',
                    'date'  => date('d/m/Y à H:i', strtotime($demande['created_at'])),
                    'done'  => true,
                    'icon'  => 'doc',
                ],
                [
                    'key'   => 'en_traitement',
                    'titre' => 'Prise en charge',
                    'desc'  => 'Un agent administratif a pris en charge votre dossier.',
                    'date'  => ($demande['statut'] !== 'en_attente') ? 'En cours' : 'En attente',
                    'done'  => !in_array($demande['statut'], ['en_attente']),
                    'icon'  => 'agent',
                ],
                [
                    'key'   => 'approuvee',
                    'titre' => $is_rejected ? 'Décision rendue' : 'Document prêt',
                    'desc'  => $is_rejected
                        ? 'La demande a été rejetée. Voir les observations.'
                        : 'Votre extrait a été établi et signé. Présentez-vous au guichet.',
                    'date'  => $demande['traite_le']
                        ? date('d/m/Y à H:i', strtotime($demande['traite_le']))
                        : '—',
                    'done'  => in_array($demande['statut'], ['approuvee','retiree','rejetee']),
                    'icon'  => $is_rejected ? 'x' : 'check',
                ],
                [
                    'key'   => 'retiree',
                    'titre' => 'Document retiré',
                    'desc'  => 'Le document a été remis au demandeur au guichet.',
                    'date'  => $demande['statut'] === 'retiree'
                        ? ($demande['updated_at'] ? date('d/m/Y', strtotime($demande['updated_at'])) : '—')
                        : '—',
                    'done'  => $demande['statut'] === 'retiree',
                    'icon'  => 'archive',
                ],
            ];

            // Déterminer l'étape active
            $active_key = match($demande['statut']) {
                'en_attente'    => 'soumise',
                'en_traitement' => 'en_traitement',
                'approuvee'     => 'approuvee',
                'rejetee'       => 'approuvee',
                'retiree'       => 'retiree',
                default         => 'soumise',
            };

            foreach ($etapes as $i => $etape):
                $is_active  = $etape['key'] === $active_key;
                $is_done    = $etape['done'];
                $is_skipped = $is_rejected && $etape['key'] === 'retiree';

                // Classes selon état
                if ($is_skipped) {
                    $icon_cls   = 'bg-gray-100 border-gray-200';
                    $icon_color = 'text-gray-300';
                    $title_cls  = 'text-gray-300';
                    $desc_cls   = 'text-gray-300';
                    $step_state = 'skipped';
                } elseif ($is_done && !$is_active) {
                    $icon_cls   = 'bg-green-100 border-green-200';
                    $icon_color = 'text-green-600';
                    $title_cls  = 'text-encre font-semibold';
                    $desc_cls   = 'text-encre/55';
                    $step_state = 'done';
                } elseif ($is_active) {
                    $icon_cls   = $cfg['bg'] . ' ' . 'border-' . $cfg['color'] . '-300';
                    $icon_color = $cfg['text'];
                    $title_cls  = $cfg['text'] . ' font-bold';
                    $desc_cls   = $cfg['text'] . ' opacity-70';
                    $step_state = 'active';
                } else {
                    $icon_cls   = 'bg-gray-50 border-gray-200';
                    $icon_color = 'text-gray-300';
                    $title_cls  = 'text-gray-400';
                    $desc_cls   = 'text-gray-300';
                    $step_state = 'pending';
                }
            ?>
            <div class="timeline-step <?= $step_state ?> flex gap-4 pb-6">
                <!-- Icône circulaire -->
                <div class="step-icon border-2 <?= $icon_cls ?>
                            <?= $is_active ? 'shadow-md' : '' ?>">
                    <?php if ($is_done && !$is_active && !$is_skipped): ?>
                        <!-- Coche verte -->
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    <?php elseif ($is_active && $demande['statut'] === 'en_traitement'): ?>
                        <svg class="w-5 h-5 <?= $icon_color ?> animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                    <?php else: ?>
                        <span class="<?= $icon_color ?>">
                            <?= icon_svg($etape['icon'], 'w-5 h-5') ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Contenu de l'étape -->
                <div class="flex-1 pt-1">
                    <div class="flex items-start justify-between gap-2">
                        <p class="<?= $title_cls ?> text-sm leading-tight">
                            <?= htmlspecialchars($etape['titre']) ?>
                        </p>
                        <?php if (!$is_skipped && ($is_done || $is_active) && $etape['date'] !== '—'): ?>
                        <span class="text-[10px] text-encre/35 font-mono whitespace-nowrap flex-shrink-0">
                            <?= htmlspecialchars($etape['date']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <p class="<?= $desc_cls ?> text-xs mt-0.5 leading-relaxed">
                        <?= htmlspecialchars($etape['desc']) ?>
                    </p>
                    <?php if ($is_active && $is_rejected && !empty($demande['commentaire_agent'])): ?>
                    <div class="mt-2 bg-red-50 border border-red-200 rounded-lg px-3 py-2
                                text-xs text-red-800 leading-relaxed">
                        <strong>Motif du rejet :</strong>
                        <?= htmlspecialchars($demande['commentaire_agent']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Observations de l'agent (si non rejeté mais commentaire présent) -->
        <?php if (!$is_rejected && !empty($demande['commentaire_agent'])): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-5 animate-fade-up" style="animation-delay:.2s">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
                    <?= icon_svg('info', 'w-4 h-4 text-blue-600') ?>
                </div>
                <div>
                    <p class="text-blue-900 font-semibold text-sm mb-1">Note de l'agent</p>
                    <p class="text-blue-800 text-sm leading-relaxed">
                        <?= htmlspecialchars($demande['commentaire_agent']) ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /colonne gauche -->

    <!-- COLONNE DROITE : Fiche récapitulative -->
    <div class="lg:col-span-2 space-y-4">

        <!-- Récapitulatif du dossier -->
        <div class="info-card bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden
                    animate-fade-up" style="animation-delay:.2s">
            <div class="bg-marine px-5 py-4">
                <h3 class="text-white font-semibold text-sm flex items-center gap-2">
                    <?= icon_svg('doc', 'w-4 h-4 text-or') ?>
                    Récapitulatif du dossier
                </h3>
            </div>
            <div class="p-5 space-y-3">
                <?php
                $infos_dossier = [
                    ['Numéro de suivi',   $demande['numero_suivi'],    'doc'],
                    ['Soumise le',        date('d/m/Y', strtotime($demande['created_at'])), 'cal'],
                    ['Nombre de copies',  $demande['nombre_copies'] . ' copie(s)', 'copies'],
                    ['Délai',             $delai_label, 'clock'],
                ];
                // Extraire motif propre
                $motif_raw = $demande['motif'] ?? '';
                $motif_aff = trim(explode(' — ', $motif_raw)[0]);
                if (!empty($motif_aff)) {
                    $infos_dossier[] = ['Motif', $motif_aff, 'info'];
                }
                foreach ($infos_dossier as [$lbl, $val, $ico]):
                ?>
                <div class="flex items-start gap-3">
                    <div class="w-7 h-7 rounded-lg bg-marine-50 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <?= icon_svg($ico, 'w-3.5 h-3.5 text-marine/60') ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-encre/40"><?= $lbl ?></p>
                        <p class="text-sm font-medium text-encre mt-0.5 truncate">
                            <?= htmlspecialchars($val) ?>
                        </p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Personne concernée -->
        <div class="info-card bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden
                    animate-fade-up" style="animation-delay:.28s">
            <div class="bg-or/10 border-b border-or/20 px-5 py-3.5">
                <h3 class="text-marine font-semibold text-sm flex items-center gap-2">
                    <?= icon_svg('user', 'w-4 h-4 text-or') ?>
                    Personne concernée
                </h3>
            </div>
            <div class="p-5 space-y-3">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-encre/40">Nom complet</p>
                    <p class="text-base font-bold text-marine mt-0.5">
                        <?= htmlspecialchars(strtoupper($demande['concerne_nom'])) ?>
                        <?= htmlspecialchars($demande['concerne_prenom']) ?>
                    </p>
                </div>
                <div class="flex gap-4">
                    <div class="flex-1">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-encre/40">Date de naissance</p>
                        <p class="text-sm font-medium text-encre mt-0.5 font-mono">
                            <?= $demande['concerne_date_naissance']
                                ? date('d/m/Y', strtotime($demande['concerne_date_naissance']))
                                : '—' ?>
                        </p>
                    </div>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-encre/40">Lieu de naissance</p>
                    <p class="text-sm font-medium text-encre mt-0.5">
                        <?= htmlspecialchars($demande['concerne_lieu_naissance']) ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Contact & demandeur (masqué partiellement) -->
        <div class="info-card bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden
                    animate-fade-up" style="animation-delay:.35s">
            <div class="bg-gray-50 border-b border-gray-100 px-5 py-3.5">
                <h3 class="text-marine font-semibold text-sm flex items-center gap-2">
                    <?= icon_svg('phone', 'w-4 h-4 text-marine/50') ?>
                    Vos coordonnées
                </h3>
            </div>
            <div class="p-5 space-y-3">
                <?php
                // Masquer partiellement les données sensibles
                $tel_masque = preg_replace('/(\d{3})(\d{3,})(\d{2})$/', '$1 *** $3',
                    preg_replace('/\D/', '', $demande['demandeur_telephone']));
                $tel_affich = substr($demande['demandeur_telephone'], 0, 8) . '***';

                $email_aff = '';
                if (!empty($demande['demandeur_email'])) {
                    $parts     = explode('@', $demande['demandeur_email']);
                    $email_aff = substr($parts[0], 0, 3) . '***@' . ($parts[1] ?? '***');
                }
                ?>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-marine-50 flex items-center justify-center">
                        <?= icon_svg('user', 'w-4 h-4 text-marine/50') ?>
                    </div>
                    <div>
                        <p class="text-[10px] text-encre/40 font-semibold uppercase tracking-wider">Demandeur</p>
                        <p class="text-sm font-medium text-encre">
                            <?= htmlspecialchars(strtoupper($demande['demandeur_nom'])) ?>
                            <?= htmlspecialchars($demande['demandeur_prenom']) ?>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-marine-50 flex items-center justify-center">
                        <?= icon_svg('phone', 'w-4 h-4 text-marine/50') ?>
                    </div>
                    <div>
                        <p class="text-[10px] text-encre/40 font-semibold uppercase tracking-wider">Téléphone</p>
                        <p class="text-sm font-mono text-encre"><?= htmlspecialchars($tel_affich) ?></p>
                    </div>
                </div>
                <?php if (!empty($email_aff)): ?>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-marine-50 flex items-center justify-center">
                        <svg class="w-4 h-4 text-marine/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[10px] text-encre/40 font-semibold uppercase tracking-wider">Email</p>
                        <p class="text-sm font-mono text-encre"><?= htmlspecialchars($email_aff) ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="animate-fade-up space-y-2" style="animation-delay:.42s">
            <?php if ($demande['statut'] === 'approuvee'): ?>
            <a href="generer_pdf.php?id=<?= $demande['id'] ?>"
               class="flex items-center justify-center gap-2 w-full bg-gradient-to-r
                      from-or to-or-light text-white font-semibold text-sm py-3.5 rounded-xl
                      hover:shadow-lg hover:shadow-or/30 transition-all hover:-translate-y-0.5">
                <?= icon_svg('pdf', 'w-4 h-4') ?>
                Télécharger l'extrait PDF
            </a>
            <?php endif; ?>
            <a href="suivi.php"
               class="flex items-center justify-center gap-2 w-full border border-marine/20
                      text-marine font-medium text-sm py-3 rounded-xl
                      hover:bg-marine hover:text-white transition-colors">
                <?= icon_svg('refresh', 'w-4 h-4') ?>
                Nouvelle recherche
            </a>
            <a href="index.php"
               class="flex items-center justify-center gap-2 w-full text-encre/50
                      text-sm py-2.5 rounded-xl hover:text-marine transition-colors">
                ← Retour à l'accueil
            </a>
        </div>

    </div><!-- /colonne droite -->
</div>

<?php else: ?>
<!-- ════════ ÉTAT INITIAL (aucune recherche) ════════ -->
<div class="max-w-2xl mx-auto">

    <!-- Carte info -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8 mb-6 text-center animate-pop">
        <div class="w-16 h-16 bg-marine-50 rounded-2xl flex items-center justify-center mx-auto mb-5">
            <?= icon_svg('doc', 'w-8 h-8 text-marine/60') ?>
        </div>
        <h2 class="font-display text-xl text-marine mb-2">Comment suivre votre dossier ?</h2>
        <div class="gold-line mx-auto mb-4"></div>
        <p class="text-encre/60 text-sm leading-relaxed mb-6 max-w-md mx-auto">
            À la soumission de votre demande, un numéro de suivi unique au format
            <code class="bg-marine-50 text-marine px-2 py-0.5 rounded font-mono text-xs">MSC-XXXX-XXXX</code>
            vous a été attribué. Saisissez-le dans le champ ci-dessus.
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-left">
            <?php
            $tips = [
                ['📧', 'Par email',       'Retrouvez le numéro dans l\'email de confirmation.'],
                ['💬', 'Par WhatsApp',    'Le numéro figure dans le message reçu sur votre téléphone.'],
                ['🏢', 'Au guichet',      'Présentez-vous à la mairie avec votre pièce d\'identité.'],
            ];
            foreach ($tips as [$ico, $titre, $desc]):
            ?>
            <div class="bg-sable rounded-xl p-4">
                <span class="text-2xl mb-2 block"><?= $ico ?></span>
                <p class="font-semibold text-marine text-xs mb-1"><?= $titre ?></p>
                <p class="text-encre/50 text-xs leading-relaxed"><?= $desc ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Liens rapides -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 animate-fade-up" style="animation-delay:.15s">
        <a href="demande_extrait.php"
           class="bg-marine hover:bg-marine-light text-white rounded-2xl p-5 flex items-center
                  gap-4 transition-colors group">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center flex-shrink-0">
                <?= icon_svg('doc', 'w-5 h-5 text-or') ?>
            </div>
            <div>
                <p class="font-semibold text-sm">Demander un extrait</p>
                <p class="text-white/50 text-xs mt-0.5">Nouvelle demande d'extrait de naissance</p>
            </div>
        </a>
        <a href="declaration_naissance.php"
           class="bg-white hover:bg-sable border border-gray-100 rounded-2xl p-5 flex items-center
                  gap-4 transition-colors group shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-marine-50 flex items-center justify-center flex-shrink-0">
                <?= icon_svg('user', 'w-5 h-5 text-marine/60') ?>
            </div>
            <div>
                <p class="font-semibold text-marine text-sm">Déclarer une naissance</p>
                <p class="text-encre/50 text-xs mt-0.5">Enregistrer un nouveau-né</p>
            </div>
        </a>
    </div>

</div>
<?php endif; ?>

</div><!-- /container -->

<!-- ══ FOOTER ══════════════════════════════════════════════ -->
<footer class="mt-16 bg-marine text-white/40 text-xs">
    <div class="max-w-5xl mx-auto px-4 py-8 flex flex-col sm:flex-row justify-between
                items-center gap-3">
        <p>© <?= date('Y') ?> Mairie de Sacré-Cœur — Dakar, Sénégal</p>
        <div class="flex items-center gap-4">
            <a href="index.php"                class="hover:text-or transition-colors">Accueil</a>
            <a href="demande_extrait.php"       class="hover:text-or transition-colors">Extraits</a>
            <a href="declaration_naissance.php" class="hover:text-or transition-colors">Naissances</a>
        </div>
    </div>
</footer>

<script>
    // Auto-focus sur le champ si la page est chargée sans numéro
    <?php if (empty($numero_saisi) && !$demande): ?>
    document.getElementById('input-numero').focus();
    <?php endif; ?>

    // Formater l'input en majuscules avec tirets automatiques
    const inp = document.getElementById('input-numero');
    if (inp) {
        inp.addEventListener('input', function() {
            let val = this.value.toUpperCase().replace(/[^A-Z0-9-]/g, '');
            this.value = val;
        });

        // Soumettre avec Entrée (déjà natif sur <form> mais on ajoute un feedback)
        inp.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                this.closest('form').submit();
            }
        });
    }
</script>

</body>
</html>
