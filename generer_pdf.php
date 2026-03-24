<?php
// ============================================================
//  generer_pdf.php — Extrait de naissance officiel en PDF
//  Mairie de Sacré-Cœur, Dakar
// ============================================================

// ── Tampon de sortie : empêche tout output parasite avant FPDF
ob_start();

// ── Compatibilité PHP 8.2+ : u8d() est dépréciée
//    u8d() = remplacement moderne via mb_convert_encoding
if (!function_exists('u8d')) {
    function u8d(string $str): string {
        return mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8');
    }
}

//
//  ┌──────────────────────────────────────────────────────┐
//  │  INSTALLATION FPDF (à faire UNE seule fois)          │
//  │                                                      │
//  │  Option A — Téléchargement manuel (recommandé) :     │
//  │  1. Allez sur : http://www.fpdf.org/                 │
//  │  2. Cliquez "Download" → fpdf186.zip                 │
//  │  3. Décompressez dans votre projet :                 │
//  │                                                      │
//  │     votre_projet/                                    │
//  │     ├── fpdf/                                        │
//  │     │   ├── fpdf.php      ← fichier principal        │
//  │     │   └── font/         ← polices incluses         │
//  │     ├── config.php                                   │
//  │     └── generer_pdf.php   ← ce fichier               │
//  │                                                      │
//  │  Option B — Composer :                               │
//  │    composer require setasign/fpdf                    │
//  │    require_once 'vendor/autoload.php';               │
//  └──────────────────────────────────────────────────────┘
//
// ============================================================

require_once 'config.php';
require_once 'fpdf/fpdf.php';   // ← Adapter le chemin si besoin

// ── Paramètres
$id      = (int)($_GET['id']      ?? 0);
$preview = isset($_GET['preview']); // ?preview → affiche "BROUILLON"

if ($id <= 0) {
    http_response_code(400);
    die('Identifiant de demande manquant.');
}

// ── Requête base de données
$conn = get_db_connection();
$sql  = "SELECT d.*, CONCAT(u.prenom, ' ', u.nom) AS agent_nom
         FROM demandes d
         LEFT JOIN utilisateurs u ON u.id = d.traite_par
         WHERE d.id = $id LIMIT 1";
$res  = mysqli_query($conn, $sql);

if (!$res || mysqli_num_rows($res) === 0) {
    http_response_code(404);
    die('Demande introuvable (ID : ' . $id . ').');
}

$d = mysqli_fetch_assoc($res);
mysqli_close($conn);


// ============================================================
//  CLASSE PDF PERSONNALISÉE
// ============================================================
class ExtractPDF extends FPDF
{
    // Couleurs (R, G, B)
    private $MARINE     = [13,  43,  85];
    private $OR         = [201,148, 26];
    private $OR_CLAIR   = [232,184, 75];
    private $SABLE      = [245,240,232];
    private $GRIS_FOND  = [248,249,252];
    private $GRIS_BORD  = [218,222,232];
    private $TEXTE      = [ 28, 28, 46];
    private $TEXTE_SOFT = [100,112,132];

    public $meta      = [];
    public $brouillon = false;

    // ══════════════════════════════════════════════════
    //  HEADER
    // ══════════════════════════════════════════════════
    public function Header()
    {
        // Bandeau marine
        $this->SetFillColor(...$this->MARINE);
        $this->Rect(0, 0, 210, 40, 'F');

        // Liseré doré
        $this->SetFillColor(...$this->OR);
        $this->Rect(0, 40, 210, 2.5, 'F');

        // Emblème gauche
        $this->drawEmblem(18, 20, 13);

        // République
        $this->SetFont('Helvetica', 'B', 7);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(34, 10);
        $this->Cell(0, 4, 'REPUBLIQUE DU SENEGAL', 0, 1, 'L');

        $this->SetFont('Helvetica', '', 6.5);
        $this->SetTextColor(200, 200, 200);
        $this->SetXY(34, 15);
        $this->Cell(0, 4, 'Un Peuple  -  Un But  -  Une Foi', 0, 1, 'L');

        // Titre centré
        $this->SetFont('Helvetica', 'B', 15);
        $this->SetTextColor(...$this->OR_CLAIR);
        $this->SetXY(0, 8);
        $this->Cell(210, 9, "EXTRAIT D'ACTE DE NAISSANCE", 0, 1, 'C');

        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(220, 220, 220);
        $this->SetXY(0, 18);
        $this->Cell(210, 5,
            u8d('Mairie de Sacré-Cœur — Arrondissement de Mermoz/Sacré-Cœur — Dakar'),
            0, 1, 'C');

        // Numéro de suivi
        $this->SetFont('Courier', 'B', 8);
        $this->SetTextColor(...$this->OR);
        $this->SetXY(115, 27);
        $this->Cell(87, 5, 'N° SUIVI : ' . ($this->meta['numero_suivi'] ?? ''), 0, 0, 'R');

        $this->SetFont('Helvetica', '', 6.5);
        $this->SetTextColor(180, 185, 200);
        $this->SetXY(115, 33);
        $this->Cell(87, 4, u8d('Émis le : ' . date('d/m/Y à H:i')), 0, 0, 'R');

        $this->SetY(48);
    }

    // ══════════════════════════════════════════════════
    //  FOOTER
    // ══════════════════════════════════════════════════
    public function Footer()
    {
        $this->SetFillColor(...$this->OR);
        $this->Rect(0, 278, 210, 1.5, 'F');

        $this->SetFillColor(...$this->MARINE);
        $this->Rect(0, 279.5, 210, 18, 'F');

        $this->SetFont('Helvetica', '', 6.5);
        $this->SetTextColor(200, 205, 220);
        $this->SetXY(10, 281);
        $this->Cell(0, 4,
            'Mairie de Sacre-Coeur  |  Dakar, Senegal  |  contact@mairie-sc.sn  |  +221 33 XXX XX XX',
            0, 1, 'C');

        $this->SetFont('Helvetica', 'I', 5.5);
        $this->SetTextColor(140, 148, 168);
        $this->SetXY(10, 286);
        $this->Cell(0, 4,
            u8d('Ce document est authentique. Toute falsification est un délit puni par la loi sénégalaise.'),
            0, 1, 'C');

        $this->SetFont('Helvetica', '', 6);
        $this->SetTextColor(120, 130, 150);
        $this->SetXY(0, 291);
        $this->Cell(210, 4, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    // ══════════════════════════════════════════════════
    //  COMPOSANTS GRAPHIQUES
    // ══════════════════════════════════════════════════

    // Titre de section avec accent or
    public function sectionTitle($label)
    {
        $y = $this->GetY();

        $this->SetFillColor(...$this->SABLE);
        $this->SetDrawColor(...$this->OR);
        $this->SetLineWidth(0.3);
        $this->Rect(10, $y, 190, 8, 'FD');

        $this->SetFillColor(...$this->OR);
        $this->Rect(10, $y, 4, 8, 'F');

        $this->SetFont('Helvetica', 'B', 9);
        $this->SetTextColor(...$this->MARINE);
        $this->SetXY(17, $y + 1.5);
        $this->Cell(0, 5, u8d(strtoupper($label)), 0, 1, 'L');
        $this->Ln(2);
    }

    // Ligne label | valeur (pleine largeur)
    public function fieldRow($label, $value)
    {
        $y  = $this->GetY();
        $wl = 58; $wv = 132; $h = 8;

        $this->SetFillColor(...$this->GRIS_FOND);
        $this->SetDrawColor(...$this->GRIS_BORD);
        $this->SetLineWidth(0.2);
        $this->Rect(10, $y, $wl, $h, 'FD');

        $this->SetFillColor(255, 255, 255);
        $this->Rect(10 + $wl, $y, $wv, $h, 'FD');

        $this->SetFont('Helvetica', 'B', 7.5);
        $this->SetTextColor(...$this->TEXTE_SOFT);
        $this->SetXY(13, $y + 1.5);
        $this->Cell($wl - 3, 5, u8d($label), 0, 0, 'L');

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(...$this->TEXTE);
        $this->SetXY(12 + $wl, $y + 1.5);
        $this->Cell($wv - 4, 5, u8d($value ?: '—'), 0, 1, 'L');

        $this->Ln(0.5);
    }

    // Deux champs côte à côte
    public function fieldRowDual($l1, $v1, $l2, $v2)
    {
        $y = $this->GetY();
        $wl = 38; $wv = 53; $gap = 5; $h = 8;

        // Gauche
        $this->SetFillColor(...$this->GRIS_FOND);
        $this->SetDrawColor(...$this->GRIS_BORD);
        $this->SetLineWidth(0.2);
        $this->Rect(10, $y, $wl, $h, 'FD');
        $this->SetFillColor(255, 255, 255);
        $this->Rect(10 + $wl, $y, $wv, $h, 'FD');
        $this->SetFont('Helvetica', 'B', 7.5);
        $this->SetTextColor(...$this->TEXTE_SOFT);
        $this->SetXY(12, $y + 1.5);
        $this->Cell($wl - 2, 5, u8d($l1), 0, 0);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(...$this->TEXTE);
        $this->SetXY(12 + $wl, $y + 1.5);
        $this->Cell($wv - 3, 5, u8d($v1 ?: '—'), 0, 0);

        // Droite
        $ox = 10 + $wl + $wv + $gap;
        $this->SetFillColor(...$this->GRIS_FOND);
        $this->Rect($ox, $y, $wl, $h, 'FD');
        $this->SetFillColor(255, 255, 255);
        $this->Rect($ox + $wl, $y, $wv, $h, 'FD');
        $this->SetFont('Helvetica', 'B', 7.5);
        $this->SetTextColor(...$this->TEXTE_SOFT);
        $this->SetXY($ox + 2, $y + 1.5);
        $this->Cell($wl - 2, 5, u8d($l2), 0, 0);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(...$this->TEXTE);
        $this->SetXY($ox + $wl + 2, $y + 1.5);
        $this->Cell($wv - 3, 5, u8d($v2 ?: '—'), 0, 1);

        $this->Ln(0.5);
    }

    // Rectangle à coins arrondis
    public function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        if ($style === 'F')                     $op = 'f';
        elseif ($style === 'FD' || $style === 'DF') $op = 'B';
        else                                    $op = 'S';

        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $this->k, ($this->h - $y) * $this->k));
        $this->_quadrant($x + $w - $r, $y,           $x + $w, $y,           $x + $w, $y + $r);
        $this->_quadrant($x + $w,      $y + $h - $r, $x + $w, $y + $h,     $x + $w - $r, $y + $h);
        $this->_quadrant($x + $r,      $y + $h,      $x,      $y + $h,     $x, $y + $h - $r);
        $this->_quadrant($x,           $y + $r,      $x,      $y,          $x + $r, $y);
        $this->_out($op);
    }

    private function _quadrant($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $arc = 4 / 3 * (M_SQRT2 - 1);
        // Calcul du point de contrôle basé sur la direction entrante/sortante
        $h = $this->h; $k = $this->k;
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $x1 * $k, ($h - $y1) * $k,
            $x2 * $k, ($h - $y2) * $k,
            $x3 * $k, ($h - $y3) * $k
        ));
    }

    // Ellipse
    public function drawEllipse($x, $y, $rx, $ry, $style = 'S')
    {
        if ($style === 'F')                     $op = 'f';
        elseif ($style === 'FD' || $style === 'DF') $op = 'B';
        else                                    $op = 'S';

        $lx = (4/3)*(M_SQRT2 - 1)*$rx;
        $ly = (4/3)*(M_SQRT2 - 1)*$ry;
        $k  = $this->k; $h = $this->h;
        $x  *= $k; $y   = ($h - $y) * $k;
        $rx *= $k; $ry *= $k; $lx *= $k; $ly *= $k;

        $this->_out(sprintf(
            '%.2F %.2F m '.
            '%.2F %.2F %.2F %.2F %.2F %.2F c '.
            '%.2F %.2F %.2F %.2F %.2F %.2F c '.
            '%.2F %.2F %.2F %.2F %.2F %.2F c '.
            '%.2F %.2F %.2F %.2F %.2F %.2F c %s',
            $x + $rx, $y,
            $x + $rx, $y + $ly, $x + $lx, $y + $ry, $x,      $y + $ry,
            $x - $lx, $y + $ry, $x - $rx, $y + $ly, $x - $rx, $y,
            $x - $rx, $y - $ly, $x - $lx, $y - $ry, $x,      $y - $ry,
            $x + $lx, $y - $ry, $x + $rx, $y - $ly, $x + $rx, $y,
            $op
        ));
    }

    // Emblème (cercle + étoile 5 branches)
    private function drawEmblem($cx, $cy, $r)
    {
        $this->SetDrawColor(...$this->OR);
        $this->SetLineWidth(0.7);
        $this->drawEllipse($cx, $cy, $r, $r, 'S');

        $this->SetDrawColor(...$this->OR_CLAIR);
        $this->SetLineWidth(0.25);
        $this->drawEllipse($cx, $cy, $r * 0.72, $r * 0.72, 'S');

        // Étoile 5 branches
        $this->SetFillColor(...$this->OR);
        for ($i = 0; $i < 5; $i++) {
            $ao  = deg2rad(-90 + $i * 72);
            $ai1 = deg2rad(-90 + $i * 72 + 36);
            $ai2 = deg2rad(-90 + $i * 72 - 36);
            $px  = $cx + $r * 0.63 * cos($ao);  $py  = $cy + $r * 0.63 * sin($ao);
            $ix1 = $cx + $r * 0.26 * cos($ai1); $iy1 = $cy + $r * 0.26 * sin($ai1);
            $ix2 = $cx + $r * 0.26 * cos($ai2); $iy2 = $cy + $r * 0.26 * sin($ai2);
            $hh  = $this->h; $k = $this->k;
            $this->_out(sprintf(
                '%.2F %.2F m %.2F %.2F l %.2F %.2F l f',
                $px  * $k, ($hh - $py)  * $k,
                $ix1 * $k, ($hh - $iy1) * $k,
                $ix2 * $k, ($hh - $iy2) * $k
            ));
        }

        $this->SetFillColor(...$this->OR_CLAIR);
        $this->drawEllipse($cx, $cy, $r * 0.12, $r * 0.12, 'F');
    }

    // Grille QR simulée (11×11)
    public function drawQR($x, $y, $cs = 1.8)
    {
        $m = [
            [1,1,1,1,1,1,1,0,1,0,1],
            [1,0,0,0,0,0,1,0,0,1,0],
            [1,0,1,1,1,0,1,0,1,0,1],
            [1,0,1,0,1,0,1,0,1,1,0],
            [1,0,1,1,1,0,1,0,0,1,1],
            [1,0,0,0,0,0,1,0,1,0,0],
            [1,1,1,1,1,1,1,0,0,1,1],
            [0,0,0,0,0,0,0,0,1,0,1],
            [1,1,0,1,0,1,1,1,0,1,0],
            [0,1,1,0,1,0,1,0,1,1,1],
            [1,0,0,1,1,0,0,1,0,1,0],
        ];
        $this->SetFillColor(...$this->MARINE);
        foreach ($m as $ri => $row) {
            foreach ($row as $ci => $on) {
                if ($on) {
                    $this->Rect(
                        $x + $ci * $cs,
                        $y + $ri * $cs,
                        $cs - 0.2, $cs - 0.2, 'F'
                    );
                }
            }
        }
    }

    // Tampon BROUILLON diagonal
    public function stampBrouillon()
    {
        $this->SetFont('Helvetica', 'B', 68);
        $this->SetTextColor(220, 38, 38);

        // Rotation via matrice de transformation PDF
        $angle = 38;
        $rad   = deg2rad($angle);
        $cos   = cos($rad); $sin = sin($rad);
        $cx    = 105; $cy  = 155; // centre de rotation en mm
        $k     = $this->k; $h = $this->h;
        $tx    = $cx * $k;
        $ty    = ($h - $cy) * $k;

        $this->_out('q');
        $this->_out(sprintf(
            '%.4F %.4F %.4F %.4F %.4F %.4F cm',
            $cos, $sin, -$sin, $cos,
            $tx * (1 - $cos) + $ty * $sin,
            $ty * (1 - $cos) - $tx * $sin
        ));
        $this->SetXY($cx - 80, $cy - 12);
        $this->Cell(160, 0, '- BROUILLON -', 0, 0, 'C');
        $this->_out('Q');

        $this->SetTextColor(0, 0, 0);
    }
}


// ============================================================
//  CONSTRUCTION DU DOCUMENT
// ============================================================
$pdf = new ExtractPDF('P', 'mm', 'A4');
$pdf->meta      = $d;
$pdf->brouillon = $preview;

$pdf->SetTitle('Extrait de Naissance - ' . $d['numero_suivi']);
$pdf->SetAuthor('Mairie de Sacre-Coeur, Dakar');
$pdf->SetSubject(u8d("Extrait d'acte de naissance"));
$pdf->SetCreator('Plateforme Mairie SC v1.0');
$pdf->SetMargins(10, 50, 10);
$pdf->SetAutoPageBreak(true, 25);
$pdf->AddPage();

// Tampon brouillon (en premier pour qu'il soit "sous" le contenu)
if ($preview) {
    $pdf->stampBrouillon();
}

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  EN-TÊTE DOCUMENT
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$pdf->SetFillColor(245, 240, 232);
$pdf->SetDrawColor(201, 148, 26);
$pdf->SetLineWidth(0.6);
$pdf->RoundedRect(10, $pdf->GetY(), 190, 18, 3.5, 'FD');

$pdf->SetFont('Helvetica', 'B', 13);
$pdf->SetTextColor(13, 43, 85);
$pdf->SetXY(10, $pdf->GetY() + 2.5);
$pdf->Cell(190, 7, u8d("EXTRAIT D'ACTE DE NAISSANCE"), 0, 1, 'C');

$pdf->SetFont('Helvetica', '', 8);
$pdf->SetTextColor(100, 112, 132);
$pdf->SetX(10);
$pdf->Cell(190, 5,
    u8d('Commune de Sacré-Cœur — Ville de Dakar — Sénégal'),
    0, 1, 'C');

$pdf->Ln(5);

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  SECTION 1 — Référence du document
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$pdf->sectionTitle('1. Référence du document');

$pdf->fieldRowDual(
    'N° de suivi',     $d['numero_suivi'],
    'Date de dépôt',   date('d/m/Y', strtotime($d['created_at']))
);
$pdf->fieldRowDual(
    'Nombre de copies', $d['nombre_copies'] . ' copie(s)',
    'Date génération',  date('d/m/Y')
);

// Extraire motif
$motif_raw    = $d['motif'] ?? '';
$motif_propre = trim(explode(' — ', $motif_raw)[0]);
if (!empty($motif_propre)) {
    $pdf->fieldRow('Usage / Motif', $motif_propre);
}
// Extraire mode réception
if (preg_match('/Mode r.ception\s*:\s*(\w+)/u', $motif_raw, $m_mode)) {
    $pdf->fieldRow('Mode de notification', $m_mode[1]);
}

$pdf->Ln(4);

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  SECTION 2 — Personne concernée
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$pdf->sectionTitle(u8d('2. Identité de la personne concernée'));

$pdf->fieldRowDual(
    'Nom de famille',        strtoupper($d['concerne_nom']),
    u8d('Prénom(s)'), $d['concerne_prenom']
);

$date_naiss = $d['concerne_date_naissance']
    ? date('d/m/Y', strtotime($d['concerne_date_naissance'])) : '—';

$pdf->fieldRowDual(
    'Date de naissance', $date_naiss,
    'Lieu de naissance', $d['concerne_lieu_naissance']
);

// Bandeau résumé bleu
$pdf->Ln(2);
$yb = $pdf->GetY();
$pdf->SetFillColor(13, 43, 85);
$pdf->Rect(10, $yb, 190, 11, 'F');
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->SetTextColor(232, 184, 75);
$pdf->SetXY(14, $yb + 3);
$pdf->Cell(0, 5,
    u8d(
        strtoupper($d['concerne_nom']) . ' ' . $d['concerne_prenom']
        . ',  né(e) le ' . $date_naiss
        . '  à  ' . $d['concerne_lieu_naissance']
    ), 0, 1, 'L');

$pdf->Ln(5);

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  SECTION 3 — Demandeur
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$pdf->sectionTitle(u8d('3. Identité du demandeur'));

$pdf->fieldRowDual(
    'Nom',    strtoupper($d['demandeur_nom']),
    u8d('Prénom'), $d['demandeur_prenom']
);
$pdf->fieldRowDual(
    u8d('Téléphone'), $d['demandeur_telephone'],
    'Email',                  $d['demandeur_email'] ?: '—'
);

$pdf->Ln(4);

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  SECTION 4 — Traitement
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$pdf->sectionTitle('4. Traitement administratif');

$statuts = [
    'en_attente'    => 'En attente de traitement',
    'en_traitement' => 'En cours de traitement',
    'approuvee'     => u8d('APPROUVÉE — Document valide'),
    'rejetee'       => u8d('REJETÉE'),
    'retiree'       => u8d('Retirée par le demandeur'),
];
$pdf->fieldRow('Statut', $statuts[$d['statut']] ?? strtoupper($d['statut']));
$pdf->fieldRow('Agent traitant',
    !empty($d['agent_nom']) ? $d['agent_nom'] : u8d('Non assigné'));
$pdf->fieldRow(u8d('Date de traitement'),
    $d['traite_le'] ? date('d/m/Y à H:i', strtotime($d['traite_le'])) : '—');

if (!empty($d['commentaire_agent'])) {
    $pdf->Ln(1);
    $pdf->SetFont('Helvetica', 'B', 7.5);
    $pdf->SetTextColor(100, 112, 132);
    $pdf->SetX(10);
    $pdf->Cell(0, 5, u8d("Observations de l'agent :"), 0, 1);
    $pdf->SetFillColor(248, 249, 252);
    $pdf->SetDrawColor(218, 222, 232);
    $pdf->SetFont('Helvetica', 'I', 8);
    $pdf->SetTextColor(28, 28, 46);
    $pdf->SetX(10);
    $pdf->MultiCell(190, 5, u8d($d['commentaire_agent']), 1, 'L', true);
}

$pdf->Ln(5);

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  SECTION 5 — Certification & Signature
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$yc = $pdf->GetY();
$pdf->SetFillColor(245, 240, 232);
$pdf->SetDrawColor(201, 148, 26);
$pdf->SetLineWidth(0.6);
$pdf->RoundedRect(10, $yc, 190, 42, 4, 'FD');

$pdf->SetFont('Helvetica', 'B', 8.5);
$pdf->SetTextColor(13, 43, 85);
$pdf->SetXY(15, $yc + 4);
$pdf->Cell(0, 5, 'CERTIFICATION OFFICIELLE', 0, 1);

$pdf->SetFont('Helvetica', '', 7.5);
$pdf->SetTextColor(60, 75, 100);
$pdf->SetXY(15, $yc + 10.5);
$pdf->MultiCell(90, 4.5,
    u8d(
        "Nous, Maire de la Commune de Sacré-Cœur,\n" .
        "certifions que le présent extrait est conforme\n" .
        "aux registres de l'état civil de notre commune\n" .
        "et qu'il est délivré pour servir et valoir ce\n" .
        "que de droit."
    ), 0, 'L');

$pdf->SetFont('Helvetica', 'I', 7);
$pdf->SetTextColor(130, 140, 155);
$pdf->SetXY(15, $yc + 36);
$pdf->Cell(90, 4, u8d('Fait à Dakar, le ' . date('d/m/Y')), 0, 0);

// Ligne de signature
$pdf->SetDrawColor(180, 185, 200);
$pdf->SetLineWidth(0.35);
$pdf->Line(118, $yc + 34, 197, $yc + 34);
$pdf->SetFont('Helvetica', '', 7);
$pdf->SetTextColor(100, 108, 130);
$pdf->SetXY(118, $yc + 35.5);
$pdf->Cell(79, 4, u8d('Le Maire ou son délégué'), 0, 0, 'C');

// Pastille statut colorée
$color_pastille = $d['statut'] === 'approuvee' ? [22,163,74] : [201,148,26];
$pdf->SetFillColor(...$color_pastille);
$pdf->drawEllipse(158, $yc + 21, 7, 7, 'F');
$pdf->SetFont('Helvetica', 'B', 6.5);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetXY(145, $yc + 17.5);
$pdf->Cell(26, 7,
    $d['statut'] === 'approuvee' ? u8d('VALIDÉ') : strtoupper($d['statut']),
    0, 0, 'C');

$pdf->SetY($yc + 47);
$pdf->Ln(3);

// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
//  SECTION 6 — Code de vérification & QR
// ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
$yq = $pdf->GetY();
$pdf->SetFillColor(248, 249, 252);
$pdf->SetDrawColor(218, 222, 232);
$pdf->SetLineWidth(0.2);
$pdf->RoundedRect(10, $yq, 190, 28, 3, 'FD');

// QR simulé
$pdf->drawQR(14, $yq + 4, 1.9);

// Code de vérification
$code  = strtoupper(substr(md5($d['id'] . $d['numero_suivi'] . 'MSC_SC_DAKAR'), 0, 20));
$code  = implode(' ', str_split($code, 4));

$pdf->SetFont('Helvetica', 'B', 7.5);
$pdf->SetTextColor(13, 43, 85);
$pdf->SetXY(42, $yq + 5);
$pdf->Cell(0, 5, u8d('Code de vérification officiel :'), 0, 1);

$pdf->SetFont('Courier', 'B', 11);
$pdf->SetTextColor(201, 148, 26);
$pdf->SetXY(42, $yq + 11);
$pdf->Cell(0, 6, $code, 0, 1);

$pdf->SetFont('Helvetica', '', 6.5);
$pdf->SetTextColor(130, 140, 155);
$pdf->SetXY(42, $yq + 18.5);
$pdf->Cell(0, 4,
    u8d('Vérifiez l\'authenticité sur : https://mairie-sc.sn/verifier'),
    0, 1);

$pdf->SetFont('Helvetica', 'I', 6);
$pdf->SetTextColor(160, 168, 185);
$pdf->SetXY(42, $yq + 23.5);
$pdf->Cell(0, 4,
    u8d('Document généré le ' . date('d/m/Y à H:i') . ' — Réf. dossier #' . str_pad($d['id'], 6, '0', STR_PAD_LEFT)),
    0, 1);


// ════════════════════════════════════════════════════════════
//  SORTIE DU PDF
// ════════════════════════════════════════════════════════════
$filename = 'extrait_naissance_' . $d['numero_suivi'] . '.pdf';

// ── Vider le tampon ob_start() pour éviter "output already started"
ob_end_clean();

//  I = afficher dans le navigateur
//  D = forcer le téléchargement
$pdf->Output($preview ? 'I' : 'D', $filename);
exit;
