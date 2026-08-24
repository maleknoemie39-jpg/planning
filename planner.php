<?php
// Sécurisation minimale de la session avant session_start().
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure'   => $https,
    'samesite' => 'Lax'
]);
session_start();

/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/

$adminUser = getenv('PLANNING_ADMIN_USER') ?: 'admin';
$adminPass = getenv('PLANNING_ADMIN_PASS') ?: 'PlanningAdmin2026!';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['admin_login'])) {

    $u  = (string)($_POST['admin_user'] ?? '');
    $pw = (string)($_POST['admin_pass'] ?? '');
    $csrf = (string)($_POST['csrf_token'] ?? '');

    $_SESSION['is_admin'] =
        hash_equals($_SESSION['csrf_token'] ?? '', $csrf) &&
        hash_equals($adminUser, $u) &&
        hash_equals($adminPass, $pw);

    if ($_SESSION['is_admin']) {
        unset($_SESSION['admin_error']);
    } else {
        $_SESSION['admin_error'] = 'Identifiants incorrects.';
    }

    header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php'));
    exit;
}

if (isset($_GET['admin_logout'])) {

    unset($_SESSION['is_admin']);

    header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'index.php'));

    exit;
}

$isAdmin = !empty($_SESSION['is_admin']);

if (empty($_SESSION['excel_file'])) {

    header('Location: index.php');
    exit;
}

$name = $_SESSION['excel_name'] ?? 'planning.xlsx';
?>
<!doctype html>
<html lang="fr">

<head>

<meta charset="utf-8">

<meta
    name="viewport"
    content="width=device-width,initial-scale=1"
>

<title>
Planning ASS -
<?= htmlspecialchars(
    $name,
    ENT_QUOTES,
    'UTF-8'
) ?>
</title>

<script src="exceljs.min.js"></script>

<style>
*,
*::before,
*::after{
    box-sizing:border-box;
}

:root{

    --primary:#005278;
    --primary-dark:#003b58;
    --primary-light:#e8f4f8;

    --blue:#2563eb;
    --blue-dark:#1d4ed8;

    --green:#217346;
    --green-dark:#185c37;

    --bg:#f1f5f9;
    --card:#ffffff;
    --border:#dbe4ec;

    --text:#172033;
    --muted:#64748b;

    --shadow-sm:
        0 2px 8px rgba(15,23,42,.06);

    --shadow:
        0 8px 25px rgba(15,23,42,.09);

    --shadow-lg:
        0 18px 45px rgba(15,23,42,.14);

    --radius:14px;
    --radius-sm:9px;
}

html{
    scroll-behavior:smooth;
}

body{

    margin:0;
    min-height:100vh;

    font-family:
        Inter,
        ui-sans-serif,
        system-ui,
        -apple-system,
        BlinkMacSystemFont,
        "Segoe UI",
        Arial,
        sans-serif;

    background:
        linear-gradient(
            180deg,
            #eef4f7 0%,
            #f8fafc 38%,
            #eef2f6 100%
        );

    color:var(--text);
    font-size:14px;
}
header{

    position:relative;
    overflow:hidden;

    background:
        linear-gradient(
            135deg,
            #003b58 0%,
            #005278 45%,
            #006889 100%
        );

    color:#fff;

    padding:26px 0 28px;

    box-shadow:
        0 5px 25px rgba(0,55,80,.22);
}

header::before{

    content:"";

    position:absolute;

    width:420px;
    height:420px;

    right:-150px;
    top:-250px;

    border-radius:50%;

    background:
        radial-gradient(
            circle,
            rgba(255,255,255,.13),
            transparent 68%
        );

    pointer-events:none;
}

header::after{

    content:"";

    position:absolute;

    width:260px;
    height:260px;

    left:-150px;
    bottom:-220px;

    border-radius:50%;

    background:
        rgba(255,255,255,.05);

    pointer-events:none;
}

.topbar{

    position:relative;
    z-index:2;

    max-width:1600px;
    margin:auto;

    padding:0 28px;

    display:flex;

    justify-content:space-between;
    align-items:center;

    gap:25px;
}

.eyebrow{

    font-size:11px;
    font-weight:900;

    letter-spacing:2.8px;

    color:rgba(255,255,255,.68);

    margin-bottom:6px;
}

h1{

    margin:0 0 7px;

    font-size:30px;
    line-height:1.15;

    font-weight:850;

    letter-spacing:-.5px;
}

header p{

    margin:0;

    font-size:13px;

    color:
        rgba(255,255,255,.78);
}

.brand{

    display:flex;

    align-items:center;
    justify-content:center;

    min-width:70px;
    height:70px;

    font-size:27px;
    font-weight:950;

    letter-spacing:-1px;

    border:
        1px solid rgba(255,255,255,.3);

    border-radius:18px;

    background:
        rgba(255,255,255,.09);

    box-shadow:
        inset 0 1px 0 rgba(255,255,255,.15),
        0 8px 25px rgba(0,0,0,.12);

    backdrop-filter:blur(8px);
}


.toolbar{

    position:sticky;
    top:0;

    z-index:80;

    display:flex;
    align-items:center;

    min-height:64px;

    padding:10px 24px;

    background:
        rgba(255,255,255,.94);

    border-bottom:
        1px solid rgba(203,213,225,.8);

    box-shadow:
        0 6px 20px rgba(15,23,42,.08);

    backdrop-filter:
        blur(14px);
}

.actions{

    width:100%;

    display:flex;
    align-items:center;

    gap:8px;

    flex-wrap:wrap;
}

button{

    appearance:none;

    border:
        1px solid transparent;

    border-radius:10px;

    padding:10px 14px;

    min-height:40px;

    font-family:inherit;

    font-size:13px;
    font-weight:750;

    cursor:pointer;

    transition:
        transform .15s ease,
        box-shadow .15s ease,
        background .15s ease,
        border-color .15s ease;

    white-space:nowrap;
}

button:hover:not(:disabled){

    transform:translateY(-1px);

    box-shadow:
        0 5px 14px rgba(15,23,42,.12);
}

button:active:not(:disabled){
    transform:translateY(0);
}

button:focus-visible{

    outline:
        3px solid rgba(37,99,235,.25);

    outline-offset:2px;
}

.primary{

    background:
        linear-gradient(
            135deg,
            #2563eb,
            #1d4ed8
        );

    color:#fff;

    border-color:#1d4ed8;

    box-shadow:
        0 4px 12px rgba(37,99,235,.22);
}

.primary:hover:not(:disabled){

    background:
        linear-gradient(
            135deg,
            #1d4ed8,
            #1e40af
        );
}

.secondary{

    background:#fff;

    color:#334155;

    border-color:#d8e1ea;

    box-shadow:
        0 1px 3px rgba(15,23,42,.04);
}

.secondary:hover:not(:disabled){

    background:#f8fafc;

    border-color:#b9c7d6;
}


.date-nav{
    margin-left:auto;
    display:flex;
    align-items:center;
    gap:6px;
    flex-wrap:wrap;
}

.date-nav button{
    min-height:36px;
    padding:8px 11px;
}

#dateNavLabel{
    min-width:170px;
    text-align:center;
    font-size:12px;
    font-weight:850;
    color:#164e63;
}

button:disabled{

    opacity:.45;

    cursor:not-allowed;

    transform:none!important;

    box-shadow:none!important;
}
.alert{

    margin:12px 24px;

    padding:13px 16px;

    border-radius:11px;

    font-size:13px;
    font-weight:750;

    border:
        1px solid transparent;

    box-shadow:var(--shadow-sm);
}

.danger{

    background:#fff1f2;
    color:#9f1239;
    border-color:#fecdd3;
}

.success{

    background:#ecfdf5;
    color:#166534;
    border-color:#bbf7d0;
}
.stats{

    max-width:1600px;

    display:grid;

    grid-template-columns:
        repeat(8,minmax(0,1fr));

    gap:12px;

    margin:18px auto;

    padding:0 24px;
}

.stats>div{

    position:relative;
    overflow:hidden;

    min-height:84px;

    display:flex;

    flex-direction:column;

    justify-content:center;

    background:
        linear-gradient(
            145deg,
            #ffffff,
            #f8fafc
        );

    border:
        1px solid #e2e8f0;

    border-radius:14px;

    padding:14px 16px;

    box-shadow:var(--shadow-sm);

    transition:
        transform .18s ease,
        box-shadow .18s ease;
}

.stats>div:hover{

    transform:translateY(-2px);

    box-shadow:
        0 8px 22px rgba(15,23,42,.1);
}

.stats b{

    display:block;

    font-size:23px;
    line-height:1;

    color:#0f172a;

    margin-bottom:7px;

    letter-spacing:-.5px;
}

.stats span{

    color:#64748b;

    font-size:11px;

    line-height:1.25;

    font-weight:750;
}

#effectifBox.ok{

    border-left:
        4px solid #16a34a;

    background:
        linear-gradient(
            145deg,
            #ffffff,
            #f0fdf4
        );
}

#effectifBox.ok b{
    color:#15803d;
}

#effectifBox.bad{

    border-left:
        4px solid #dc2626;

    background:
        linear-gradient(
            145deg,
            #ffffff,
            #fff1f2
        );
}

#effectifBox.bad b{
    color:#dc2626;
}
.excel-tabs{

    max-width:1600px;

    margin:0 auto;

    display:flex;

    align-items:flex-end;

    gap:4px;

    padding:8px 24px 0;

    border-bottom:
        1px solid #cbd5e1;

    overflow-x:auto;

    scrollbar-width:thin;
}

.excel-tab{

    position:relative;

    flex:0 0 auto;

    padding:10px 17px;

    background:#e2e8f0;

    border:
        1px solid #cbd5e1;

    border-bottom:none;

    border-radius:
        9px 9px 0 0;

    font-size:12px;
    font-weight:800;

    color:#64748b;

    cursor:pointer;

    transition:
        background .15s ease,
        color .15s ease;
}

.excel-tab:hover{

    background:#f8fafc;
    color:#334155;
}

.excel-tab.active{

    background:#fff;

    color:#005278;

    box-shadow:
        0 -2px 8px rgba(15,23,42,.04);
}

.excel-tab.active::after{

    content:"";

    position:absolute;

    left:12px;
    right:12px;
    bottom:-1px;

    height:2px;

    background:#005278;

    border-radius:2px;
}
.table-card{

    max-width:1600px;

    margin:0 auto 20px;

    background:#fff;

    border-radius:
        0 0 16px 16px;

    box-shadow:var(--shadow);

    overflow:hidden;

    border:
        1px solid #dce5ed;

    border-top:0;
}

.table-title{

    display:flex;

    flex-direction:column;

    justify-content:center;

    min-height:70px;

    padding:14px 20px;

    background:
        linear-gradient(
            180deg,
            #ffffff,
            #fafcff
        );

    border-bottom:
        1px solid #e2e8f0;
}

.table-title h2{

    margin:0;

    font-size:17px;
    font-weight:850;

    color:#172033;
}

.table-title p{

    margin:5px 0 0;

    color:#64748b;

    font-size:11px;
    font-weight:600;
}

.table-container{

    width:100%;

    height:
        calc(100vh - 340px);

    min-height:420px;

    overflow:auto;

    background:#f8fafc;

    scrollbar-width:thin;

    scrollbar-color:
        #aab8c6
        #eef2f6;
}

.table-container::-webkit-scrollbar{

    width:11px;
    height:11px;
}

.table-container::-webkit-scrollbar-track{
    background:#eef2f6;
}

.table-container::-webkit-scrollbar-thumb{

    background:#aab8c6;

    border-radius:20px;

    border:
        3px solid #eef2f6;
}
table{

    border-collapse:separate;

    border-spacing:0;

    width:max-content;

    min-width:100%;

    table-layout:fixed;

    font-size:12px;
}

th,
td{

    border-right:
        1px solid #dbe3ea;

    border-bottom:
        1px solid #dbe3ea;

    padding:4px 5px;

    min-width:72px;

    height:30px;

    white-space:nowrap;

    text-align:center;
}

td{
    background:#fff;
}

/*
 * Cellules appartenant à une fusion Excel existante.
 * On garde une cellule HTML par colonne pour ne pas casser la navigation,
 * les statistiques et les coordonnées Excel, mais les cellules non maîtres
 * restent visuellement vides et collées à la cellule maître.
 */
td.excel-merged-cell[data-merge-master="false"]{
    color:transparent;
}

td.excel-merged-cell[data-merge-master="true"]{
    font-weight:800;
}

tbody tr:nth-child(even) td{
    background:#fbfdff;
}

tbody tr:hover td{
    background:#f5f9fc;
}

thead th{

    position:sticky;

    top:0;

    z-index:30;

    background:
        linear-gradient(
            180deg,
            #edf6fb,
            #e4f0f6
        );

    color:#164e63;

    font-weight:900;

    text-transform:uppercase;

    font-size:11px;

    letter-spacing:.25px;

    box-shadow:
        0 1px 0 #cbd5e1,
        0 2px 5px rgba(15,23,42,.05);
}

th:first-child,
td:first-child{

    position:sticky;

    left:0;

    z-index:40;

    min-width:145px;
    width:145px;

    text-align:left;

    font-weight:800;
}

td:first-child{

    background:#f8fafc;

    color:#334155;

    box-shadow:
        2px 0 5px rgba(15,23,42,.04);
}

tbody tr:nth-child(even)
td:first-child{

    background:#f4f8fb;
}

thead th:first-child{

    z-index:50;

    background:
        linear-gradient(
            180deg,
            #d9edf5,
            #cde6ef
        );

    color:#0f4560;
}

.week-info-row th.week-boundary{
    border-right:3px solid #214ca8!important;
}

td[data-type="absence"],
.split-cell-part[data-type="absence"]{

    background:#facc15!important;

    color:#5b4b00!important;

    font-weight:900;
}

td[data-type="formation"],
.split-cell-part[data-type="formation"]{

    background:#fb923c!important;

    color:#6b2e00!important;

    font-weight:900;
}

td[data-type="suivi"],
.split-cell-part[data-type="suivi"]{

    background:#73f1ac!important;

    color:#14532d!important;

    font-weight:900;
}

td[data-type="ap"],
.split-cell-part[data-type="ap"]{

    background:#dcfce7!important;

    color:#166534!important;

    font-weight:900;
}

td[data-type="ap2"],
.split-cell-part[data-type="ap2"]{

    background:#059b39!important;

    color:#fff!important;

    font-weight:900;
}

td[data-type="urg"],
.split-cell-part[data-type="urg"]{

    background:#ff96d7!important;

    color:#831843!important;

    font-weight:900;
}

td[data-type="renf"],
.split-cell-part[data-type="renf"]{

    background:#c0eafd!important;

    color:#164e63!important;

    font-weight:900;
}

td[data-type="tlt"],
.split-cell-part[data-type="tlt"]{

    background:#ef4444!important;

    color:#fff!important;

    font-weight:900;
}

td[data-type="rtt"],
.split-cell-part[data-type="rtt"]{

    background:#b8b8b8!important;

    color:#111!important;

    font-weight:900;
}

td[data-type="pasdispo"],
.split-cell-part[data-type="pasdispo"]{

    background:#e5e7eb!important;

    color:#4b5563!important;

    font-weight:900;
}

td[data-type="autre"],
.split-cell-part[data-type="autre"]{

    background:#cbd5e1!important;

    color:#334155!important;

    font-weight:900;
}

td[data-type="teletravail"],
.split-cell-part[data-type="teletravail"]{

    background:#dbeafe!important;

    color:#1e40af!important;

    font-weight:900;
}

td[data-type="gap"],
.split-cell-part[data-type="gap"]{
    background:#c59600!important;
    color:#17110a!important;
    font-weight:900;
}

td[data-type="tp"],
.split-cell-part[data-type="tp"],
td[data-type="rtt"],
.split-cell-part[data-type="rtt"]{
    background:#b8b8b8!important;
    color:#111!important;
    font-weight:900;
}

td.excel-absence-empty{

    background:#facc15!important;
    color:#5b4b00!important;
}

td.excel-formation-empty{

    background:#fb923c!important;
    color:#6b2e00!important;
}

/* Cellules ajoutées automatiquement */
td.automated-cell{
    box-shadow:inset 0 0 0 3px #7c3aed!important;
    position:relative;
}

td.automated-cell::before{
    position:absolute;
    top:2px;
    right:3px;
    z-index:25;
    font-size:9px;
    line-height:1;
    pointer-events:none;
}

.split-cell-part.automated-part{
    box-shadow:inset 0 0 0 3px #7c3aed;
}

tr.neutralized td{

    opacity:.38;

    text-decoration:
        line-through;

    filter:grayscale(.25);
}

tr.neutralized td:first-child{

    background:#e2e8f0!important;

    color:#64748b;
}
td.split-day-cell{

    padding:0!important;

    background:transparent!important;

    overflow:hidden;

    vertical-align:middle;
}

.split-cell-part{

    width:100%;

    min-height:19px;
    height:50%;

    padding:6px 8px;

    display:flex;

    align-items:center;
    justify-content:center;

    white-space:nowrap;

    overflow:hidden;

    text-overflow:ellipsis;

    font-weight:900;
}

.split-cell-part+.split-cell-part{

    border-top:
        1px solid rgba(15,23,42,.22);
}

.excel-mode td.editable-cell{
    cursor:cell;
}

.excel-mode td.editable-cell:hover{

    box-shadow:
        inset 0 0 0 1px
        rgba(33,115,70,.18);
}

.excel-mode td.excel-selected{

    outline:
        2px solid #217346!important;

    outline-offset:-2px;

    position:relative;

    z-index:15;
}

.excel-mode td.excel-editing{

    outline:
        2px solid #217346!important;

    outline-offset:-2px;

    cursor:text;

    user-select:text;

    white-space:pre-wrap;

    background:#fff!important;
}

.excel-mode td.excel-range-selected{

    background:#d9ead3!important;

    outline:
        2px solid #217346!important;

    outline-offset:-2px;
}

.excel-mode td.excel-merge-start{

    outline:
        3px solid #217346!important;

    outline-offset:-3px;

    position:relative;

    z-index:20;
}

.locked-cell{
    cursor:not-allowed!important;
}

.modal{

    display:none;

    position:fixed;

    inset:0;

    background:
        rgba(15,23,42,.58);

    backdrop-filter:
        blur(5px);

    justify-content:center;

    align-items:center;

    z-index:1000;

    padding:20px;
}

.modal-content{

    width:380px;

    max-width:100%;

    background:#fff;

    padding:22px;

    border-radius:17px;

    box-shadow:
        0 25px 70px rgba(15,23,42,.28);
}

.modal-content h2{

    margin:0 0 5px;

    font-size:20px;
}

.modal-content select{

    width:100%;

    padding:9px;

    border:
        1px solid #cbd5e1;

    border-radius:8px;

    font-family:inherit;

    font-weight:700;
}
.modal-content input[type="text"]{
    width:100%;
    padding:10px;
    border:1px solid #cbd5e1;
    border-radius:8px;
    font-family:inherit;
    font-weight:600;
    margin-bottom:12px;
}
.legend-card{

    max-width:1552px;

    margin:20px auto 40px;

    background:#fff;

    border:
        1px solid #e2e8f0;

    border-radius:16px;

    padding:20px;

    box-shadow:var(--shadow-sm);
}

.legend-card h3{

    margin:0 0 15px;

    font-size:15px;
}

.legend-grid{

    display:grid;

    grid-template-columns:
        repeat(auto-fill,minmax(155px,1fr));

    gap:9px;
}

.legend-item{

    min-height:35px;

    display:flex;

    align-items:center;

    justify-content:center;

    padding:8px 11px;

    border-radius:9px;

    font-size:11px;

    font-weight:850;

    text-align:center;

    border:
        1px solid rgba(15,23,42,.05);
}

.gap{
    background:#e0e7ff;
    color:#3730a3;
}

.absence{
    background:#facc15;
    color:#5b4b00;
}

.formation{
    background:#fb923c;
    color:#6b2e00;
}

.chome,
.other{
    background:#cbd5e1;
    color:#334155;
}

.enfant{
    background:#fef08a;
    color:#854d0e;
}

.maladie{
    background:#fca5a5;
    color:#991b1b;
}

.maternite{
    background:#f472b6;
    color:#831843;
}

.suivi{
    background:#73f1ac;
    color:#14532d;
}

.teletravail{
    background:#dbeafe;
    color:#1e40af;
}

.urg{
    background:#ff96d7;
    color:#831843;
}

.renf{
    background:#c0eafd;
    color:#164e63;
}

.ap{
    background:#dcfce7;
    color:#166534;
}

.ap2{
    background:#059b39;
    color:#fff;
}

.tlt{
    background:#ef4444;
    color:#fff;
}

.rtt{
    background:#f87171;
    color:#fff;
}

.pasdispo{
    background:#e5e7eb;
    color:#4b5563;
}

.autre{
    background:#cbd5e1;
    color:#334155;
}
.week-info-row th{

    position:sticky;

    top:38px;

    z-index:29;

    height:30px;

    padding:5px 10px;

    text-align:center;

    font-size:12px;

    font-weight:900;

    letter-spacing:.4px;
}

.week-paire{

    background:#e0e7ff!important;

    color:#3730a3!important;
}

.week-impaire{

    background:#dbeafe!important;

    color:#1e40af!important;
}
@media(max-width:1200px){

    .stats{
        grid-template-columns:
            repeat(4,minmax(0,1fr));
    }
}

@media(max-width:900px){

    h1{
        font-size:24px;
    }

    .brand{

        width:58px;
        min-width:58px;
        height:58px;

        font-size:22px;
    }

    .toolbar{
        padding:9px 12px;
    }

    .stats{

        grid-template-columns:
            repeat(2,minmax(0,1fr));

        padding:0 10px;

        gap:9px;

        margin:12px auto;
    }

    .alert{
        margin:10px;
    }

    .excel-tabs{

        padding-left:10px;
        padding-right:10px;
    }

    .table-card{

        margin-left:0;
        margin-right:0;
        border-radius:0;
    }

    .legend-card{

        margin-left:0;
        margin-right:0;
    }
}

@media(max-width:560px){

    .brand{
        display:none;
    }

    h1{
        font-size:21px;
    }

    .actions button{
        flex:1 1 auto;
    }

    .stats b{
        font-size:19px;
    }

    .legend-grid{
        grid-template-columns:1fr;
    }
}

::selection{

    background:#bfdbfe;

    color:#172033;
}

[hidden]{
    display:none!important;
}
.excel-skin{
    background:#fff!important;
}
body.excel-mode .table-card{
    width:100%;
    max-width:none;
    margin-left:0;
    margin-right:0;
    border:1px solid #cbd5e1;
    border-radius:6px;
    box-shadow:0 2px 8px rgba(15,23,42,.08);
    overflow:hidden;
}
body.excel-mode .table-title{
    padding:7px 10px!important;
    background:linear-gradient(#f8fafc,#eef2f6);
    border-bottom:1px solid #cbd5e1;
}
body.excel-mode .table-title h2{
    font-size:13px!important;
    margin:0!important;
}
body.excel-mode .table-title p{
    font-size:10px!important;
    margin:2px 0 0!important;
}
body.excel-mode .table-container{
    height:calc(100vh - 245px);
    max-height:none;
    overflow:auto!important;
    background:#fff;
}
body.excel-mode #planningTable{
    border-collapse:separate!important;
    border-spacing:0!important;
    width:max-content!important;
    min-width:100%;
    margin:0!important;
}
body.excel-mode #planningTable th,
body.excel-mode #planningTable td{
    border-right:1px solid #d7dde5!important;
    border-bottom:1px solid #d7dde5!important;
    border-radius:0!important;
    box-shadow:none;
}
body.excel-mode #planningTable thead th{
    background:#f3f6f9!important;
    color:#334155!important;
    font-size:11px!important;
    min-height:27px;
    height:27px;
    padding:3px 6px!important;
    position:sticky;
    top:0;
    z-index:20;
}
body.excel-mode #planningTable tbody td{
    min-height:24px;
    height:24px;
    padding:2px 4px!important;
    font-size:10px!important;
}
body.excel-mode #planningTable tbody td:first-child{
    position:sticky;
    left:0;
    z-index:15;
    background:#f8fafc!important;
    font-weight:600;
}
body.excel-mode #planningTable thead th:first-child{
    left:0;
    z-index:25;
}
body.excel-mode #planningTable td.excel-selected{
    outline:2px solid #217346!important;
    outline-offset:-2px!important;
    position:relative;
    z-index:30;
}
body.excel-mode #planningTable td.excel-editing{
    outline:2px solid #2563eb!important;
    outline-offset:-2px!important;
    background:#fff!important;
}
body.excel-mode #planningTable td.excel-fill-source::after{
    content:"";
    position:absolute;
    right:-4px;
    bottom:-4px;
    width:8px;
    height:8px;
    background:#217346;
    border:1px solid #fff;
    cursor:crosshair;
    z-index:40;
}
body.excel-mode #planningTable td.excel-fill-target{
    background:#d9ead3!important;
}
body.excel-mode .excel-tabs{
    background:#e5e7eb!important;
    border:1px solid #cbd5e1;
    border-bottom:0;
    border-radius:6px 6px 0 0;
    padding:0 8px!important;
    min-height:34px;
}
body.excel-mode .excel-tab{
    border-radius:5px 5px 0 0!important;
    background:#d9dee5!important;
    color:#374151!important;
    padding:7px 15px!important;
    font-size:11px!important;
}
body.excel-mode .excel-tab.active{
    background:#fff!important;
    color:#111827!important;
    border-top:2px solid #217346!important;
    font-weight:700;
}
.excel-mini-bar{
    display:none;
}
body.excel-mode .excel-mini-bar{
    display:flex;
    align-items:center;
    gap:8px;
    min-height:31px;
    padding:3px 8px;
    background:#fff;
    border:1px solid #cbd5e1;
    border-bottom:0;
    font-size:11px;
}
.excel-mini-name{
    width:72px;
    padding:4px 7px;
    background:#f8fafc;
    border:1px solid #cbd5e1;
    font-family:Consolas,monospace;
}
.excel-mini-fx{
    color:#64748b;
    font-weight:700;
    font-style:italic;
}
.excel-mini-value{
    flex:1;
    overflow:hidden;
    white-space:nowrap;
    color:#334155;
}

</style>
</head>

<body>

<header>

<div class="topbar">

<div>

<div class="eyebrow">
PLANNING ASS
</div>

<h1>
<?= htmlspecialchars(
    $name,
    ENT_QUOTES,
    'UTF-8'
) ?>
</h1>

<p id="meta">
Lecture du fichier Excel…
</p>

</div>

<div class="brand">
ASS
</div>

</div>

</header>


<div class="toolbar">

<div class="actions">

<?php if ($isAdmin): ?>

<button
    class="secondary"
    onclick="addPerson()">
    Ajouter
</button>

<button
    class="secondary"
    onclick="neutralizePerson()">
    Neutraliser
</button>

<button
    class="secondary"
    onclick="consolidateDuplicatePeople()">
    Consolider doublons
</button>

<button
    class="secondary"
    onclick="autoFill()">
    Automatiser
</button>

<button
    class="secondary"
    onclick="autoMergeIdenticalCells()">
    Fusion auto
</button>

<button
    class="secondary"
    onclick="addfeuille()">
    Ajouter une feuille
</button>

<button
    class="secondary"
    onclick="duplicateActiveSheet()">
    Dupliquer la feuille
</button>

<button
    class="secondary"
    onclick="mergeSelectedCells()"
    id="mergeBtn"
    style="display:none">
    Fusionner
</button>

<button
    class="secondary"
    onclick="unmergeSelectedCell()"
    id="unmergeBtn"
    style="display:none">
    Séparer
</button>

<button
    class="secondary"
    onclick="toggleLock()"
    id="lockBtn">
    Verrouiller
</button>

<?php endif; ?>

<button
    class="secondary"
    onclick="adminLogin()">

    
    <?= $isAdmin
        ? 'Admin connecté'
        : 'Admin'
    ?>

</button>

<button
    class="secondary"
    onclick="toggleExcelMode()"
    id="excelModeBtn">

    Mode Excel

</button>

<button
    class="secondary"
    onclick="document.getElementById('excelImportInput').click()">
    Importer un Excel
</button>
<input
    type="file"
    id="excelImportInput"
    accept=".xlsx,.xlsm"
    style="display:none"
    onchange="importExcelFile(this.files[0])">


<button
    class="primary"
    onclick="saveData()">

    Sauvegarder Excel

</button>


</div>

</div>

</div>

<div id="alerts"></div>

<section class="stats" aria-label="Totaux du planning">
    <div id="effectifBox" class="bad"><b id="effectif">En attente</b><span>Demi-effectif requis : 6</span></div>
</section>


<div
    class="excel-tabs"
    id="excelTabs">
</div>

<div class="table-card">

<div class="table-title">

<h2>
Planning
</h2>

</div>


<div class="table-container">

<table id="planningTable">

<thead></thead>

<tbody></tbody>

</table>

</div>

</div>


<div class="alert" style="max-width:1600px;margin:12px auto;background:#f5f3ff;color:#5b21b6;border-color:#ddd6fe">
    <strong>Automatisé</strong> : les cellules entourées en violet ont été ajoutées par le bouton « Automatiser ».
</div>

<div
    id="modal"
    class="modal">

<div class="modal-content">

<h2>
Choisir une activité
</h2>

<div
    id="cellNotice"
    style="
        font-size:11px;
        color:#64748b;
        margin-bottom:12px
    ">
</div>

<label
    for="customCellValue"
    style="display:block;font-size:12px;font-weight:800;color:#334155;margin-bottom:6px">
    Saisie libre
</label>
<input
    id="customCellValue"
    type="text"
    placeholder="Ex. réunion, congé, mission…">

<div id="choices"></div>

</div>

</div>


<script>

'use strict';

function updateExcelMiniBar(td){
    const name = document.getElementById('excelMiniName');
    const value = document.getElementById('excelMiniValue');
    if(!name || !value) return;

    if(!td){
        name.textContent = 'A1';
        value.textContent = '';
        return;
    }

    const row = Number(td.dataset.excelRow || 1);
    let columnNumber = Number(td.dataset.excelCol || 1);
    let column = '';

    while(columnNumber > 0){
        const remainder = (columnNumber - 1) % 26;
        column = String.fromCharCode(65 + remainder) + column;
        columnNumber = Math.floor((columnNumber - 1) / 26);
    }

    name.textContent = column + row;
    value.textContent = td.dataset.formula || cleanText(td.textContent || '');
}

window.IS_ADMIN =
    <?= $isAdmin ? 'true' : 'false' ?>;

const DEMI_EFFECTIF = 6;

const activities = [

    ['', ''],

    ['Absence / Congé', 'absence'],

    ['Formation', 'formation'],

    ['Perm suivi', 'suivi'],

    ['Télétravail', 'teletravail'],

    ['Groupe Analyse Pratique', 'gap'],

    ['TP', 'tp'],

    ['atelier', 'atelier'],

    ['TLT', 'tlt'],

    ['RTT', 'rtt'],

    ['AP matin', 'ap'],

    ['AP après-midi', 'ap2'],

    ['Urg.', 'urg'],

    ['Renf.', 'renf'],

    ['Autre', 'autre'],

    ['Pas dispo', 'pasdispo']

];

let locked = false;

let excelMode = false;

let neutralized = new Set();

let workbook = null;

let activeWorksheet = null;

let dates = [];

let currentDay = 0;

let selectedCell = null;

let selectedExcelCell = null;

let mergeStartCell = null;

let mergeEndCell = null;
let automationMode = false;
const automatedCells = new Set();
let fillSourceCell = null;
let fillTargetCell = null;
let fillingCells = false;

function requireAdmin(){

    if(!window.IS_ADMIN){

        alert(
            'Seul l’administrateur peut utiliser cette fonction.'
        );

        return false;

    }

    return true;
}

function cleanText(v){
    return String(v ?? '')
        .replace(/[\u200B-\u200D\u2060\uFEFF]/g, '')
        .replace(/\u00A0/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function norm(v){
    return cleanText(v)
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}


function escapeHtml(v){

    return String(v ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}


function activityLabel(type){

    return activities.find(
        x => x[1] === type
    )?.[0] || '';
}
function typeOf(value){

    const s = norm(value);

    const compact =
        s.replace(/[^a-z0-9]/g, '');

    if(!s)
        return '';

    if(s.includes('formation'))
        return 'formation';

    if(
        s.includes('absence') ||
        s.includes('absente') ||
        s.includes('conge') ||
        s.includes('jour chome') ||
        s.includes('maladie') ||
        s.includes('maternite') ||
        s.includes('garde d enfant') ||
        s.includes("garde d' enfant") ||
        s.includes('enfant')
    )
        return 'absence';

    if(
        s.includes('pas dispo') ||
        s.includes('pas disponible') ||
        s.includes('indispo') ||
        s.includes('indisponible')
    )
        return 'pasdispo';

    if(
        s.includes('perm suivi') ||
        s.includes('perm accomp') ||
        s.includes('perm. accomp') ||
        s.includes('suivi') ||
        compact.includes('permsuivi')
    )
        return 'suivi';

    if(
        s.includes('teletravail')
    )
        return 'teletravail';

    if(s.includes('groupe analyse pratique'))
        return 'gap';

    if(s === 'tp')
        return 'tp';

    if(s === 'atelier')
        return 'atelier';

    if(s === 'tlt')
        return 'tlt';

    if(s === 'rtt')
        return 'rtt';

    if(
        s.includes('ap2') ||
        s.includes('ap 2') ||
        s === 'physique 2' ||
        s.includes('ap apres midi') ||
        compact.includes('apapresmidi')
    )
        return 'ap2';

    if(
        s === 'ap' ||
        s === 'accueil' ||
        s.includes('ap matin') ||
        s.includes('accueil physique') ||
        s.includes('accueil matin') ||
        compact.includes('apmatin')
    )
        return 'ap';

    if(
        s.includes('renf') ||
        s.includes('renfort')
    )
        return 'renf';

    if(
        s === 'urg' ||
        s.includes('urg.') ||
        s.includes('urgence') ||
        s.includes('urgent')
    )
        return 'urg';

    if(s.includes('autre'))
        return 'autre';

    return '';
}
function countTypeInCell(value, type){

    const s = cleanText(value);

    if(!s)
        return 0;

    const patterns = {

        absence:[
            /absence/gi,
            /absente/gi,
            /cong[ée]/gi,
            /jour\s+ch[oô]me/gi,
            /maladie/gi,
            /maternit[ée]/gi,
            /garde\s+d['’]?\s*enfant/gi
        ],

        formation:[
            /formation/gi
        ],

        suivi:[
            /perm(?:ission)?\s*suivi/gi,
            /perm\.?\s*accomp\.?/gi,
            /suivi/gi
        ],

        teletravail:[
            /t[ée]l[ée]travail/gi
        ],

        tlt:[
            /\btlt\b/gi
        ],

        rtt:[
            /\brtt\b/gi
        ],

        ap:[
            /^accueil$/gi,
            /\bap\s*matin\b/gi,
            /\baccueil\s+(?:physique|matin)\b/gi,
            /\bap1\b/gi
        ],

        ap2:[
            /^physique\s*2$/gi,
            /\bap\s*2\b/gi,
            /\bap\s*apr[eè]s[\s-]*midi\b/gi,
            /\bap2\b/gi
        ],

        urg:[
            /\burg(?:ence)?\.?\b/gi,
            /\burgent(?:e)?\b/gi
        ],

        renf:[
            /\brenf(?:ort)?\.?\b/gi
        ],

        pasdispo:[
            /pas\s+dispo(?:nible)?/gi,
            /indispo(?:nible)?/gi
        ],

        autre:[
            /\bautre\b/gi
        ]
    };

    const list = patterns[type];

    if(!list)
        return typeOf(s) === type ? 1 : 0;

    let total = 0;

    list.forEach(regex => {

        const matches = s.match(regex);

        if(matches)
            total += matches.length;
    });

    return total;
}
function parseDate(value){

    if(
        value instanceof Date &&
        !isNaN(value)
    )
        return new Date(value);

    if(
        value &&
        typeof value === 'object'
    ){

        if(value.result instanceof Date)
            return new Date(value.result);

        if(value.text)
            return parseDate(value.text);
    }

    const s = cleanText(value);

    if(!s)
        return null;

    let m = s.match(
        /^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})$/
    );

    if(m){

        let d = +m[1];
        let mo = +m[2];
        let y = +m[3];

        if(y < 100)
            y += 2000;

        const dt =
            new Date(y, mo - 1, d);

        if(
            dt.getFullYear() === y &&
            dt.getMonth() === mo - 1 &&
            dt.getDate() === d
        )
            return dt;
    }

    if(
        /^\d{4}-\d{2}-\d{2}$/.test(s)
    ){

        const dt =
            new Date(s + 'T00:00:00');

        return isNaN(dt)
            ? null
            : dt;
    }

    const dt = new Date(s);

    return isNaN(dt)
        ? null
        : dt;
}
function excelCellText(cell){

    const v = cell.value;

    if(v == null)
        return '';

    if(v instanceof Date)
        return v.toLocaleDateString('fr-FR');

    if(typeof v === 'object'){

        if(v.text !== undefined)
            return cleanText(v.text);

        if(v.richText)
            return cleanText(
                v.richText
                    .map(x => x.text || '')
                    .join('')
            );

        if(v.result !== undefined)
            return cleanText(v.result);

        if(v.formula !== undefined)
            return v.result === undefined
                ? ''
                : cleanText(v.result);
    }

    return cleanText(v);
}

function excelFormulaText(cell){
    const value = cell?.value;
    return value && typeof value === 'object' && value.formula !== undefined
        ? '=' + value.formula
        : excelCellText(cell);
}

function excelFormulaResult(cell, stack = new Set()){
    const value = cell?.value;
    if(!value || typeof value !== 'object' || value.formula === undefined)
        return excelCellText(cell);

    const key = cell.address;
    if(stack.has(key)) return '#CIRC!';
    stack.add(key);

    let expression = String(value.formula).replace(/;/g, ',');
    const readRef = reference => {
        const referenced = activeWorksheet?.getCell(reference);
        if(!referenced) return 0;
        const raw = referenced.value;
        if(raw && typeof raw === 'object' && raw.formula !== undefined)
            return Number(excelFormulaResult(referenced, new Set(stack))) || 0;
        const number = Number(String(excelCellText(referenced)).replace(',', '.'));
        return Number.isFinite(number) ? number : 0;
    };
    const readRange = range => {
        const parts = range.split(':');
        if(parts.length !== 2) return [readRef(range)];
        const start = activeWorksheet.getCell(parts[0]);
        const end = activeWorksheet.getCell(parts[1]);
        const values = [];
        for(let row = start.row; row <= end.row; row++){
            for(let column = start.col; column <= end.col; column++){
                values.push(readRef(activeWorksheet.getCell(row, column).address));
            }
        }
        return values;
    };
    const readRangeTexts = range => {
        const parts = range.split(':');
        if(parts.length !== 2) return [excelCellText(activeWorksheet.getCell(range))];

        const start = activeWorksheet.getCell(parts[0]);
        const end = activeWorksheet.getCell(parts[1]);
        const values = [];
        for(let row = start.row; row <= end.row; row++){
            for(let column = start.col; column <= end.col; column++){
                values.push(excelCellText(activeWorksheet.getCell(row, column)));
            }
        }
        return values;
    };

    const functions = {
        SUM: values => values.reduce((total, value) => total + value, 0),
        AVERAGE: values => values.length ? values.reduce((total, value) => total + value, 0) / values.length : 0,
        COUNT: values => values.filter(value => Number.isFinite(value)).length,
        MIN: values => values.length ? Math.min(...values) : 0,
        MAX: values => values.length ? Math.max(...values) : 0
    };

    expression = expression.replace(/(COUNTIF|NB\.SI)\(([^,;]+)[,;]\s*("[^"]*"|'[^']*'|[^,)]+)\)/gi, (_, __, range, criterion) => {
        const expected = cleanText(criterion.replace(/^['"]|['"]$/g, ''));
        const hasWildcard = expected.includes('*') || expected.includes('?');
        const normalizedText = text => cleanText(text)
            .toLowerCase()
            .replace(/[.!?]+$/g, '');
        const pattern = expected
            .replace(/[.+^${}()|[\]\\]/g, '\\$&')
            .replace(/\*/g, '.*')
            .replace(/\?/g, '.');
        const matcher = new RegExp(`^${pattern}$`, 'i');
        const values = readRangeTexts(range.trim());
        const count = values.filter(item => hasWildcard
            ? matcher.test(cleanText(item))
            : normalizedText(item) === normalizedText(expected)
        ).length;
        return String(count);
    });

    expression = expression.replace(/(SUM|AVERAGE|COUNT|MIN|MAX)\(([^)]+)\)/gi, (_, name, args) => {
        const values = args.split(',').flatMap(arg => {
            const item = arg.trim();
            return /^[A-Z]+\d+:[A-Z]+\d+$/i.test(item) ? readRange(item) : [readRef(item)];
        });
        return String(functions[name.toUpperCase()](values));
    });
    expression = expression.replace(/\b\$?([A-Z]{1,3})\$?(\d+)\b/gi, (_, column, row) =>
        String(readRef(column.toUpperCase() + row))
    );

    if(!/^[0-9+\-*/().\s]+$/.test(expression))
        return value.result !== undefined && value.result !== null
            ? cleanText(value.result)
            : '#VALEUR!';
    try{
        const result = Function(`"use strict"; return (${expression});`)();
        return Number.isFinite(result) ? String(result) : '#VALEUR!';
    }catch(error){
        return '#VALEUR!';
    }
}

function cellValueFromInput(raw, cell){
    const value = cleanText(raw);
    if(!value) return null;
    if(value.startsWith('=')){
        return {
            formula: value.slice(1),
            result: excelFormulaResult({value:{formula:value.slice(1)}, address:cell.address})
        };
    }
    return value;
}


function colorHex(c){

    if(!c)
        return '';

    if(c.argb)
        return '#' +
            String(c.argb)
                .slice(-6)
                .toUpperCase();

    if(c.rgb)
        return '#' +
            String(c.rgb)
                .replace(/^FF/i, '')
                .toUpperCase();

    return '';
}


function fillHex(cell){

    return cell?.fill?.type === 'pattern'
        ? colorHex(cell.fill.fgColor)
        : '';
}


function isYellow(cell){

    return [
        'FFFF00',
        'FACC15'
    ].includes(
        fillHex(cell)
            .replace('#', '')
            .toUpperCase()
    );
}


function isOrange(cell){

    return [
        'FFC000',
        'FB923C',
        'F8CBAD'
    ].includes(
        fillHex(cell)
            .replace('#', '')
            .toUpperCase()
    );
}


function cellIsExcelUnavailable(cell){

    return !!cell &&
        (
            isYellow(cell) ||
            isOrange(cell)
        );
}

function getWorksheetGrid(){

    if(!activeWorksheet)
        return [];

    const grid = [];

    for(
        let r = 1;
        r <= activeWorksheet.rowCount;
        r++
    ){

        const row = [];

        for(
            let c = 1;
            c <= activeWorksheet.columnCount;
            c++
        ){

            row.push(
                excelCellText(
                    activeWorksheet.getCell(r,c)
                )
            );
        }

        grid.push(row);
    }

    return grid;
}


function findDateColumns(grid){

    if(!grid.length)
        return [];

    let found = [];

    for(
        let r = 0;
        r < Math.min(grid.length, 12);
        r++
    ){

        const tmp = [];

        grid[r].forEach((v,c) => {

            const d = parseDate(v);

            if(d){

                tmp.push({
                    col:c,
                    date:d
                });
            }
        });

        if(tmp.length >= 2){

            found = tmp;
            break;
        }
    }

    const seen = new Set();

    return found
        .filter(
            x =>
                !seen.has(x.col) &&
                seen.add(x.col)
        )
        .sort(
            (a,b) =>
                a.date - b.date
        );
}

function splitDayValue(value){

    const raw = cleanText(value);

    if(!raw){

        return {
            morning:'',
            afternoon:''
        };
    }

    const parts =
        raw.split('/').map(cleanText);

    return parts.length === 2
        ? {
            morning:parts[0],
            afternoon:parts[1]
        }
        : {
            morning:raw,
            afternoon:''
        };
}


function formatSplitCellValue(a,b){

    a = cleanText(a);
    b = cleanText(b);

    return a && b
        ? a + ' / ' + b
        : a || b;
}


function renderCellContent(td,value){

    const raw = cleanText(value);

    const s = splitDayValue(raw);

    td.classList.remove(
        'split-day-cell'
    );

    if(
        s.morning &&
        s.afternoon
    ){

        td.classList.add(
            'split-day-cell'
        );

        td.innerHTML =

            `<div class="split-cell-part"
                data-type="${escapeHtml(
                    typeOf(s.morning)
                )}">
                ${escapeHtml(s.morning)}
            </div>` +

            `<div class="split-cell-part${automatedCells.has(`${+td.dataset.excelRow}:${+td.dataset.excelCol}`) ? ' automated-part' : ''}"
                data-type="${escapeHtml(
                    typeOf(s.afternoon)
                )}">
                ${escapeHtml(s.afternoon)}
            </div>`;

    }else{

        td.textContent = raw;
    }
}

function findWeekdayColumns(){
    if(!activeWorksheet) return [];

    const weekdays = new Set(['l', 'm', 'me', 'j', 'v', 's', 'd']);

    for(let r = 1; r <= Math.min(activeWorksheet.rowCount, 12); r++){
        const columns = [];

        for(let c = 1; c <= activeWorksheet.columnCount; c++){
            if(weekdays.has(norm(excelCellText(activeWorksheet.getCell(r,c))))){
                columns.push(c - 1);
            }
        }

        if(columns.length >= 5) return columns;
    }

    return [];
}

function cellAt(r,c){

    return document
        .getElementById('planningTable')
        ?.tBodies[0]
        .rows[r]
        ?.cells[c] || null;
}


function excelCellForUi(r,c){

    const td = cellAt(r,c);

    if(
        !td ||
        !activeWorksheet
    )
        return null;

    const er = +td.dataset.excelRow;
    const ec = +td.dataset.excelCol;

    return er && ec
        ? activeWorksheet.getCell(er,ec)
        : null;
}


function setCellValue(
    r,
    c,
    value,
    type='',
    automated = automationMode
){

    const td = cellAt(r,c);

    if(!td)
        return;

    const ec =
        excelCellForUi(r,c);

    td.dataset.type =
        type || typeOf(value);

    if(ec)
        ec.value = cellValueFromInput(value, ec);

    const displayedValue =
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? excelFormulaResult(ec)
            : value;

    renderCellContent(td, displayedValue);
    td.dataset.formula =
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? '=' + ec.value.formula
            : '';

    const key = `${ec?.row || r}:${ec?.col || c}`;

    if(automated && value){
        automatedCells.add(key);
        td.classList.add('automated-cell');
    }else if(!automated){
        automatedCells.delete(key);
        td.classList.remove('automated-cell');
    }

    td.classList.remove(
        'excel-absence-empty',
        'excel-formation-empty'
    );

    if(
        td.dataset.excelColor === 'yellow' &&
        !value
    )
        td.classList.add(
            'excel-absence-empty'
        );

    if(
        td.dataset.excelColor === 'orange' &&
        !value
    )
        td.classList.add(
            'excel-formation-empty'
        );

    scheduleLocalSave();
}

function renderDateHeader(){

    const table =
        document.getElementById(
            'planningTable'
        );

    if(!table)
        return;

    table.tHead.innerHTML = '';
    const dateRow = table.tHead.insertRow();
    dateRow.className = 'day-name-row';

    for(let c = 0; c < activeWorksheet.columnCount; c++){
        const th = document.createElement('th');
        th.textContent = excelColumnLabel(c + 1);
        th.className = 'excel-column-label';
        dateRow.appendChild(th);
    }

    const weekRow = table.tHead.insertRow();
    weekRow.className = 'week-info-row';

    const weekdayColumns = findWeekdayColumns();
    const columns = weekdayColumns.length
        ? weekdayColumns
        : dates.map(item => item.col);
    const firstDateColumn = columns[0] ?? 1;
    if(firstDateColumn > 0){
        const nameCell = document.createElement('th');
        nameCell.colSpan = firstDateColumn;
        nameCell.textContent = '';
        weekRow.appendChild(nameCell);
    }

    let previousEnd = firstDateColumn - 1;

    for(let index = 0; index < columns.length; index += 5){
        const firstColumn = columns[index];
        const lastColumn = columns[Math.min(index + 4, columns.length - 1)];

        if(firstColumn > previousEnd + 1){
            const gap = document.createElement('th');
            gap.colSpan = firstColumn - previousEnd - 1;
            weekRow.appendChild(gap);
        }

        const th = document.createElement('th');
        th.colSpan = lastColumn - firstColumn + 1;
        const knownDate = dates.find(item => item.col === firstColumn);
        const firstParity = knownDate ? getWeekParity(knownDate.date) : 'impaire';
        const parity = Math.floor(index / 5) % 2 === 0
            ? firstParity
            : firstParity === 'paire' ? 'impaire' : 'paire';
        th.textContent = `Semaine ${parity}`;
        th.classList.add('week-boundary');
        th.classList.add(
            parity === 'paire'
                ? 'week-paire'
                : 'week-impaire'
        );
        weekRow.appendChild(th);
        previousEnd = lastColumn;
    }

    if(previousEnd < activeWorksheet.columnCount - 1){
        const trailing = document.createElement('th');
        trailing.colSpan = activeWorksheet.columnCount - previousEnd - 1;
        weekRow.appendChild(trailing);
    }
}

function excelColumnLabel(columnNumber){
    let label = '';
    while(columnNumber > 0){
        const remainder = (columnNumber - 1) % 26;
        label = String.fromCharCode(65 + remainder) + label;
        columnNumber = Math.floor((columnNumber - 1) / 26);
    }
    return label;
}

function renderWorkbook(){

    if(!activeWorksheet)
        return;

    const grid =
        getWorksheetGrid();

    dates =
        findDateColumns(grid);

    const table =
        document.getElementById(
            'planningTable'
        );

    if(!table || !table.tHead || !table.tBodies[0])
        return;

    table.tHead.innerHTML = '';

    table.tBodies[0].innerHTML = '';
    grid.forEach((arr,r) => {
        if(r <= 1)
            return;

        const tr =
            table.tBodies[0].insertRow();

        tr.classList.toggle('neutralized', neutralized.has(r - 2));

        tr.dataset.excelRow =
            String(r + 1);

        arr.forEach((v,c) => {

            const td =
                tr.insertCell();

            td.dataset.excelRow =
                String(r + 1);

            td.dataset.excelCol =
                String(c + 1);

            const ec =
                activeWorksheet.getCell(
                    r + 1,
                    c + 1
                );

            /*
             * IMPORTANT : respecter les fusions EXISTANTES du fichier Excel.
             *
             * Une cellule fusionnée possède une cellule maître (master).
             * Les autres cellules de la fusion ne doivent jamais répéter
             * le texte de la cellule maître dans l'interface.
             *
             * On ne crée aucune fusion ici et on ne modifie pas le fichier Excel.
             */
            const isMergedCell = !!ec.isMerged;
            const isMergeMaster = !isMergedCell || !ec.master || ec.master.address === ec.address;

            let displayedValue = '';

            if(isMergeMaster){
                displayedValue =
                    ec.value && typeof ec.value === 'object' && ec.value.formula !== undefined
                        ? excelFormulaResult(ec)
                        : v;
            }

            renderCellContent(
                td,
                displayedValue
            );

            if(isMergedCell){
                td.classList.add('excel-merged-cell');
                td.dataset.mergeMaster = isMergeMaster ? 'true' : 'false';
                td.dataset.mergeAddress = ec.master?.address || ec.address;
            }

            td.dataset.formula =
                ec.value && typeof ec.value === 'object' && ec.value.formula !== undefined
                    ? '=' + ec.value.formula
                    : '';

            if(isYellow(ec)){

                td.dataset.excelColor =
                    'yellow';

                if(!v)
                    td.classList.add(
                        'excel-absence-empty'
                    );

            }else if(isOrange(ec)){

                td.dataset.excelColor =
                    'orange';

                if(!v)
                    td.classList.add(
                        'excel-formation-empty'
                    );
            }

            td.dataset.type =
                typeOf(v);

            const autoKey = `${r + 1}:${c + 1}`;
            if(automatedCells.has(autoKey)){
                td.classList.add('automated-cell');
            }

            if(c > 0){

                td.classList.add(
                    'editable-cell'
                );

                td.classList.toggle('locked-cell', locked);

                td.addEventListener(
                    'click',
                    () => {

                        if(
                            !locked &&
                            !excelMode
                        ){

                            openChoice(
                                td,
                                r - 2,
                                c
                            );
                        }
                    }
                );
            }
        });
    });


    /*
     * Largeurs
     */

    for(
        let c = 1;
        c <= activeWorksheet.columnCount;
        c++
    ){

        const w =
            activeWorksheet
                .getColumn(c)
                .width;

        if(w){

            document
                .querySelectorAll(
                    `#planningTable tr > *:nth-child(${c})`
                )
                .forEach(
                    x =>
                        x.style.minWidth =
                            Math.max(
                                58,
                                Math.round(
                                    w * 5.2
                                )
                            ) + 'px'
                );
        }
    }


    renderDateHeader();

    refresh();

    renderSheetTabs();

    if(excelMode)
        installExcelCells();

    document.getElementById(
        'meta'
    ).textContent =

        `${activeWorksheet.name} · ` +

        `${table.tBodies[0].rows.length} ligne(s) · ` +

        `${dates.length} date(s)`;

    checkDuplicateNames(false);
}

function getVisiblePeople(){

    const rows = [];

    Array.from(
        document.querySelectorAll(
            '#planningTable tbody tr'
        )
    ).forEach((tr,i) => {

        const name =
            cleanText(
                tr.cells[0]?.textContent
            );

        if(name){

            rows.push({
                row:i,
                name,
                tr
            });
        }
    });

    return rows;
}


function rowIsNeutralized(r){

    return neutralized.has(r);
}



/* =========================================================
   STATISTIQUES DU MOIS — VERSION SÛRE
   Les colonnes sont celles déjà présentes dans le fichier Excel.
   On ne touche jamais aux colonnes de dates ni aux saisies.
   ========================================================= */
function findMonthlyStatColumns(){
    const result = {urg:null, renf:null, ap:null, ap2:null, total:null};
    if(!activeWorksheet) return result;

    // Dans ton modèle, les intitulés des statistiques sont dans les 3 premières lignes.
    for(let c=1; c<=activeWorksheet.columnCount; c++){
        const texts=[];
        for(let r=1; r<=Math.min(3, activeWorksheet.rowCount); r++){
            const v=norm(excelCellText(activeWorksheet.getCell(r,c)));
            if(v) texts.push(v);
        }
        const exact=new Set(texts);
        if(result.urg===null && (exact.has('urgence') || exact.has('urgences') || exact.has('urg.'))) result.urg=c;
        if(result.renf===null && (exact.has('renfort') || exact.has('renf.'))) result.renf=c;
        if(result.ap===null && exact.has('ap')) result.ap=c;
        if(result.ap2===null && (exact.has('ap2') || exact.has('ap 2'))) result.ap2=c;
        if(result.total===null && (exact.has('total du mois') || exact.has('total mois'))) result.total=c;
    }
    return result;
}

function getMonthlyStatsForRow(rowNumber){
    const stats={urg:0,renf:0,ap:0,ap2:0,total:0};
    if(!activeWorksheet || !dates.length) return stats;

    dates.forEach(item=>{
        // findDateColumns() utilise des colonnes JS à partir de 0.
        const cell=activeWorksheet.getCell(rowNumber, item.col+1);
        const value=excelCellText(cell);
        stats.urg += countTypeInCell(value,'urg');
        stats.renf += countTypeInCell(value,'renf');
        stats.ap += countTypeInCell(value,'ap');
        stats.ap2 += countTypeInCell(value,'ap2');
    });
    stats.total=stats.urg+stats.renf+stats.ap+stats.ap2;
    return stats;
}

function updateMonthlyStats(){
    if(!activeWorksheet || !dates.length) return;
    const cols=findMonthlyStatColumns();
    if(Object.values(cols).every(v=>v===null)) return;

    for(let r=3; r<=activeWorksheet.rowCount; r++){
        const name=cleanText(excelCellText(activeWorksheet.getCell(r,1)));
        if(!name) continue;

        // Ne pas traiter les lignes de titre/statistiques générales.
        const n=norm(name);
        if(n.startsWith('stat du mois') || n==='total' || n.startsWith('total du mois')) continue;

        const s=getMonthlyStatsForRow(r);
        const values={urg:s.urg,renf:s.renf,ap:s.ap,ap2:s.ap2,total:s.total};

        for(const key of Object.keys(values)){
            const col=cols[key];
            if(col===null) continue;
            const cell=activeWorksheet.getCell(r,col);
            if(cell.isMerged && cell.master && cell.master.address!==cell.address) continue;
            cell.value=values[key];
            cell.alignment={...(cell.alignment||{}),horizontal:'center',vertical:'middle'};
            cell.font={...(cell.font||{}),bold:true};
        }
    }

    // Mise à jour immédiate de l'affichage, sans relancer renderWorkbook().
    document.querySelectorAll('#planningTable tbody tr').forEach(tr=>{
        const r=Number(tr.dataset.excelRow);
        if(!r) return;
        const s=getMonthlyStatsForRow(r);
        const values={urg:s.urg,renf:s.renf,ap:s.ap,ap2:s.ap2,total:s.total};
        for(const key of Object.keys(values)){
            const col=cols[key];
            if(col===null) continue;
            const td=tr.querySelector(`td[data-excel-col="${col}"]`);
            if(td){
                td.textContent=String(values[key]);
                td.dataset.type='';
                td.classList.add('monthly-stat-cell');
            }
        }
    });
}

function monthlyLoad(r){

    const tr =
        document.querySelectorAll(
            '#planningTable tbody tr'
        )[r];

    if(!tr)
        return 9999;

    return Array.from(
        tr.cells
    ).reduce(
        (n,td) =>
            n +
            countTypeInCell(
                td.textContent,
                'ap'
            ) +
            countTypeInCell(
                td.textContent,
                'ap2'
            ) +
            countTypeInCell(
                td.textContent,
                'urg'
            ) +
            countTypeInCell(
                td.textContent,
                'renf'
            ),
        0
    );
}


function formatDateShort(date){
    return date.toLocaleDateString('fr-FR', {
        weekday:'short', day:'2-digit', month:'2-digit'
    });
}

function updateDateNav(){
    const label = document.getElementById('dateNavLabel');
    if(!label) return;

    if(!dates.length){
        label.textContent = 'Aucune date';
        return;
    }

    const item = dates[Math.min(currentDay, dates.length - 1)];
    label.textContent = `${currentDay + 1}/${dates.length} · ${formatDateShort(item.date)}`;
}

function goToDay(index){
    if(!dates.length) return;

    currentDay = Math.max(0, Math.min(index, dates.length - 1));
    const item = dates[currentDay];
    const td = document.querySelector(`#planningTable td[data-excel-col="${item.col + 1}"]`);
    const container = document.querySelector('.table-container');

    if(td && container){
        const targetLeft = Math.max(0, td.offsetLeft - 190);
        container.scrollTo({left:targetLeft, behavior:'smooth'});
    }

    updateDateNav();
    refresh();
}

function previousDay(){
    goToDay(currentDay - 1);
}

function nextDay(){
    goToDay(currentDay + 1);
}

function autoMergeIdenticalCells(showAlert = true){
    if(!requireAdmin() || locked || !activeWorksheet) return 0;

    let merged = 0;

    for(let r = 3; r <= activeWorksheet.rowCount; r++){
        let start = 2;

        while(start <= activeWorksheet.columnCount){
            const first = activeWorksheet.getCell(r, start);
            const value = norm(excelCellText(first));
            let end = start;

            if(value){
                while(end < activeWorksheet.columnCount){
                    const next = activeWorksheet.getCell(r, end + 1);
                    if(norm(excelCellText(next)) !== value) break;
                    end++;
                }
            }

            if(value && end > start){
                const cells = [];
                for(let c = start; c <= end; c++) cells.push(activeWorksheet.getCell(r, c));
                if(cells.every(cell => !cell.isMerged)){
                    activeWorksheet.mergeCells(r, start, r, end);
                    merged++;
                }
            }

            start = end + 1;
        }
    }

    if(merged){
        renderWorkbook();
        scheduleLocalSave();
    }

    if(showAlert){
        alert(merged
            ? `✓ ${merged} fusion(s) automatique(s) créée(s).`
            : 'Aucune séquence de cellules identiques à fusionner.');
    }

    return merged;
}


function setTextSafe(id, value){
    const el = document.getElementById(id);
    if(el) el.textContent = value;
}

function setClassSafe(id, value){
    const el = document.getElementById(id);
    if(el) el.className = value;
}

function refresh(){

    updateDateNav();

    const col =
        dates.length
            ? dates[
                Math.min(
                    currentDay,
                    dates.length - 1
                )
            ].col
            : -1;

    let present = 0;
    let absence = 0;
    let formation = 0;
    let ap = 0;
    let ap2 = 0;
    let urg = 0;
    let renf = 0;

    const rows =
        document.querySelectorAll(
            '#planningTable tbody tr'
        );

    rows.forEach((tr,i) => {

        if(
            rowIsNeutralized(i) ||
            col < 0
        )
            return;

        const td = tr.cells[col];

        if(!td)
            return;

        const ec =
            excelCellForUi(i,col);

        const value =
            cleanText(
                td.textContent
            );

        if(
            cellIsExcelUnavailable(ec) &&
            !value
        ){

            if(isYellow(ec))
                absence++;

            if(isOrange(ec))
                formation++;

            return;
        }

        absence +=
            countTypeInCell(
                value,
                'absence'
            );

        formation +=
            countTypeInCell(
                value,
                'formation'
            );

        ap +=
            countTypeInCell(
                value,
                'ap'
            );

        ap2 +=
            countTypeInCell(
                value,
                'ap2'
            );

        urg +=
            countTypeInCell(
                value,
                'urg'
            );

        renf +=
            countTypeInCell(
                value,
                'renf'
            );

        if(
            value &&
            ![
                'absence',
                'formation',
                'pasdispo',
                'autre',
                'tlt',
                'rtt'
            ].includes(
                typeOf(value)
            )
        )
            present++;
    });

    setTextSafe('present', present);

    setTextSafe('abs', absence);

    setTextSafe('form', formation);

    setTextSafe('apTotal', ap);

    setTextSafe('ap2Total', ap2);

    setTextSafe('urgTotal', urg);

    setTextSafe('renfTotal', renf);

    const ok =
        present >= DEMI_EFFECTIF;

    const box =
        document.getElementById(
            'effectifBox'
        );

    if(box){
        box.className =
            ok
                ? 'ok'
                : 'bad';
    }

    setTextSafe(
        'effectif',
        ok
            ? 'Assez de présence'
            : 'ALERTE pas assez d’agent(s)'
    );

    let globalAbsence = 0;
    let globalFormation = 0;
    let globalAp = 0;
    let globalAp2 = 0;
    let globalUrg = 0;
    let globalRenf = 0;
    let globalTotal = 0;

    rows.forEach((tr,i) => {
        if(rowIsNeutralized(i)) return;
        Array.from(tr.cells).forEach(td => {
            const v = cleanText(td.textContent);
            const ec = excelCellForUi(i, +td.dataset.excelCol);
            if(!v && ec && isYellow(ec)) globalAbsence++;
            if(!v && ec && isOrange(ec)) globalFormation++;
            globalAbsence += countTypeInCell(v, 'absence');
            globalFormation += countTypeInCell(v, 'formation');
            globalAp += countTypeInCell(v, 'ap');
            globalAp2 += countTypeInCell(v, 'ap2');
            globalUrg += countTypeInCell(v, 'urg');
            globalRenf += countTypeInCell(v, 'renf');
        });
    });
    globalTotal = globalAbsence + globalFormation + globalAp + globalAp2 + globalUrg + globalRenf;

    setTextSafe('globalTotal', globalTotal);

    const alerts = document.getElementById('alerts');
    if(alerts) alerts.innerHTML =

        col < 0
            ? ''
            : (ok
                ? `<div class="alert success">
                    ✓ Demi-effectif respecté :
                    ${present} ASS présentes.
                   </div>`
                : `<div class="alert danger">
                    ⚠️ Demi-effectif non atteint :
                    ${present} ASS présente(s).
                    Minimum requis :
                    ${DEMI_EFFECTIF}.
                   </div>`)
}
function openChoice(td,r,c){

    if(
        locked ||
        excelMode ||
        c === 0
    )
        return;

    selectedCell = {
        td,
        rowIndex:r,
        columnIndex:c
    };

    const ec =
        excelCellForUi(r,c);

    document.getElementById(
        'cellNotice'
    ).textContent =

        isYellow(ec)

            ? '🟨 Cellule jaune Excel : absence/congé.'

            : isOrange(ec)

                ? '🟧 Cellule orange Excel : formation.'

                : 'La couleur Excel existante est conservée.';

    const box =
        document.getElementById(
            'choices'
        );

    const customValue = document.getElementById('customCellValue');
    if(customValue){
        customValue.value = cleanText(td.textContent);
    }

    box.innerHTML = '';

    const split =
        splitDayValue(
            td.textContent
        );


    function make(label,saved){

        const wrap =
            document.createElement('div');

        wrap.style.cssText =
            'display:grid;gap:6px;margin-bottom:10px';

        const title =
            document.createElement('strong');

        title.textContent = label;

        title.style.cssText =
            'font-size:12px;color:#1e3a8a';

        const select =
            document.createElement('select');

        activities.forEach(
            ([lab,val]) => {

                const o =
                    document.createElement('option');

                o.value = val;

                o.textContent =
                    lab || 'Effacer';

                o.selected =
                    val === saved;

                select.appendChild(o);
            }
        );

        wrap.append(
            title,
            select
        );

        return {
            wrap,
            select
        };
    }


    const m =
        make(
            'Matin',
            typeOf(split.morning)
        );

    const a =
        make(
            'Après-midi',
            typeOf(split.afternoon)
        );

    box.append(
        m.wrap,
        a.wrap
    );


    const btn =
        document.createElement('button');

    btn.className = 'primary';

    btn.textContent = 'Valider';

    btn.style.width = '100%';

    btn.onclick = () => {

        const freeValue = cleanText(customValue?.value || '');
        const selectedValue = formatSplitCellValue(
            activityLabel(m.select.value),
            activityLabel(a.select.value)
        );

        setCellValue(
            r,
            c,
            freeValue !== cleanText(td.textContent)
                ? freeValue
                : selectedValue
        );

        document.getElementById(
            'modal'
        ).style.display = 'none';

        selectedCell = null;

        refresh();
    };

    box.appendChild(btn);

    document.getElementById(
        'modal'
    ).style.display = 'flex';

    if(customValue){
        customValue.focus();
        customValue.select();
    }
}

function installExcelCells(){

    document
        .querySelectorAll(
            '#planningTable tbody td.editable-cell'
        )
        .forEach(td => {

            if(td.dataset.excelEvents)
                return;

            td.dataset.excelEvents = '1';

            td.tabIndex = 0;

            td.addEventListener(
                'click',
                excelSelectCell
            );

            td.addEventListener(
                'mousedown',
                excelStartFill
            );

            td.addEventListener(
                'dblclick',
                excelStartEdit
            );

            td.addEventListener(
                'keydown',
                excelKeyDown
            );

            td.addEventListener(
                'blur',
                () => {

                    if(
                        td.contentEditable ===
                        'true'
                    )
                        excelFinishEdit(td);
                }
            );
        });
}


function toggleExcelMode(){

    excelMode = !excelMode;

    document.body.classList.toggle(
        'excel-mode',
        excelMode
    );

    const btn =
        document.getElementById('excelModeBtn');

    if(btn){
        btn.textContent =
            excelMode
                ? 'Mode Planning'
                : 'Mode Excel';
    }

    if(excelMode){
        installExcelCells();
    }else{
        document
            .querySelectorAll('.excel-selected')
            .forEach(x =>
                x.classList.remove('excel-selected')
            );

        selectedExcelCell = null;
        clearMergeSelection();
    }

    updateMergeButtons();
    updateExcelMiniBar(selectedExcelCell);
}

function excelStartFill(e){
    if(!excelMode || locked || !selectedExcelCell) return;

    const rect = e.currentTarget.getBoundingClientRect();
    const onHandle =
        e.clientX >= rect.right - 10 &&
        e.clientY >= rect.bottom - 10;

    if(!onHandle) return;

    e.preventDefault();
    e.stopPropagation();
    fillSourceCell = selectedExcelCell;
    fillTargetCell = selectedExcelCell;
    fillingCells = true;
}

function shiftFormulaReferences(formula, rowDelta, columnDelta){
    return String(formula).replace(/(\$?)([A-Z]{1,3})(\$?)(\d+)/gi, (_, columnLock, column, rowLock, row) => {
        let columnNumber = column.split('').reduce(
            (total, character) => total * 26 + character.toUpperCase().charCodeAt(0) - 64,
            0
        );
        let rowNumber = Number(row);

        if(!columnLock) columnNumber += columnDelta;
        if(!rowLock) rowNumber += rowDelta;
        if(columnNumber < 1 || rowNumber < 1) return _;

        let nextColumn = '';
        while(columnNumber > 0){
            const remainder = (columnNumber - 1) % 26;
            nextColumn = String.fromCharCode(65 + remainder) + nextColumn;
            columnNumber = Math.floor((columnNumber - 1) / 26);
        }

        return `${columnLock}${nextColumn}${rowLock}${rowNumber}`;
    });
}

function clearFillPreview(){
    document.querySelectorAll('.excel-fill-target').forEach(cell =>
        cell.classList.remove('excel-fill-target')
    );
}

function fillSelectedCells(){
    if(!fillSourceCell || !fillTargetCell || !activeWorksheet) return;

    const sourceRow = Number(fillSourceCell.dataset.excelRow);
    const sourceColumn = Number(fillSourceCell.dataset.excelCol);
    const targetRow = Number(fillTargetCell.dataset.excelRow);
    const targetColumn = Number(fillTargetCell.dataset.excelCol);
    const source = activeWorksheet.getCell(sourceRow, sourceColumn);
    const sourceValue = source.value;
    if(sourceValue == null) return;

    const minRow = Math.min(sourceRow, targetRow);
    const maxRow = Math.max(sourceRow, targetRow);
    const minColumn = Math.min(sourceColumn, targetColumn);
    const maxColumn = Math.max(sourceColumn, targetColumn);

    for(let row = minRow; row <= maxRow; row++){
        for(let column = minColumn; column <= maxColumn; column++){
            if(row === sourceRow && column === sourceColumn) continue;

            const value = sourceValue && typeof sourceValue === 'object' && sourceValue.formula !== undefined
                ? '=' + shiftFormulaReferences(sourceValue.formula, row - sourceRow, column - sourceColumn)
                : excelFormulaText(source);
            const target = activeWorksheet.getCell(row, column);
            target.value = cellValueFromInput(value, target);
        }
    }

    clearFillPreview();
    renderWorkbook();
    scheduleLocalSave();
}

document.addEventListener('mousemove', event => {
    if(!fillingCells || !fillSourceCell) return;

    const target = document
        .elementFromPoint(event.clientX, event.clientY)
        ?.closest('td.editable-cell');

    if(!target || target.cellIndex === 0) return;

    fillTargetCell = target;
    clearFillPreview();

    const sourceRow = Number(fillSourceCell.dataset.excelRow);
    const sourceColumn = Number(fillSourceCell.dataset.excelCol);
    const targetRow = Number(target.dataset.excelRow);
    const targetColumn = Number(target.dataset.excelCol);

    for(let row = Math.min(sourceRow, targetRow); row <= Math.max(sourceRow, targetRow); row++){
        for(let column = Math.min(sourceColumn, targetColumn); column <= Math.max(sourceColumn, targetColumn); column++){
            document.querySelector(
                `#planningTable td[data-excel-row="${row}"][data-excel-col="${column}"]`
            )?.classList.add('excel-fill-target');
        }
    }
});

document.addEventListener('mouseup', () => {
    if(!fillingCells) return;
    fillingCells = false;
    fillSelectedCells();
    fillSourceCell = null;
    fillTargetCell = null;
});


function excelSelectCell(e){

    if(
        !excelMode ||
        locked ||
        e.currentTarget.cellIndex === 0
    )
        return;

    const td =
        e.currentTarget;

    if(
        e.shiftKey &&
        selectedExcelCell
    ){

        mergeStartCell =
            selectedExcelCell;

        mergeEndCell = td;

        highlightMergeRange(
            mergeStartCell,
            mergeEndCell
        );

        updateMergeButtons();

        return;
    }

    clearMergeSelection();

    document
        .querySelectorAll(
            '.excel-selected'
        )
        .forEach(
            x =>
                x.classList.remove(
                    'excel-selected'
                )
        );

    selectedExcelCell = td;

    td.classList.add(
        'excel-selected'
    );

    document
        .querySelectorAll('.excel-fill-source')
        .forEach(cell => cell.classList.remove('excel-fill-source'));
    td.classList.add('excel-fill-source');

    updateExcelMiniBar(td);
    updateMergeButtons();
}


function excelStartEdit(e){

    if(
        !excelMode ||
        locked
    )
        return;

    const td =
        e.currentTarget;

    if(td.cellIndex === 0)
        return;

    const ec = excelCellForUi(
        td.parentElement.rowIndex - 2,
        td.cellIndex
    );

    if(ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined)
        td.textContent = '=' + ec.value.formula;

    td.contentEditable = 'true';

    td.classList.add(
        'excel-editing',
        'excel-selected'
    );

    selectedExcelCell = td;

    td.focus();

    const range =
        document.createRange();

    range.selectNodeContents(td);

    range.collapse(false);

    const s =
        window.getSelection();

    s.removeAllRanges();

    s.addRange(range);
}


function excelFinishEdit(td){

    if(
        !td ||
        td.contentEditable !== 'true'
    )
        return;

    td.contentEditable = 'false';

    td.classList.remove(
        'excel-editing'
    );

    const r =
        td.parentElement.rowIndex - 2;

    const c =
        td.cellIndex;

    const v = cleanText(td.textContent);

    const ec =
        excelCellForUi(r,c);

    if(ec)
        ec.value = cellValueFromInput(v, ec);

    renderCellContent(
        td,
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? excelFormulaResult(ec)
            : v
    );

    td.dataset.formula =
        ec?.value && typeof ec.value === 'object' && ec.value.formula !== undefined
            ? '=' + ec.value.formula
            : '';

    td.dataset.type =
        typeOf(v);

    td.classList.remove(
        'excel-absence-empty',
        'excel-formation-empty'
    );

    if(
        td.dataset.excelColor === 'yellow' &&
        !v
    )
        td.classList.add(
            'excel-absence-empty'
        );

    if(
        td.dataset.excelColor === 'orange' &&
        !v
    )
        td.classList.add(
            'excel-formation-empty'
        );

    refresh();
    updateExcelMiniBar(td);
    scheduleLocalSave();
}


function excelFocus(td){

    if(
        !td ||
        td.cellIndex === 0
    )
        return;

    document
        .querySelectorAll(
            '.excel-selected'
        )
        .forEach(
            x =>
                x.classList.remove(
                    'excel-selected'
                )
        );

    selectedExcelCell = td;

    td.classList.add(
        'excel-selected'
    );

    td.focus();
}


function excelKeyDown(e){

    if(
        !excelMode ||
        locked
    )
        return;

    const td =
        e.currentTarget;

    const tr =
        td.parentElement;

    const tbody =
        tr.parentElement;

    const r =
        tr.rowIndex - 2;

    const c =
        td.cellIndex;

    let next = null;


    if(e.key === 'Enter'){

        e.preventDefault();

        excelFinishEdit(td);

        next =
            tbody.rows[r + 1]
                ?.cells[c];

    }else if(e.key === 'Tab'){

        e.preventDefault();

        excelFinishEdit(td);

        next =

            e.shiftKey

                ? tr.cells[c - 1]

                : tr.cells[c + 1] ||
                  tbody.rows[r + 1]
                      ?.cells[1];

    }else if(e.key === 'ArrowLeft'){

        if(
            td.contentEditable ===
            'true'
        )
            return;

        e.preventDefault();

        next =
            tr.cells[c - 1];

    }else if(e.key === 'ArrowRight'){

        if(
            td.contentEditable ===
            'true'
        )
            return;

        e.preventDefault();

        next =
            tr.cells[c + 1];

    }else if(e.key === 'ArrowUp'){

        e.preventDefault();

        excelFinishEdit(td);

        next =
            tbody.rows[r - 1]
                ?.cells[c];

    }else if(e.key === 'ArrowDown'){

        e.preventDefault();

        excelFinishEdit(td);

        next =
            tbody.rows[r + 1]
                ?.cells[c];

    }else if(e.key === 'Escape'){

        e.preventDefault();

        td.contentEditable = 'false';

        td.classList.remove(
            'excel-editing'
        );

        return;

    }else if(
        (
            e.key === 'Delete' ||
            e.key === 'Backspace'
        ) &&
        td.contentEditable !== 'true'
    ){

        e.preventDefault();

        setCellValue(
            r,
            c,
            ''
        );

        refresh();

        return;
    }

    if(
        next &&
        next.cellIndex !== 0
    )
        excelFocus(next);
}

document.addEventListener(
    'copy',
    e => {

        if(
            excelMode &&
            selectedExcelCell &&
            selectedExcelCell.contentEditable !==
                'true'
        ){

            e.clipboardData.setData(
                'text/plain',
                selectedExcelCell.dataset.formula || selectedExcelCell.textContent
            );

            e.preventDefault();
        }
    }
);


document.addEventListener(
    'paste',
    e => {

        if(
            !excelMode ||
            !selectedExcelCell ||
            locked ||
            selectedExcelCell.contentEditable ===
                'true'
        )
            return;

        e.preventDefault();

        const rows =
            e.clipboardData
                .getData('text/plain')
                .replace(/\r/g,'')
                .split('\n');

        const sr =
            selectedExcelCell
                .parentElement
                .rowIndex - 2;

        const sc =
            selectedExcelCell.cellIndex;

        const tbody =
            document.querySelector(
                '#planningTable tbody'
            );

        rows.forEach(
            (line,r) => {

                if(
                    line === '' &&
                    r === rows.length - 1
                )
                    return;

                line
                    .split('\t')
                    .forEach(
                        (v,c) => {

                            const rr =
                                sr + r;

                            const cc =
                                sc + c;

                            if(
                                tbody.rows[rr]
                                    ?.cells[cc] &&
                                cc !== 0
                            ){

                                setCellValue(
                                    rr,
                                    cc,
                                    cleanText(v)
                                );
                            }
                        }
                    );
            }
        );

        refresh();
    }
);


document.addEventListener(
    'keydown',
    e => {

        if(
            (e.ctrlKey || e.metaKey) &&
            e.key.toLowerCase() === 's'
        ){

            e.preventDefault();

            if(selectedExcelCell?.contentEditable === 'true'){
                excelFinishEdit(selectedExcelCell);
            }

            saveBrowserDraft();
        }
    }
);


function highlightMergeRange(a,b){

    clearMergeHighlight();

    const s = {
        r:a.parentElement.rowIndex - 2,
        c:a.cellIndex
    };

    const e = {
        r:b.parentElement.rowIndex - 2,
        c:b.cellIndex
    };

    const minR =
        Math.min(s.r,e.r);

    const maxR =
        Math.max(s.r,e.r);

    const minC =
        Math.min(s.c,e.c);

    const maxC =
        Math.max(s.c,e.c);

    const tbody =
        document.querySelector(
            '#planningTable tbody'
        );

    for(
        let r = minR;
        r <= maxR;
        r++
    ){

        for(
            let c = minC;
            c <= maxC;
            c++
        ){

            tbody.rows[r]
                ?.cells[c]
                ?.classList.add(
                    'excel-range-selected'
                );
        }
    }

    a.classList.add(
        'excel-merge-start'
    );
}


function clearMergeHighlight(){

    document
        .querySelectorAll(
            '.excel-range-selected,' +
            '.excel-merge-start'
        )
        .forEach(
            x =>
                x.classList.remove(
                    'excel-range-selected',
                    'excel-merge-start'
                )
        );
}


function clearMergeSelection(){

    mergeStartCell = null;

    mergeEndCell = null;

    clearMergeHighlight();

    updateMergeButtons();
}


function getCellCoordinates(td){

    return td
        ? {
            row:
                td.parentElement.rowIndex - 2,
            col:
                td.cellIndex
        }
        : null;
}


function updateMergeButtons(){

    const m =
        document.getElementById(
            'mergeBtn'
        );

    const u =
        document.getElementById(
            'unmergeBtn'
        );

    if(m){

        m.style.display =
            window.IS_ADMIN &&
            excelMode
                ? 'inline-flex'
                : 'none';

        m.disabled =
            !mergeStartCell ||
            !mergeEndCell;
    }

    if(u){

        u.style.display =
            window.IS_ADMIN &&
            excelMode
                ? 'inline-flex'
                : 'none';
    }
}


function columnLetterToNumber(letter){

    let n = 0;

    for(
        const char of String(letter)
            .toUpperCase()
    ){

        n =
            n * 26 +
            (
                char.charCodeAt(0) -
                64
            );
    }

    return n;
}





function mergeSelectedCells(){

    if(
        !requireAdmin() ||
        !excelMode ||
        locked ||
        !mergeStartCell ||
        !mergeEndCell
    ){

        return alert(
            'Sélectionne une première cellule puis fais Shift + clic sur la dernière.'
        );
    }

    const s =
        getCellCoordinates(
            mergeStartCell
        );

    const e =
        getCellCoordinates(
            mergeEndCell
        );

    if(!s || !e)
        return alert(
            'Sélection invalide.'
        );

    if(
        Math.min(
            s.col,
            e.col
        ) === 0
    ){

        return alert(
            'La colonne Nom ne peut pas être fusionnée.'
        );
    }

    const minRow =
        Math.min(s.row,e.row);

    const maxRow =
        Math.max(s.row,e.row);

    const minCol =
        Math.min(s.col,e.col);

    const maxCol =
        Math.max(s.col,e.col);

    const table =
        document.getElementById(
            'planningTable'
        );

    const firstRow =
        table.tBodies[0]
            .rows[minRow];

    const lastRow =
        table.tBodies[0]
            .rows[maxRow];

    const a =
        firstRow?.cells[minCol];

    const b =
        lastRow?.cells[maxCol];

    if(!a || !b)
        return alert(
            'Zone de fusion invalide.'
        );

    const er1 =
        +a.dataset.excelRow;

    const ec1 =
        +a.dataset.excelCol;

    const er2 =
        +b.dataset.excelRow;

    const ec2 =
        +b.dataset.excelCol;

    if(
        !er1 ||
        !ec1 ||
        !er2 ||
        !ec2
    )
        return alert(
            'Impossible de déterminer les coordonnées Excel.'
        );

    for(
        let r = er1;
        r <= er2;
        r++
    ){

        for(
            let c = ec1;
            c <= ec2;
            c++
        ){

            const cell =
                activeWorksheet.getCell(
                    r,c
                );

            if(cell.isMerged){

                clearMergeSelection();

                return alert(
                    'Impossible : une partie de la sélection est déjà fusionnée.'
                );
            }
        }
    }

    try{

        const cell =
            activeWorksheet.getCell(
                er1,
                ec1
            );

        const value =
            excelCellText(cell);

        activeWorksheet.mergeCells(
            er1,
            ec1,
            er2,
            ec2
        );

        activeWorksheet.getCell(
            er1,
            ec1
        ).value =
            value || null;

        clearMergeSelection();

        renderWorkbook();
        updateMonthlyStats();

    }catch(err){

        console.error(err);

        alert(
            'Impossible de fusionner : ' +
            (err?.message || err)
        );
    }
}


function unmergeSelectedCell(){

    if(
        !requireAdmin() ||
        !excelMode ||
        locked ||
        !selectedExcelCell
    ){

        return alert(
            'Sélectionne une cellule appartenant à une fusion.'
        );
    }

    const er =
        +selectedExcelCell.dataset.excelRow;

    const ec =
        +selectedExcelCell.dataset.excelCol;

    if(!er || !ec)
        return alert(
            'Cellule invalide.'
        );

    try{

        const cell =
            activeWorksheet.getCell(
                er,
                ec
            );

        if(!cell.isMerged)
            return alert(
                'Cette cellule ne fait pas partie d’une fusion.'
            );

        let foundRange = null;

        for(
            const range of
                activeWorksheet.model.merges || []
        ){

            const match =
                String(range).match(
                    /^([A-Z]+)(\d+):([A-Z]+)(\d+)$/i
                );

            if(!match)
                continue;

            const r1 =
                Number(match[2]);

            const c1 =
                columnLetterToNumber(
                    match[1]
                );

            const r2 =
                Number(match[4]);

            const c2 =
                columnLetterToNumber(
                    match[3]
                );

            if(
                er >= r1 &&
                er <= r2 &&
                ec >= c1 &&
                ec <= c2
            ){

                foundRange = {
                    startRow:r1,
                    startCol:c1,
                    endRow:r2,
                    endCol:c2
                };

                break;
            }
        }

        if(!foundRange)
            return alert(
                'Fusion introuvable.'
            );

        activeWorksheet.unMergeCells(
            foundRange.startRow,
            foundRange.startCol,
            foundRange.endRow,
            foundRange.endCol
        );

        clearMergeSelection();

        selectedExcelCell = null;

        renderWorkbook();

    }catch(err){

        console.error(err);

        alert(
            'Impossible de séparer cette fusion : ' +
            (err?.message || err)
        );
    }
}


function getCellRaw(rowIndex, colIndex){
    const td = cellAt(rowIndex, colIndex);
    return td ? cleanText(td.textContent) : '';
}

function canAssign(rowIndex, colIndex){
    const td = cellAt(rowIndex, colIndex);
    const ec = excelCellForUi(rowIndex, colIndex);
    return !!td && !rowIsNeutralized(rowIndex) &&
        !cellIsExcelUnavailable(ec) && !getCellRaw(rowIndex, colIndex);
}

function getDayKey(date){
    return date.getDay();
}

function detectFixedRules(people){
    const rules = new Map();

    const dateDiffDays = (a,b) =>
        Math.round((a.getTime() - b.getTime()) / 86400000);

    const detectCadence = (arr, preferredCadence = null) => {
        if(!arr.length) return null;
        if(arr.length === 1) return preferredCadence;

        const sorted = [...arr].sort((a,b) => a-b);
        const diffs = [];

        for(let i=1; i<sorted.length; i++){
            const d = Math.abs(dateDiffDays(sorted[i], sorted[i-1]));
            if(d === 7 || d === 14) diffs.push(d);
        }

        if(!diffs.length) return preferredCadence;

        const seven = diffs.filter(d => d === 7).length;
        const fourteen = diffs.filter(d => d === 14).length;
        return seven >= fourteen ? 7 : 14;
    };

    people.forEach(p => {
        const suiviDays = new Set();
        const tltDates = [];
        const rttDates = [];
        const missionPrefs = {
            ap: new Map(),
            ap2: new Map(),
            urg: new Map(),
            renf: new Map()
        };

        dates.forEach(item => {
            const value = getCellRaw(p.row, item.col);
            const type = typeOf(value);

            if(type === 'suivi') suiviDays.add(getDayKey(item.date));
            if(type === 'tlt') tltDates.push(item.date);
            if(type === 'rtt') rttDates.push(item.date);

            if(missionPrefs[type]){
                const parity = getWeekParity(item.date);
                const key = `${getDayKey(item.date)}-${parity}`;
                missionPrefs[type].set(
                    key,
                    (missionPrefs[type].get(key) || 0) + 1
                );
            }
        });

        const suiviDay = suiviDays.size === 1
            ? [...suiviDays][0]
            : null;

        rules.set(p.row, {
            suiviDay,
            // TLT = tous les 15 jours.
            tltCadence: detectCadence(tltDates, 14),
            // RTT = chaque semaine OU tous les 15 jours.
            rttCadence: detectCadence(rttDates, null),
            tltDates,
            rttDates,
            missionPrefs
        });
    });

    return rules;
}

function countPersonType(rowIndex, type){
    const tr = document.querySelectorAll('#planningTable tbody tr')[rowIndex];
    if(!tr) return 0;
    return Array.from(tr.cells).reduce(
        (n,td) => n + countTypeInCell(td.textContent, type),
        0
    );
}

/* =========================================================
   MOTEUR DE REPARTITION EQUITABLE
   ---------------------------------------------------------
   Priorites :
   1. Ne jamais ecraser une saisie Excel existante.
   2. Respecter absences/conges, formations, pas dispo, autre.
   3. Appliquer Perm suivi / TLT / RTT connus dans le fichier.
   4. AP matin + AP apres-midi (sauf mardi apres-midi).
   5. Une seule Urg. et un seul Renf. par jour.
   6. Ne jamais mettre AP/AP2 sur Perm suivi.
   7. Lisser chaque type ET la charge globale sur le mois.
   8. Verifier le demi-effectif de 6 chaque jour.
   ========================================================= */

function missionCount(row, type){
    return countPersonType(row, type);
}

function isUnavailableForPlanning(row, col){
    const td = cellAt(row, col);
    const ec = excelCellForUi(row, col);
    if(!td || rowIsNeutralized(row)) return true;
    if(cellIsExcelUnavailable(ec)) return true;

    const value = getCellRaw(row, col);
    const type = typeOf(value);

    return [
        'absence', 'formation', 'pasdispo', 'autre',
        'tlt', 'rtt', 'teletravail', 'suivi'
    ].includes(type);
}

function dayPresenceCount(col, people){
    let count = 0;

    people.forEach(p => {
        if(rowIsNeutralized(p.row)) return;

        const value = getCellRaw(p.row, col);
        const ec = excelCellForUi(p.row, col);

        // Jaune = absence/congé ; orange = formation.
        // Les deux ne comptent pas dans le demi-effectif.
        if(cellIsExcelUnavailable(ec) && !value) return;

        const type = typeOf(value);

        if([
            'absence',
            'formation',
            'pasdispo',
            'autre',
            'tlt',
            'rtt',
            'teletravail'
        ].includes(type)) return;

        // Une cellule vide ou une activité de travail compte comme présence.
        count++;
    });

    return count;
}

function getWeekParity(date){
    const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const jan1 = new Date(d.getFullYear(), 0, 1);
    const dayOfYear = Math.floor((d - jan1) / 86400000) + 1;
    const week = Math.ceil((dayOfYear + jan1.getDay()) / 7);
    return week % 2 === 0 ? 'paire' : 'impaire';
}

function buildPlanningLoads(people){
    const result = new Map();

    people.forEach(p => {
        result.set(p.row, {
            total: monthlyLoad(p.row),
            ap: missionCount(p.row, 'ap'),
            ap2: missionCount(p.row, 'ap2'),
            urg: missionCount(p.row, 'urg'),
            renf: missionCount(p.row, 'renf')
        });
    });

    return result;
}


function canReceiveVariableMission(row, col, type, assignedToday){
    if(!canAssign(row, col)) return false;
    if(isUnavailableForPlanning(row, col)) return false;

    // AP/AP2 interdits le jour du Perm suivi.
    if((type === 'ap' || type === 'ap2') &&
       typeOf(getCellRaw(row, col)) === 'suivi'){
        return false;
    }

    // Une seule mission variable par personne et par jour.
    const set = assignedToday.get(col);
    if(set && set.has(row)) return false;

    return true;
}

function candidateScore(person, item, type, loads, rules, assignedToday){
    const row = person.row;

    if(!canReceiveVariableMission(row, item.col, type, assignedToday)){
        return Infinity;
    }

    const l = loads.get(row) || {
        total:0, ap:0, ap2:0, urg:0, renf:0
    };

    const rule = rules.get(row);
    const typeLoad = Number(l[type] || 0);
    const totalLoad = Number(l.total || 0);

    // Equilibrage mensuel : la charge globale reste prioritaire.
    let score = totalLoad * 100 + typeLoad * 55;

    // Préférence apprise dans les données déjà renseignées :
    // même jour + même semaine paire/impaire.
    if(rule?.missionPrefs?.[type]){
        const key = `${getDayKey(item.date)}-${getWeekParity(item.date)}`;
        const pref = rule.missionPrefs[type].get(key) || 0;
        score -= Math.min(pref, 3) * 18;
    }

    // Une activité fixe dans la même journée augmente légèrement la charge.
    const existing = getCellRaw(row, item.col);
    if(existing) score += 35;

    // Evite les répartitions toujours identiques en cas d'égalité.
    score += row / 100000;

    return score;
}

function assignBalanced(people, item, type, label, loads, assignedToday, rules){
    const candidates = people
        .filter(p => !rowIsNeutralized(p.row))
        .filter(p => canReceiveVariableMission(
            p.row,
            item.col,
            type,
            assignedToday
        ))
        .sort((a,b) => {
            const sa = candidateScore(
                a, item, type, loads, rules, assignedToday
            );
            const sb = candidateScore(
                b, item, type, loads, rules, assignedToday
            );
            return sa - sb;
        });

    if(!candidates.length) return null;

    const chosen = candidates[0];

    setCellValue(
        chosen.row,
        item.col,
        label,
        type
    );

    const l = loads.get(chosen.row) || {
        total:0,
        ap:0,
        ap2:0,
        urg:0,
        renf:0
    };

    l.total++;
    l[type]++;
    loads.set(chosen.row, l);

    if(!assignedToday.has(item.col)){
        assignedToday.set(item.col, new Set());
    }

    assignedToday.get(item.col).add(chosen.row);

    return chosen;
}

function applyFixedRules(people, rules){
    let changed = 0;

    dates.forEach(item => {
        people.forEach(p => {
            if(!canAssign(p.row, item.col)) return;

            const rule = rules.get(p.row);
            if(!rule) return;

            let type = '';
            let label = '';

            // 1. Perm suivi : même jour chaque semaine.
            if(
                rule.suiviDay !== null &&
                getDayKey(item.date) === rule.suiviDay
            ){
                type = 'suivi';
                label = 'Perm suivi';
            }
            else {
                const matchesCadence = (knownDates, cadence) => {
                    if(!cadence || !knownDates.length) return false;

                    return knownDates.some(d =>
                        Math.abs(
                            Math.round((item.date - d) / 86400000)
                        ) % cadence === 0
                    );
                };

                // 2. TLT : tous les 15 jours.
                if(matchesCadence(rule.tltDates, rule.tltCadence)){
                    type = 'tlt';
                    label = 'TLT';
                }
                // 3. RTT : 7 ou 14 jours selon ce qui a été appris.
                else if(matchesCadence(rule.rttDates, rule.rttCadence)){
                    type = 'rtt';
                    label = 'RTT';
                }
            }

            if(type){
                setCellValue(
                    p.row,
                    item.col,
                    label,
                    type
                );
                changed++;
            }
        });
    });

    return changed;
}

function getDayAvailability(item, people){
    return people.filter(p =>
        canAssign(p.row, item.col) &&
        !isUnavailableForPlanning(p.row, item.col)
    ).length;
}

function checkHalfStaff(people){
    const lowDays = [];

    dates.forEach(item => {
        const present = dayPresenceCount(item.col, people);

        if(present < DEMI_EFFECTIF){
            lowDays.push({
                date:item.date,
                present,
                required:DEMI_EFFECTIF
            });
        }
    });

    return lowDays;
}

function showHalfStaffAlert(lowDays){
    const box = document.getElementById('alerts');
    if(!box) return;

    if(!lowDays.length){
        box.innerHTML = `
            <div class="alert success">
                ✓ Demi-effectif respecté : au moins ${DEMI_EFFECTIF} ASS présentes chaque jour.
            </div>`;
        return;
    }

    const details = lowDays.map(d =>
        `${formatDateShort(d.date)} : ${d.present}/${d.required}`
    ).join(' · ');

    box.innerHTML = `
        <div class="alert danger">
            ⚠️ Demi-effectif non atteint : ${details}
        </div>`;
}

function autoFill(){
    if(!requireAdmin() || locked) return;
    if(!dates.length) return alert('Aucune date détectée.');

    const people = getVisiblePeople()
        .filter(p => !rowIsNeutralized(p.row));

    if(!people.length){
        return alert('Aucune personne trouvée.');
    }

    // Les saisies existantes sont toujours prioritaires.
    const rules = detectFixedRules(people);
    const loads = buildPlanningLoads(people);
    const assignedToday = new Map();

    let changed = 0;
    let skipped = 0;

    automationMode = true;

    try {
        // -----------------------------------------------------
        // 1. RÈGLES FIXES
        // -----------------------------------------------------
        changed += applyFixedRules(people, rules);

        // -----------------------------------------------------
        // 2. MISSIONS VARIABLES
        // -----------------------------------------------------
        // Les journées les plus contraintes passent en premier.
        const orderedDates = [...dates].sort((a,b) =>
            getDayAvailability(a, people) -
            getDayAvailability(b, people)
        );

        orderedDates.forEach(item => {
            const missions = [
                ['ap', 'AP matin'],
                ...(item.date.getDay() !== 2
                    ? [['ap2', 'AP après-midi']]
                    : []),
                ['urg', 'Urg.'],
                ['renf', 'Renf.']
            ];

            missions.forEach(([type,label]) => {
                if(assignBalanced(
                    people,
                    item,
                    type,
                    label,
                    loads,
                    assignedToday,
                    rules
                )){
                    changed++;
                }else{
                    skipped++;
                }
            });
        });
    }
    finally {
        automationMode = false;
    }

    currentDay = Math.min(
        currentDay,
        Math.max(0, dates.length - 1)
    );

    refresh();
    updateMonthlyStats();

    const lowDays = checkHalfStaff(people);
    showHalfStaffAlert(lowDays);

    const summary = [
        '✓ Automatisation terminée.',
        '',
        `${changed} attribution(s) effectuée(s).`,
        skipped
            ? `${skipped} attribution(s) impossible(s) faute de disponibilité.`
            : 'Toutes les missions variables ont été réparties.',
        ''
    ];

    if(lowDays.length){
        summary.push(
            '⚠️ DEMI-EFFECTIF NON ATTEINT :',
            ...lowDays.map(d =>
                `${formatDateShort(d.date)} (${d.present}/${d.required})`
            )
        );
    }else{
        summary.push(
            `✓ Demi-effectif de ${DEMI_EFFECTIF} respecté sur toutes les journées.`
        );
    }

    alert(summary.join('\n'));
}

function normalizePersonName(name){
    return cleanText(name || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/['’`\-]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .toLowerCase();
}

function checkDuplicateNames(showAlert = false){
    if(!activeWorksheet) return [];

    const seen = new Map();
    const duplicates = [];

    activeWorksheet.eachRow((row, rowNumber) => {
        if(rowNumber <= 2) return;
        const value = excelCellText(row.getCell(1));
        const key = normalizePersonName(value);
        if(!key) return;
        if(seen.has(key)) duplicates.push({name:value, firstRow:seen.get(key), duplicateRow:rowNumber});
        else seen.set(key, rowNumber);
    });

    document.querySelectorAll('#planningTable tbody tr').forEach(tr => {
        tr.classList.remove('duplicate-person-row');
        const cell = tr.cells[0];
        if(cell){ cell.classList.remove('duplicate-person-cell'); cell.removeAttribute('title'); }
    });

    if(duplicates.length){
        const duplicateRows = new Set();
        duplicates.forEach(d => { duplicateRows.add(d.firstRow); duplicateRows.add(d.duplicateRow); });
        document.querySelectorAll('#planningTable tbody tr').forEach(tr => {
            const excelRow = Number(tr.dataset.excelRow);
            if(duplicateRows.has(excelRow)){
                tr.classList.add('duplicate-person-row');
                tr.cells[0]?.classList.add('duplicate-person-cell');
                if(tr.cells[0]) tr.cells[0].title = 'Prénom/nom en double dans cette feuille';
            }
        });
    }

    if(showAlert){
        alert(duplicates.length
            ? '⚠️ Doublons détectés :\n\n' + duplicates.map(d => `${d.name} — lignes ${d.firstRow} et ${d.duplicateRow}`).join('\n')
            : '✓ Aucun doublon détecté dans cette feuille.');
    }
    return duplicates;
}

function consolidateDuplicatePeople(showAlert = true, askConfirmation = true){
    if(!requireAdmin() || locked || !activeWorksheet) return;

    const groups = new Map();

    for(let rowNumber = 3; rowNumber <= activeWorksheet.rowCount; rowNumber++){
        const name = excelCellText(activeWorksheet.getCell(rowNumber, 1));
        const key = normalizePersonName(name);
        if(!key) continue;

        if(!groups.has(key)) groups.set(key, []);
        groups.get(key).push(rowNumber);
    }

    const duplicateGroups = [...groups.values()]
        .filter(rows => rows.length > 1)
        .sort((a,b) => b[0] - a[0]);
    if(!duplicateGroups.length){
        if(showAlert) alert('Aucun doublon à consolider.');
        return 0;
    }

    const confirmed = !askConfirmation || confirm(
        `${duplicateGroups.length} personne(s) apparaissent plusieurs fois.\n\n` +
        'Les lignes seront regroupées et les valeurs différentes conservées dans la même cellule. Continuer ?'
    );
    if(!confirmed) return 0;

    let removed = 0;

    duplicateGroups.forEach(rows => {
        const mainRow = rows[0];

        for(let column = 2; column <= activeWorksheet.columnCount; column++){
            const values = rows
                .map(rowNumber => excelCellText(activeWorksheet.getCell(rowNumber, column)))
                .filter(Boolean);

            const uniqueValues = [...new Set(values)];
            if(uniqueValues.length > 1){
                activeWorksheet.getCell(mainRow, column).value =
                    uniqueValues.join(' / ');
            }else if(uniqueValues.length === 1){
                activeWorksheet.getCell(mainRow, column).value = uniqueValues[0];
            }
        }

        rows.slice(1).reverse().forEach(rowNumber => {
            activeWorksheet.spliceRows(rowNumber, 1);
            removed++;
        });
    });

    neutralized.clear();
    automatedCells.clear();
    renderWorkbook();
    scheduleLocalSave();
    if(showAlert){
        alert(`✓ ${removed} ligne(s) doublon(s) supprimée(s) et planning consolidé.`);
    }
    return removed;
}

function autoConsolidateDuplicatePeople(){
    if(!window.IS_ADMIN || locked || !activeWorksheet) return 0;

    return consolidateDuplicatePeople(false, false);
}

function addPerson(){
    if(!requireAdmin() || locked || !activeWorksheet) return;

    const name = cleanText(prompt('Nom de la nouvelle personne :'));
    if(!name) return;

    const wanted = normalizePersonName(name);
    const duplicate = activeWorksheet.getColumn(1).values.some((value, index) => {
        if(index <= 2 || value === null || value === undefined) return false;
        return normalizePersonName(String(value)) === wanted;
    });

    if(duplicate){
        alert('⚠️ Cette personne existe déjà dans cette feuille.');
        return;
    }

    const row = activeWorksheet.addRow(new Array(activeWorksheet.columnCount).fill(null));
    row.getCell(1).value = name;

    const prev = activeWorksheet.getRow(Math.max(1, row.number - 1));
    for(let c = 1; c <= activeWorksheet.columnCount; c++){
        const src = prev.getCell(c);
        const dst = row.getCell(c);
        if(src.style) dst.style = JSON.parse(JSON.stringify(src.style));
    }

    renderWorkbook();
    scheduleLocalSave();
    alert(`✓ ${name} a été ajouté au planning.`);
}


function neutralizePerson(){

    if(
        !requireAdmin() ||
        locked
    )
        return;

    const people =
        getVisiblePeople();

    if(!people.length)
        return;

    const n =
        Number(
            prompt(
                'Numéro de la personne à neutraliser :\n\n' +
                people
                    .map(
                        (p,i) =>
                            `${i+1}. ${p.name}`
                    )
                    .join('\n')
            )
        );

    if(
        !Number.isInteger(n) ||
        n < 1 ||
        n > people.length
    )
        return;

    const p =
        people[n - 1];

    neutralized.add(
        p.row
    );

    p.tr.classList.add(
        'neutralized'
    );

    refresh();
    scheduleLocalSave();
}

function adminLogin(){

    if(window.IS_ADMIN){

        if(
            confirm(
                'Administrateur connecté.\n\nVoulez-vous vous déconnecter ?'
            )
        )
            location.href =
                '?admin_logout=1';

        return;
    }

    const u =
        prompt(
            'Identifiant administrateur :'
        );

    if(u === null)
        return;

    const pw =
        prompt(
            'Mot de passe administrateur :'
        );

    if(pw === null)
        return;

    const f =
        document.createElement(
            'form'
        );

    f.method = 'POST';

    [
        ['csrf_token', <?= json_encode($_SESSION['csrf_token']) ?>],
        ['admin_login','1'],
        ['admin_user',u],
        ['admin_pass',pw]
    ].forEach(
        ([n,v]) => {

            const i =
                document.createElement(
                    'input'
                );

            i.name = n;

            i.value = v;

            f.appendChild(i);
        }
    );

    document.body.appendChild(f);

    f.submit();
}

function toggleLock(){

    if(!requireAdmin())
        return;

    locked = !locked;

    document.getElementById(
        'lockBtn'
    ).textContent =

        locked
            ? '🔓 Déverrouiller'
            : '🔒 Verrouiller';

    document
        .querySelectorAll(
            '#planningTable td.editable-cell'
        )
        .forEach(
            td =>
                td.classList.toggle(
                    'locked-cell',
                    locked
                )
        );

            scheduleLocalSave();
}


function applyExcelStyleToCell(
    cell,
    type
){

    const colors = {

        absence:{
            bg:'FFFACC15',
            fg:'FF5B4B00'
        },

        formation:{
            bg:'FFFB923C',
            fg:'FF6B2E00'
        },

        suivi:{
            bg:'FF73F1AC',
            fg:'FF14532D'
        },

        teletravail:{
            bg:'FFDBEAFE',
            fg:'FF1E40AF'
        },

        gap:{
            bg:'FFC59600',
            fg:'FF17110A'
        },

        tp:{
            bg:'FFB8B8B8',
            fg:'FF111111'
        },

        atelier:{
            bg:'FFFFFFFF',
            fg:'FF111111'
        },

        ap:{
            bg:'FFDCFCE7',
            fg:'FF166534'
        },

        ap2:{
            bg:'FF059B39',
            fg:'FFFFFFFF'
        },

        urg:{
            bg:'FFFF96D7',
            fg:'FF831843'
        },

        renf:{
            bg:'FFC0EAFC',
            fg:'FF164E63'
        },

        tlt:{
            bg:'FFEF4444',
            fg:'FFFFFFFF'
        },

        rtt:{
            bg:'FFB8B8B8',
            fg:'FF111111'
        },

        pasdispo:{
            bg:'FFE5E7EB',
            fg:'FF4B5563'
        },

        autre:{
            bg:'FFCBD5E1',
            fg:'FF334155'
        }
    };

    const c =
        colors[type];

    if(!c)
        return;

    cell.fill = {

        type:'pattern',

        pattern:'solid',

        fgColor:{
            argb:c.bg
        }
    };

    cell.font = {

        name:'Aptos',

        size:11,

        bold:true,

        color:{
            argb:c.fg
        }
    };

    cell.alignment = {

        horizontal:'center',

        vertical:'middle',

        wrapText:true
    };
}


function improveExcelWorkbook(){

    if(!workbook)
        return;

    workbook.calcProperties.fullCalcOnLoad =
        true;

    workbook.worksheets.forEach(
        ws => {

            /*
             * -------------------------------------------------
             * AFFICHAGE
             * -------------------------------------------------
             */

            ws.views = [

                {
                    state:'frozen',

                    xSplit:1,

                    ySplit:2,

                    topLeftCell:'B3',

                    showGridLines:false,

                    zoomScale:90,

                    zoomScaleNormal:90
                }

            ];


            /*
             * -------------------------------------------------
             * MISE EN PAGE
             * -------------------------------------------------
             */

            ws.pageSetup = {

                ...(ws.pageSetup || {}),

                paperSize:9,

                orientation:'landscape',

                fitToPage:true,

                fitToWidth:1,

                fitToHeight:0,

                pageOrder:'overThenDown',

                margins:{

                    left:.25,

                    right:.25,

                    top:.5,

                    bottom:.5,

                    header:.2,

                    footer:.2
                },

                horizontalDpi:300,

                verticalDpi:300
            };


            /*
             * -------------------------------------------------
             * IMPRESSION
             * -------------------------------------------------
             */

            ws.pageSetup.printTitlesRow =
                '1:2';

            ws.pageSetup.printTitlesColumn =
                'A:A';

            ws.headerFooter.oddHeader =
                '&C&BPLANNING ASS';

            ws.headerFooter.oddFooter =
                '&L&A&RPage &P / &N';


            /*
             * -------------------------------------------------
             * LARGEURS
             * -------------------------------------------------
             */

            if(ws.columnCount >= 1){

                ws.getColumn(1).width =
                    Math.max(
                        22,
                        Math.min(
                            32,
                            ws.getColumn(1).width || 22
                        )
                    );
            }

            for(
                let c = 2;
                c <= ws.columnCount;
                c++
            ){

                const column =
                    ws.getColumn(c);

                const oldWidth =
                    column.width || 12;

                column.width =
                    Math.max(
                        12,
                        Math.min(
                            20,
                            oldWidth
                        )
                    );
            }


            /*
             * -------------------------------------------------
             * LIGNES
             * -------------------------------------------------
             */

            for(
                let r = 1;
                r <= ws.rowCount;
                r++
            ){

                const row =
                    ws.getRow(r);

                row.height =
                    r <= 2
                        ? 24
                        : 22;
            }


            /*
             * -------------------------------------------------
             * EN-TETES
             * -------------------------------------------------
             */

            for(
                let c = 1;
                c <= ws.columnCount;
                c++
            ){

                const cell =
                    ws.getCell(1,c);

                cell.font = {

                    name:'Aptos',

                    size:11,

                    bold:true,

                    color:{
                        argb:'FFFFFFFF'
                    }
                };

                cell.fill = {

                    type:'pattern',

                    pattern:'solid',

                    fgColor:{
                        argb:'FF005278'
                    }
                };

                cell.alignment = {

                    horizontal:'center',

                    vertical:'middle',

                    wrapText:true
                };

                cell.border = {

                    top:{
                        style:'thin',
                        color:{
                            argb:'FF003B58'
                        }
                    },

                    bottom:{
                        style:'thin',
                        color:{
                            argb:'FF003B58'
                        }
                    },

                    left:{
                        style:'thin',
                        color:{
                            argb:'FFCBD5E1'
                        }
                    },

                    right:{
                        style:'thin',
                        color:{
                            argb:'FFCBD5E1'
                        }
                    }
                };
            }


            /*
             * Deuxième ligne : semaine
             * Chaque semaine occupe 5 cases (lundi à vendredi).
             */

            if(ws.rowCount >= 2){

                const weekdayColumns = findWeekdayColumns();
                const firstDayColumn = weekdayColumns[0] ?? 1;
                const lastDayColumn =
                    weekdayColumns[weekdayColumns.length - 1] ?? firstDayColumn;

                // Enlève uniquement les fusions et libellés de semaine,
                // sans toucher aux statistiques placées à droite.
                [...(ws.model.merges || [])].forEach(range => {
                    const match = String(range).match(
                        /^([A-Z]+)(\d+):([A-Z]+)(\d+)$/i
                    );

                    if(!match) return;

                    const startRow = Number(match[2]);
                    const endRow = Number(match[4]);
                    const startColumn = columnLetterToNumber(match[1]) - 1;
                    const endColumn = columnLetterToNumber(match[3]) - 1;

                    if(
                        startRow <= 2 &&
                        endRow >= 2 &&
                        startColumn <= lastDayColumn &&
                        endColumn >= firstDayColumn
                    ){
                        ws.unMergeCells(range);
                    }
                });

                for(let column = firstDayColumn; column <= lastDayColumn; column++){
                    ws.getCell(2, column + 1).value = null;
                }
            }


            /*
             * -------------------------------------------------
             * CORPS DU PLANNING
             * -------------------------------------------------
             */

            for(
                let r = 3;
                r <= ws.rowCount;
                r++
            ){

                for(
                    let c = 1;
                    c <= ws.columnCount;
                    c++
                ){

                    const cell =
                        ws.getCell(r,c);

                    const value =
                        excelCellText(cell);

                    /*
                     * Police générale
                     */

                    if(!cell.font){

                        cell.font = {

                            name:'Aptos',

                            size:10
                        };

                    }else{

                        cell.font = {

                            ...cell.font,

                            name:
                                cell.font.name ||
                                'Aptos',

                            size:
                                cell.font.size ||
                                10
                        };
                    }


                    /*
                     * Alignement
                     */

                    cell.alignment = {

                        ...(cell.alignment || {}),

                        horizontal:
                            c === 1
                                ? 'left'
                                : 'center',

                        vertical:'middle',

                        wrapText:true
                    };


                    /*
                     * Bordures
                     */

                    cell.border = {

                        ...(cell.border || {}),

                        top:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        },

                        bottom:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        },

                        left:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        },

                        right:{
                            style:'thin',

                            color:{
                                argb:'FFD9E2EC'
                            }
                        }
                    };


                    /*
                     * Nom
                     */

                    if(c === 1){

                        cell.font = {

                            ...cell.font,

                            bold:true,

                            color:{
                                argb:'FF334155'
                            }
                        };

                        if(
                            r % 2 === 0 &&
                            !value
                        ){

                            cell.fill = {

                                type:'pattern',

                                pattern:'solid',

                                fgColor:{
                                    argb:'FFF8FAFC'
                                }
                            };
                        }

                        continue;
                    }


                    /*
                     * Couleur de l'activité
                     */

                    const type =
                        typeOf(value);

                    if(type){

                        applyExcelStyleToCell(
                            cell,
                            type
                        );

                    }else{

                        /*
                         * Conserve les cellules jaunes/oranges
                         * déjà présentes dans le fichier.
                         */

                        if(
                            isYellow(cell)
                        ){

                            cell.fill = {

                                type:'pattern',

                                pattern:'solid',

                                fgColor:{
                                    argb:'FFFACC15'
                                }
                            };

                            cell.font = {

                                ...cell.font,

                                bold:true,

                                color:{
                                    argb:'FF5B4B00'
                                }
                            };

                        }else if(
                            isOrange(cell)
                        ){

                            cell.fill = {

                                type:'pattern',

                                pattern:'solid',

                                fgColor:{
                                    argb:'FFFB923C'
                                }
                            };

                            cell.font = {

                                ...cell.font,

                                bold:true,

                                color:{
                                    argb:'FF6B2E00'
                                }
                            };
                        }
                    }
                }
            }


            /*
             * -------------------------------------------------
             * FILTRE
             * -------------------------------------------------
             *
             * On filtre à partir de la première ligne.
             */

            if(
                ws.rowCount >= 2 &&
                ws.columnCount >= 2
            ){

                ws.autoFilter = {

                    from:'A1',

                    to:{

                        row:Math.max(
                            1,
                            ws.rowCount
                        ),

                        column:
                            Math.max(
                                1,
                                ws.columnCount
                            )
                    }
                };
            }


            /*
             * -------------------------------------------------
             * ONGLET
             * -------------------------------------------------
             */

            if(!ws.properties.tabColor){

                ws.properties.tabColor = {

                    argb:'FF005278'
                };
            }
        }
    );
}

async function importExcelFile(file){
    if(!file) return;

    const lowerName = String(file.name || '').toLowerCase();
    if(!/\.(xlsx|xlsm)$/.test(lowerName)){
        alert('Format non pris en charge. Utilise un fichier .xlsx ou .xlsm.');
        const input = document.getElementById('excelImportInput');
        if(input) input.value = '';
        return;
    }

    const input = document.getElementById('excelImportInput');

    try{
        if(!window.ExcelJS){
            throw new Error('ExcelJS n’est pas chargé.');
        }

        const buffer = await file.arrayBuffer();
        const importedWorkbook = new ExcelJS.Workbook();
        await importedWorkbook.xlsx.load(buffer);

        if(!importedWorkbook.worksheets.length){
            throw new Error('Le fichier Excel ne contient aucune feuille.');
        }

        workbook = importedWorkbook;
        activeWorksheet = workbook.worksheets[0];

        // Affiche tous les onglets du fichier importé.
        if(typeof renderExcelTabs === 'function'){
            renderExcelTabs();
        }

        // Recharge le tableau avec la première feuille.
        if(typeof renderWorksheet === 'function'){
            renderWorksheet(activeWorksheet);
        }else if(typeof renderExcel === 'function'){
            renderExcel();
        }else if(typeof renderPlanning === 'function'){
            renderPlanning();
        }

        if(typeof updateStats === 'function'){
            updateStats();
        }

        alert('Fichier Excel importé : ' + file.name);

    }catch(error){
        console.error('Erreur import Excel :', error);
        alert(
            'Impossible d’importer le fichier Excel.\n\n' +
            (error?.message || error)
        );
    }finally{
        if(input) input.value = '';
    }
}

async function saveData(){

    if(
        !workbook ||
        !activeWorksheet
    )
        return alert(
            'Le fichier Excel n’est pas encore chargé.'
        );

    try{

        /*
         * Termine une éventuelle édition.
         */

        if(
            selectedExcelCell?.contentEditable ===
            'true'
        ){

            excelFinishEdit(
                selectedExcelCell
            );
        }

        /*
         * NE PAS fusionner automatiquement les cellules lors de la sauvegarde.
         * Les fusions existantes du fichier Excel sont conservées telles quelles.
         * Cela évite que le planner modifie la structure du fichier simplement
         * parce que plusieurs cellules contiennent le même texte.
         */


        /*
         * Réinjecte toutes les valeurs
         * visibles dans ExcelJS.
         */

        document
            .querySelectorAll(
                '#planningTable tbody tr'
            )
            .forEach(tr => {

                const er =
                    +tr.dataset.excelRow;

                if(!er)
                    return;

                Array.from(
                    tr.cells
                ).forEach(td => {

                    const ec =
                        +td.dataset.excelCol;

                    if(!ec)
                        return;

                    try{

                        const cell =
                            activeWorksheet.getCell(
                                er,
                                ec
                            );

                        const value =
                            td.dataset.formula ||
                            cleanText(td.textContent);

                        /*
                         * Ne touche pas aux cellules secondaires
                         * des cellules fusionnées.
                         */

                        if(
                            !cell.isMerged ||
                            cell.master.address ===
                                cell.address
                        ){

                            cell.value = cellValueFromInput(value, cell);
                        }

                    }catch(err){

                        console.warn(
                            'Cellule ignorée',
                            er,
                            ec,
                            err
                        );
                    }
                });
            });


        /*
         * ⭐ AMELIORATION EXCEL
         */

        try{
            improveExcelWorkbook();
        }catch(err){
            if(
                !String(err?.message || err)
                    .includes('Cannot merge already merged cell')
            ){
                throw err;
            }

            console.warn(
                'Fusion déjà existante ignorée pendant la sauvegarde.'
            );
        }


        /*
         * Génération du fichier.
         */

        const buffer =
            await workbook.xlsx.writeBuffer();

        const blob =
            new Blob(
                [buffer],
                {
                    type:
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                }
            );

        const a =
            document.createElement('a');

        const url =
            URL.createObjectURL(blob);

        a.href = url;

        a.download =
            <?= json_encode(
                pathinfo(
                    $name,
                    PATHINFO_FILENAME
                ) . '_modifie.xlsx',
                JSON_UNESCAPED_UNICODE
            ) ?>;

        document.body.appendChild(a);

        a.click();

        a.remove();

        setTimeout(
            () => {
                URL.revokeObjectURL(url);
            },
            1500
        );


        alert(
            '✓ Excel amélioré et sauvegardé.\n\n' +
            'Le fichier téléchargé contient maintenant :\n' +
            '• mise en page Excel améliorée\n' +
            '• couleurs des activités\n' +
            '• volets figés\n' +
            '• filtres\n' +
            '• bordures\n' +
            '• alignements\n' +
            '• largeur des colonnes\n' +
            '• impression A4 paysage\n' +
            '• en-têtes et pieds de page'
        );

    }catch(err){

        console.error(err);

        alert(
            'Erreur pendant la sauvegarde Excel : ' +
            err.message
        );
    }
}

function renderSheetTabs(){

    const tabs =
        document.getElementById(
            'excelTabs'
        );

    if(
        !tabs ||
        !workbook
    )
        return;

    tabs.innerHTML = '';

    workbook.worksheets.forEach(
        ws => {

            const t =
                document.createElement('div');

            t.className =
                'excel-tab' +
                (
                    ws === activeWorksheet
                        ? ' active'
                        : ''
                );

            t.textContent =
                ws.name;

            t.onclick = () => {

                activeWorksheet = ws;

                autoConsolidateDuplicatePeople();

                selectedExcelCell = null;

                clearMergeSelection();

                renderWorkbook();
            };

            tabs.appendChild(t);
        }
    );
}


function addfeuille(){
    if(!requireAdmin() || !workbook) return;

    const def = 'Feuille ' + (workbook.worksheets.length + 1);
    const name = cleanText(prompt('Nom de la nouvelle feuille :', def));
    if(!name) return;

    if(workbook.getWorksheet(name))
        return alert('⚠️ Une feuille porte déjà ce nom.');

    const nouvelle = workbook.addWorksheet(name);

    activeWorksheet = nouvelle;

    renderWorkbook();
    alert(`✓ Feuille « ${name} » ajoutée.`);
}

function duplicateActiveSheet(){
    if(!requireAdmin() || locked || !workbook || !activeWorksheet) return;

    const source = activeWorksheet;
    const base = source.name + ' - copie';
    let name = base;
    let index = 2;
    while(workbook.getWorksheet(name)) name = `${base} ${index++}`;

    const copy = workbook.addWorksheet(name);
    source.eachRow({includeEmpty:true}, (sourceRow, rowNumber) => {
        const targetRow = copy.getRow(rowNumber);
        targetRow.height = sourceRow.height;
        targetRow.hidden = sourceRow.hidden;
        targetRow.outlineLevel = sourceRow.outlineLevel;

        sourceRow.eachCell({includeEmpty:true}, (sourceCell, columnNumber) => {
            const targetCell = targetRow.getCell(columnNumber);
            targetCell.value = sourceCell.value && typeof sourceCell.value === 'object'
                ? JSON.parse(JSON.stringify(sourceCell.value))
                : sourceCell.value;
            targetCell.style = JSON.parse(JSON.stringify(sourceCell.style || {}));
        });
    });

    for(let columnNumber = 1; columnNumber <= source.columnCount; columnNumber++){
        const sourceColumn = source.getColumn(columnNumber);
        const targetColumn = copy.getColumn(columnNumber);
        targetColumn.width = sourceColumn.width;
        targetColumn.hidden = sourceColumn.hidden;
        targetColumn.outlineLevel = sourceColumn.outlineLevel;
    }

    (source.model.merges || []).forEach(range => {
        try{ copy.mergeCells(range); }catch(error){ console.warn('Fusion copiée ignorée :', range, error); }
    });
    copy.views = JSON.parse(JSON.stringify(source.views || []));
    copy.pageSetup = JSON.parse(JSON.stringify(source.pageSetup || {}));
    copy.headerFooter = JSON.parse(JSON.stringify(source.headerFooter || {}));
    copy.properties = JSON.parse(JSON.stringify(source.properties || {}));

    activeWorksheet = copy;
    renderWorkbook();
    scheduleLocalSave();
    alert(`✓ Feuille « ${source.name} » dupliquée sous « ${name} ».`);
}


async function importExcelSheet(){
    if(!requireAdmin() || !workbook) return;

    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.xlsx,.xlsm';
    input.style.display = 'none';
    document.body.appendChild(input);

    input.onchange = async () => {
        const file = input.files?.[0];
        input.remove();
        if(!file) return;

        try{
            const imported = new ExcelJS.Workbook();
            await imported.xlsx.load(await file.arrayBuffer());
            if(!imported.worksheets.length) throw new Error('Le fichier ne contient aucune feuille.');

            let source;
            if(imported.worksheets.length === 1){
                source = imported.worksheets[0];
            }else{
                const choice = prompt('Quelle feuille importer ?\n\n' + imported.worksheets.map((ws,i) => `${i+1}. ${ws.name}`).join('\n'));
                const index = Number(choice) - 1;
                if(!Number.isInteger(index) || !imported.worksheets[index]) return;
                source = imported.worksheets[index];
            }

            const defaultName = source.name || `Feuille ${workbook.worksheets.length + 1}`;
            let targetName = cleanText(prompt('Nom de la feuille importée :', defaultName));
            if(!targetName) return;

            if(workbook.getWorksheet(targetName)){
                let i = 2;
                const base = targetName;
                while(workbook.getWorksheet(`${base} (${i})`)) i++;
                targetName = `${base} (${i})`;
            }

            const target = workbook.addWorksheet(targetName);

            source.eachRow({includeEmpty:true}, (srcRow, rowNumber) => {
                const dstRow = target.getRow(rowNumber);
                dstRow.height = srcRow.height;
                dstRow.hidden = srcRow.hidden;
                srcRow.eachCell({includeEmpty:true}, (srcCell, colNumber) => {
                    const dst = dstRow.getCell(colNumber);
                    dst.value = srcCell.value;
                    dst.style = JSON.parse(JSON.stringify(srcCell.style || {}));
                    if(srcCell.numFmt) dst.numFmt = srcCell.numFmt;
                    if(srcCell.alignment) dst.alignment = JSON.parse(JSON.stringify(srcCell.alignment));
                    if(srcCell.border) dst.border = JSON.parse(JSON.stringify(srcCell.border));
                    if(srcCell.fill) dst.fill = JSON.parse(JSON.stringify(srcCell.fill));
                    if(srcCell.font) dst.font = JSON.parse(JSON.stringify(srcCell.font));
                    if(srcCell.protection) dst.protection = JSON.parse(JSON.stringify(srcCell.protection));
                });
            });

            for(let c=1; c<=source.columnCount; c++){
                const srcCol = source.getColumn(c);
                const dstCol = target.getColumn(c);
                if(srcCol.width) dstCol.width = srcCol.width;
                dstCol.hidden = srcCol.hidden;
            }

            if(Array.isArray(source.mergedCells)) source.mergedCells.forEach(range => { try{ target.mergeCells(range); }catch(e){} });
            target.views = JSON.parse(JSON.stringify(source.views || []));
            target.pageSetup = JSON.parse(JSON.stringify(source.pageSetup || {}));
            target.properties.tabColor = source.properties?.tabColor
                ? JSON.parse(JSON.stringify(source.properties.tabColor))
                : {argb:'FF005278'};

            activeWorksheet = target;
            autoConsolidateDuplicatePeople();
            renderWorkbook();
            scheduleLocalSave();
            alert(`✓ Feuille « ${targetName} » importée depuis ${file.name}.`);
        }catch(err){
            console.error(err);
            alert('❌ Import Excel impossible : ' + err.message);
        }
    };
    input.click();
}
const LOCAL_STORAGE_KEY =
    'planning_autosave_' +
    <?= json_encode($name, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

let localSaveTimer = null;

function saveLocalDraft(){
    if(!workbook) return;

    try{
        const data = {
            activeSheet: activeWorksheet?.name || '',
            sheets: workbook.worksheets.map(ws => ({
                name: ws.name,
                columns: Array.from(
                    {length: ws.columnCount},
                    (_, i) => ws.getColumn(i + 1).width || null
                ),
                merges: Array.isArray(ws.mergedCells)
                    ? [...ws.mergedCells]
                    : [],
                cells: (() => {
                    const cells = [];
                    for(let r = 1; r <= ws.rowCount; r++){
                        for(let c = 1; c <= ws.columnCount; c++){
                            const value = excelFormulaText(ws.getCell(r,c));
                            if(value !== '')
                                cells.push([r, c, value]);
                        }
                    }
                    return cells;
                })()
            })),
            automatedCells: [...automatedCells],
            neutralized: [...neutralized],
            locked
        };

        localStorage.setItem(
            LOCAL_STORAGE_KEY,
            JSON.stringify(data)
        );
    }catch(err){
        console.warn('Sauvegarde locale impossible :', err);
    }
}


function scheduleLocalSave(){
    clearTimeout(localSaveTimer);
    localSaveTimer = setTimeout(saveLocalDraft, 100);
}

function saveBrowserDraft(){
    saveLocalDraft();

    const meta = document.getElementById('meta');
    if(!meta) return;

    const previous = meta.textContent;
    meta.textContent = 'Brouillon enregistré dans le navigateur';
    setTimeout(() => {
        if(meta.textContent === 'Brouillon enregistré dans le navigateur'){
            meta.textContent = previous;
        }
    }, 1800);
}

window.addEventListener('beforeunload', saveLocalDraft);

function loadLocalDraft(){
    if(!workbook) return;

    try{
        const raw = localStorage.getItem(LOCAL_STORAGE_KEY);
        if(!raw) return;

        const data = JSON.parse(raw);
        if(!data || !Array.isArray(data.sheets)) return;

        data.sheets.forEach(saved => {
            let ws = workbook.getWorksheet(saved.name);

            if(!ws){
                ws = workbook.addWorksheet(saved.name);
            }

            (saved.columns || []).forEach((width, i) => {
                if(width) ws.getColumn(i + 1).width = width;
            });

            // Les fusions du fichier Excel chargé existent déjà.
            // Les fusions créées dans le brouillon doivent aussi survivre
            // à un rafraîchissement.
            (saved.merges || []).forEach(range => {
                try{
                    const match = String(range).match(/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/i);
                    if(!match) return;

                    const startRow = Number(match[2]);
                    const startCol = columnLetterToNumber(match[1]);
                    const endRow = Number(match[4]);
                    const endCol = columnLetterToNumber(match[3]);
                    const master = ws.getCell(startRow, startCol);

                    if(!master.isMerged){
                        ws.mergeCells(startRow, startCol, endRow, endCol);
                    }
                }catch(error){
                    console.warn('Fusion locale ignorée :', range, error);
                }
            });

            (saved.cells || []).forEach(([r,c,value]) => {
                const cell = ws.getCell(r,c);

                // Dans une zone fusionnée, seule la cellule principale
                // doit recevoir une valeur.
                if(
                    !cell.isMerged ||
                    cell.master.address === cell.address
                ){
                    cell.value = cellValueFromInput(value, cell);
                }
            });
        });

        automatedCells.clear();
        (data.automatedCells || []).forEach(key => automatedCells.add(key));

        neutralized = new Set(
            (data.neutralized || []).map(value => Number(value)).filter(Number.isInteger)
        );
        locked = data.locked === true;

        const savedActive =
            data.activeSheet &&
            workbook.getWorksheet(data.activeSheet);

        activeWorksheet =
            savedActive ||
            activeWorksheet ||
            workbook.worksheets[0];

    }catch(err){
        console.warn('Restauration locale impossible :', err);
    }
}

async function loadExcel(){

    try{

        if(
            typeof ExcelJS ===
            'undefined'
        ){

            throw new Error(
                'ExcelJS n’a pas pu être chargé.'
            );
        }

        const response = await fetch('file.php', {cache:'no-store'});

        if(!response.ok){

            throw new Error(
                'Impossible de récupérer le fichier Excel. HTTP ' +
                response.status
            );
        }

        workbook = new ExcelJS.Workbook();

        await workbook.xlsx.load(
            await response.arrayBuffer()
        );

        if(
            !workbook.worksheets.length
        ){

            throw new Error(
                'Le fichier Excel ne contient aucune feuille.'
            );
        }

        activeWorksheet =
            workbook.worksheets[0];

        loadLocalDraft();
        autoConsolidateDuplicatePeople();
        renderWorkbook();

    }catch(err){

        console.error(err);

        const b =
            document.getElementById(
                'error'
            );

        if(b){
            b.style.display = 'block';
            b.textContent =
                'Erreur : ' +
                err.message;
        }else{
            console.error('Erreur :', err.message);
        }

        const meta = document.getElementById('meta');
        if(meta) meta.textContent = 'Impossible de charger le planning.';
    }
}
const modal = document.getElementById('modal');
if(modal){
    modal.addEventListener(
        'click',
        e => {

            if(
                e.target.id ===
                'modal'
            ){

                e.target.style.display =
                    'none';

                selectedCell = null;
            }
        }
    );
}
document.addEventListener(
    'DOMContentLoaded',
    () => {

        updateMergeButtons();

        loadExcel();
    }
);
</script>

</body>
</html>