<?php
// ============================================================
//  index.php — Page d'accueil
//  Mairie de Sacré-Cœur, Dakar
// ============================================================
require_once 'config.php';

// Tester la connexion à la base de données
$conn = get_db_connection();

// Récupérer quelques statistiques basiques pour l'affichage
$total_demandes  = 0;
$total_naissances = 0;

$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM demandes WHERE statut = 'approuvee'");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $total_demandes = (int)$row['total'];
}

$res2 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM naissances WHERE statut = 'validee'");
if ($res2) {
    $row2 = mysqli_fetch_assoc($res2);
    $total_naissances = (int)$row2['total'];
}

mysqli_close($conn);

// Flash message éventuel
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mairie de Sacré-Cœur — Services en ligne</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts : Playfair Display + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />

    <!-- Configuration Tailwind personnalisée -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['"Playfair Display"', 'serif'],
                        body:    ['"DM Sans"', 'sans-serif'],
                    },
                    colors: {
                        marine:  { DEFAULT: '#0D2B55', light: '#1A3F7A', dark: '#091D3A' },
                        or:      { DEFAULT: '#C9941A', light: '#E8B84B', pale: '#FDF4E3' },
                        sable:   '#F5F0E8',
                        encre:   '#1C1C2E',
                    },
                    backgroundImage: {
                        'hero-pattern': "url(\"data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E\")",
                    },
                    animation: {
                        'fade-up':   'fadeUp 0.7s ease forwards',
                        'fade-in':   'fadeIn 0.5s ease forwards',
                        'shimmer':   'shimmer 2.5s infinite',
                        'float':     'float 4s ease-in-out infinite',
                    },
                    keyframes: {
                        fadeUp:  { from: { opacity: 0, transform: 'translateY(28px)' }, to: { opacity: 1, transform: 'translateY(0)' } },
                        fadeIn:  { from: { opacity: 0 }, to: { opacity: 1 } },
                        shimmer: { '0%,100%': { opacity: 1 }, '50%': { opacity: 0.6 } },
                        float:   { '0%,100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-10px)' } },
                    },
                    boxShadow: {
                        card:  '0 8px 40px -8px rgba(13,43,85,0.18)',
                        gold:  '0 4px 24px -4px rgba(201,148,26,0.40)',
                        glow:  '0 0 40px rgba(201,148,26,0.15)',
                    },
                }
            }
        };
    </script>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2, h3 { font-family: 'Playfair Display', serif; }

        /* Cercle décoratif animé en arrière-plan */
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.12;
            animation: float 6s ease-in-out infinite;
        }

        /* Ligne de séparation dorée */
        .gold-line {
            width: 64px; height: 3px;
            background: linear-gradient(90deg, #C9941A, #E8B84B);
            border-radius: 2px;
        }

        /* Hover lift effect */
        .service-card {
            transition: transform 0.3s cubic-bezier(.34,1.56,.64,1),
                        box-shadow 0.3s ease;
        }
        .service-card:hover {
            transform: translateY(-6px) scale(1.01);
        }

        /* Bouton principal */
        .btn-primary {
            background: linear-gradient(135deg, #C9941A 0%, #E8B84B 100%);
            transition: all 0.25s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #b8840f 0%, #d4a33e 100%);
            box-shadow: 0 8px 30px rgba(201,148,26,0.5);
            transform: translateY(-2px);
        }

        /* Scroll reveal via Intersection Observer */
        .reveal { opacity: 0; transform: translateY(24px); transition: opacity 0.6s ease, transform 0.6s ease; }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* Badge statut */
        .badge-open { background: #dcfce7; color: #15803d; }
    </style>
</head>

<body class="bg-sable text-encre antialiased">

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                      HEADER / NAV                   ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<header class="bg-marine shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 md:h-20">

            <!-- Logo + Titre -->
            <div class="flex items-center gap-4">
                <!-- Emblème SVG simplifié -->
                <div class="w-10 h-10 md:w-12 md:h-12 flex-shrink-0">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="24" cy="24" r="22" stroke="#C9941A" stroke-width="2"/>
                        <path d="M24 8L28 18H38L30 24L33 34L24 28L15 34L18 24L10 18H20L24 8Z"
                              fill="#C9941A" opacity="0.85"/>
                        <circle cx="24" cy="24" r="4" fill="#E8B84B"/>
                    </svg>
                </div>
                <div>
                    <p class="text-or text-xs font-semibold tracking-widest uppercase hidden sm:block">
                        République du Sénégal
                    </p>
                    <h1 class="text-white font-display text-lg md:text-xl leading-tight">
                        Mairie de Sacré-Cœur
                    </h1>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
                <a href="index.php"
                   class="text-or border-b-2 border-or pb-0.5 transition-colors">Accueil</a>
                <a href="demande_extrait.php"
                   class="text-white/70 hover:text-white transition-colors">Extraits</a>
                <a href="declaration_naissance.php"
                   class="text-white/70 hover:text-white transition-colors">Naissances</a>
                <a href="suivi.php"
                   class="text-white/70 hover:text-white transition-colors">Suivi</a>
            </nav>

            <!-- CTA connexion -->
            <div class="flex items-center gap-3">
                <a href="admin_dashboard.php"
                   class="hidden sm:inline-flex items-center gap-2 text-sm font-medium text-white/80
                          hover:text-white border border-white/20 rounded-lg px-4 py-2
                          hover:border-or/60 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0
                                 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    Se Connecter
                </a>
                <!-- Burger mobile -->
                <button id="menu-btn" class="md:hidden p-2 text-white/70 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>

        </div>
    </div>

    <!-- Menu mobile -->
    <div id="mobile-menu" class="hidden md:hidden bg-marine-dark border-t border-white/10">
        <div class="px-4 py-4 space-y-2">
            <a href="index.php"       class="block py-2 text-or font-medium text-sm">Accueil</a>
            <a href="demande_extrait.php"      class="block py-2 text-white/70 hover:text-white text-sm">Extraits de naissance</a>
            <a href="declaration_naissance.php" class="block py-2 text-white/70 hover:text-white text-sm">Déclarer une naissance</a>
            <a href="suivi.php"       class="block py-2 text-white/70 hover:text-white text-sm">Suivi de dossier</a>
            <a href="login.php"       class="block py-2 text-white/70 hover:text-white text-sm">Connexion</a>
        </div>
    </div>
</header>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                     FLASH MESSAGE                   ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<?php if ($flash): ?>
<div class="max-w-4xl mx-auto px-4 pt-4">
    <div class="flex items-center gap-3 px-5 py-3 rounded-xl text-sm font-medium
        <?= $flash['type'] === 'success'
            ? 'bg-green-50 text-green-800 border border-green-200'
            : 'bg-red-50 text-red-800 border border-red-200' ?>">
        <span class="text-lg"><?= $flash['type'] === 'success' ? '✅' : '⚠️' ?></span>
        <?= htmlspecialchars($flash['message']) ?>
    </div>
</div>
<?php endif; ?>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                     HERO SECTION                    ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<section class="relative overflow-hidden bg-marine hero-pattern min-h-[520px] flex items-center">

    <!-- Blobs décoratifs -->
    <div class="blob w-96 h-96 bg-or top-[-80px] left-[-100px]"></div>
    <div class="blob w-80 h-80 bg-blue-400 bottom-[-60px] right-[-80px]" style="animation-delay:2s"></div>

    <!-- Contenu centré -->
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center">

        <!-- Badge "service en ligne" -->
        <span class="inline-flex items-center gap-2 bg-or/15 border border-or/30 text-or
                     text-xs font-semibold tracking-wider uppercase rounded-full px-4 py-1.5 mb-8
                     animate-fade-in">
            <span class="w-2 h-2 rounded-full bg-or animate-shimmer inline-block"></span>
            Service disponible en ligne
        </span>

        <h1 class="font-display text-4xl sm:text-5xl md:text-6xl text-white leading-tight mb-6
                   animate-fade-up" style="animation-delay:.1s">
            Vos démarches<br/>
            <span class="text-or">d'état civil</span> simplifiées
        </h1>

        <p class="text-white/65 text-lg md:text-xl max-w-2xl mx-auto mb-10
                  animate-fade-up" style="animation-delay:.25s">
            La Mairie de Sacré-Cœur vous offre un accès rapide et sécurisé
            à vos documents administratifs, sans file d'attente.
        </p>

        <!-- Statistiques rapides -->
        <div class="flex flex-wrap justify-center gap-8 text-white/50 text-sm
                    animate-fade-up" style="animation-delay:.4s">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-or" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0
                          01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                          clip-rule="evenodd"/>
                </svg>
                <span><strong class="text-white"><?= number_format($total_demandes) ?></strong> extraits délivrés</span>
            </div>
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-or" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0
                          01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                          clip-rule="evenodd"/>
                </svg>
                <span><strong class="text-white"><?= number_format($total_naissances) ?></strong> naissances enregistrées</span>
            </div>
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-or" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0
                          01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                          clip-rule="evenodd"/>
                </svg>
                <span><strong class="text-white">100 %</strong> service gratuit</span>
            </div>
        </div>

    </div>
</section>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                  DEUX BOUTONS PRINCIPAUX            ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 relative z-20 pb-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Carte 1 : Demander un extrait -->
        <a href="demande_extrait.php"
           class="service-card group block bg-white rounded-2xl shadow-card overflow-hidden
                  border border-or/20 hover:border-or/50 hover:shadow-gold">
            <div class="p-8">
                <!-- Icône -->
                <div class="w-16 h-16 rounded-2xl bg-or/10 flex items-center justify-center mb-6
                            group-hover:bg-or/20 transition-colors">
                    <svg class="w-8 h-8 text-or" fill="none" stroke="currentColor"
                         stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0
                                 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>

                <h2 class="font-display text-2xl text-marine mb-3">
                    Demander un extrait
                </h2>
                <div class="gold-line mb-4"></div>
                <p class="text-encre/60 text-sm leading-relaxed mb-6">
                    Obtenez un extrait d'acte de naissance pour toute démarche
                    administrative : inscription scolaire, passeport, carte nationale d'identité,
                    CEDEAO…
                </p>

                <!-- Liste des avantages -->
                <ul class="space-y-2 mb-8">
                    <?php
                    $avantages = [
                        'Traitement sous 48 h ouvrées',
                        'Suivi en temps réel par SMS/email',
                        'Retrait au guichet ou par courrier',
                    ];
                    foreach ($avantages as $a): ?>
                    <li class="flex items-center gap-2.5 text-sm text-encre/70">
                        <span class="w-5 h-5 rounded-full bg-or/15 flex items-center justify-center flex-shrink-0">
                            <svg class="w-3 h-3 text-or" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                      d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414
                                         0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0
                                         011.414 0z" clip-rule="evenodd"/>
                            </svg>
                        </span>
                        <?= htmlspecialchars($a) ?>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <!-- CTA -->
                <span class="btn-primary inline-flex items-center gap-2 w-full justify-center
                             text-white font-semibold text-sm px-6 py-3.5 rounded-xl">
                    Faire une demande
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                    </svg>
                </span>
            </div>
        </a>

        <!-- Carte 2 : Déclarer une naissance -->
        <a href="declaration_naissance.php"
           class="service-card group block bg-marine rounded-2xl shadow-card overflow-hidden
                  border border-marine-light/30 hover:border-or/30 hover:shadow-glow">
            <div class="p-8">
                <!-- Icône -->
                <div class="w-16 h-16 rounded-2xl bg-white/10 flex items-center justify-center mb-6
                            group-hover:bg-white/15 transition-colors">
                    <svg class="w-8 h-8 text-or" fill="none" stroke="currentColor"
                         stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0
                                 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </div>

                <h2 class="font-display text-2xl text-white mb-3">
                    Déclarer une naissance
                </h2>
                <div class="gold-line mb-4"></div>
                <p class="text-white/55 text-sm leading-relaxed mb-6">
                    Enregistrez l'arrivée de votre nouveau-né auprès de l'état civil.
                    La déclaration doit être effectuée dans les 30 jours suivant la naissance.
                </p>

                <!-- Liste des avantages -->
                <ul class="space-y-2 mb-8">
                    <?php
                    $avantages2 = [
                        'Formulaire guidé étape par étape',
                        'Délai légal : 30 jours après la naissance',
                        'Acte de naissance délivré gratuitement',
                    ];
                    foreach ($avantages2 as $a): ?>
                    <li class="flex items-center gap-2.5 text-sm text-white/65">
                        <span class="w-5 h-5 rounded-full bg-or/20 flex items-center justify-center flex-shrink-0">
                            <svg class="w-3 h-3 text-or" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                      d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414
                                         0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0
                                         011.414 0z" clip-rule="evenodd"/>
                            </svg>
                        </span>
                        <?= htmlspecialchars($a) ?>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <!-- CTA -->
                <span class="inline-flex items-center gap-2 w-full justify-center
                             bg-white text-marine font-semibold text-sm px-6 py-3.5 rounded-xl
                             group-hover:bg-or group-hover:text-white transition-all duration-200">
                    Déclarer maintenant
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                    </svg>
                </span>
            </div>
        </a>

    </div>
</section>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                    SECTION : ÉTAPES                 ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
    <div class="text-center mb-14 reveal">
        <p class="text-or font-semibold text-sm tracking-widest uppercase mb-3">
            Comment ça marche ?
        </p>
        <h2 class="font-display text-3xl md:text-4xl text-marine">
            3 étapes simples
        </h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <?php
        $etapes = [
            [
                'num'   => '01',
                'titre' => 'Remplissez le formulaire',
                'texte' => 'Saisissez vos informations en ligne depuis n\'importe quel appareil, à toute heure.',
                'icon'  => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
            ],
            [
                'num'   => '02',
                'titre' => 'Traitement par nos agents',
                'texte' => 'Notre équipe vérifie et traite votre dossier sous 48 heures ouvrées.',
                'icon'  => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            ],
            [
                'num'   => '03',
                'titre' => 'Retirez votre document',
                'texte' => 'Vous recevez une notification et récupérez votre document au guichet.',
                'icon'  => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
            ],
        ];
        foreach ($etapes as $i => $e):
        ?>
        <div class="reveal text-center" style="transition-delay: <?= $i * 0.15 ?>s">
            <div class="relative inline-flex items-center justify-center w-20 h-20
                        rounded-2xl bg-marine mb-6 mx-auto">
                <svg class="w-9 h-9 text-or" fill="none" stroke="currentColor"
                     stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="<?= $e['icon'] ?>"/>
                </svg>
                <span class="absolute -top-2 -right-2 w-7 h-7 rounded-full bg-or
                             text-white text-xs font-bold flex items-center justify-center
                             shadow-gold">
                    <?= $e['num'] ?>
                </span>
            </div>
            <h3 class="font-display text-xl text-marine mb-2"><?= htmlspecialchars($e['titre']) ?></h3>
            <p class="text-encre/55 text-sm leading-relaxed"><?= htmlspecialchars($e['texte']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║               SECTION : SUIVI DE DOSSIER            ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<section class="bg-or/5 border-y border-or/15 py-16">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center reveal">
        <p class="text-or font-semibold text-sm tracking-widest uppercase mb-3">Déjà soumis ?</p>
        <h2 class="font-display text-3xl text-marine mb-4">Suivez votre dossier</h2>
        <p class="text-encre/60 mb-8">
            Entrez votre numéro de suivi (ex: <code class="bg-or/10 px-2 py-0.5 rounded text-marine font-mono text-sm">MSC-2025-A3F7</code>)
            pour connaître l'état d'avancement de votre demande.
        </p>

        <form action="suivi.php" method="GET"
              class="flex flex-col sm:flex-row gap-3 max-w-xl mx-auto">
            <input type="text"
                   name="numero"
                   placeholder="MSC-XXXX-XXXX"
                   maxlength="16"
                   class="flex-1 border border-marine/20 rounded-xl px-4 py-3 text-sm
                          focus:outline-none focus:ring-2 focus:ring-or/50 focus:border-or
                          bg-white placeholder-encre/30 font-mono tracking-wider uppercase"
                   required />
            <button type="submit"
                    class="btn-primary text-white font-semibold text-sm px-8 py-3 rounded-xl
                           whitespace-nowrap">
                Rechercher →
            </button>
        </form>
    </div>
</section>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                      FOOTER                         ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<footer class="bg-marine text-white/60 text-sm mt-0">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 mb-10">

            <!-- Colonne 1 : Identité -->
            <div class="col-span-1 sm:col-span-2 lg:col-span-1">
                <h3 class="font-display text-white text-lg mb-3">Mairie de Sacré-Cœur</h3>
                <div class="gold-line mb-4"></div>
                <p class="leading-relaxed mb-4">
                    Service d'état civil de la commune de Sacré-Cœur, Dakar, Sénégal.
                </p>
                <span class="badge-open inline-flex items-center gap-1.5 text-xs font-semibold
                             px-3 py-1 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                    Service en ligne 24h/24
                </span>
            </div>

            <!-- Colonne 2 : Services -->
            <div>
                <h4 class="text-white font-semibold mb-4">Services</h4>
                <ul class="space-y-2">
                    <li><a href="demande_extrait.php" class="hover:text-or transition-colors">Extrait de naissance</a></li>
                    <li><a href="declaration_naissance.php" class="hover:text-or transition-colors">Déclaration de naissance</a></li>
                    <li><a href="suivi.php" class="hover:text-or transition-colors">Suivi de dossier</a></li>
                </ul>
            </div>

            <!-- Colonne 3 : Liens utiles -->
            <div>
                <h4 class="text-white font-semibold mb-4">Liens utiles</h4>
                <ul class="space-y-2">
                    <li><a href="#" class="hover:text-or transition-colors">Ville de Dakar</a></li>
                    <li><a href="#" class="hover:text-or transition-colors">Ministère de l'Intérieur</a></li>
                    <li><a href="#" class="hover:text-or transition-colors">e-Sénégal</a></li>
                </ul>
            </div>

            <!-- Colonne 4 : Contact -->
            <div>
                <h4 class="text-white font-semibold mb-4">Contact</h4>
                <ul class="space-y-2">
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        Sacré-Cœur, Dakar
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0
                                     01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1
                                     1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716
                                     21 3 14.284 3 6V5z"/>
                        </svg>
                        +221 33 XXX XX XX
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0
                                     00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        contact@mairie-sc.sn
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Lun–Ven : 08h–17h
                    </li>
                </ul>
            </div>

        </div>

        <div class="border-t border-white/10 pt-6 flex flex-col sm:flex-row
                    justify-between items-center gap-3 text-xs text-white/35">
            <p>© <?= date('Y') ?> Mairie de Sacré-Cœur — Tous droits réservés</p>
            <p>Développé avec ❤️ pour les citoyens de Dakar</p>
        </div>
    </div>
</footer>

<!-- ╔══════════════════════════════════════════════════════╗ -->
<!-- ║                    SCRIPTS JS                       ║ -->
<!-- ╚══════════════════════════════════════════════════════╝ -->
<script>
    // ── Menu burger mobile
    const menuBtn  = document.getElementById('menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // ── Scroll reveal
    const reveals = document.querySelectorAll('.reveal');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, { threshold: 0.15 });
    reveals.forEach(el => observer.observe(el));
</script>

</body>
</html>
