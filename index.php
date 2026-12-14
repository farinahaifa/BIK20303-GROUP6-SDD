
<?php
require_once 'db.php';
require_once 'qr_config.php';

/* GET TABLE NUMBER */
$table_no = null;

if (isset($_GET['table']) && is_numeric($_GET['table'])) {
    $table_no = (int) $_GET['table'];
} elseif (isset($_SESSION['table_no']) && is_numeric($_SESSION['table_no'])) {
    $table_no = (int) $_SESSION['table_no'];
}

if ($table_no !== null) {
    $table_no = max(1, min(20, $table_no));
    $_SESSION['table_no'] = $table_no;
}

/* WEBSITE URL */
$base_url = isset($SITE_BASE_URL) && $SITE_BASE_URL !== ''
    ? rtrim($SITE_BASE_URL, '/')
    : 'http://' . $_SERVER['HTTP_HOST'] . '/restaurant_project';

$menu_url = $base_url . '/menu.php';

if ($table_no !== null) {
    $menu_url .= '?table=' . $table_no;
}

/* QR CODE */
$qr_image = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($menu_url);

/* SECURE OUTPUT */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sofia Seafood | Home</title>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f6f0;
            color: #333;
        }

        /* NAVIGATION BAR */
        header {
            background: #ffffff;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            position: relative;
            z-index: 10;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            font-weight: 700;
            color: #173b32;
            text-decoration: none;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        nav a {
            text-decoration: none;
            color: #444;
            font-size: 14px;
            font-weight: 500;
            transition: 0.3s;
        }

        nav a:hover {
            color: #b18b55;
        }

        .admin-button {
            background: #173b32;
            color: white !important;
            padding: 11px 20px;
            border-radius: 5px;
        }

        .admin-button:hover {
            background: #b18b55;
        }

        /* MAIN HERO SECTION */
        .hero {
            min-height: 480px;
            background: #173b32;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 60px 20px;
        }

        .hero-content {
            max-width: 750px;
        }

        .hero-subtitle {
            color: #e5c58a;
            font-size: 14px;
            letter-spacing: 4px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .hero h1 {
            color: #ffffff;
            font-family: 'Playfair Display', serif;
            font-size: 62px;
            margin-bottom: 18px;
            letter-spacing: 1px;
        }

        .hero-description {
            color: #f3f0e8;
            font-size: 17px;
            font-weight: 300;
            margin-bottom: 35px;
        }

        .hero-button {
            display: inline-block;
            background: #e5c58a;
            color: #173b32;
            padding: 14px 32px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .hero-button:hover {
            background: #ffffff;
            transform: translateY(-2px);
        }

        /* DINING INFORMATION SECTION */
        .dining-section {
            background: #f3f0e8;
            padding: 75px 7%;
        }

        .section-heading {
            text-align: center;
            margin-bottom: 45px;
        }

        .section-subtitle {
            color: #b18b55;
            font-size: 13px;
            letter-spacing: 3px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .section-heading h2 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            color: #173b32;
        }

        .dining-container {
            max-width: 950px;
            margin: auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            align-items: stretch;
        }

        /* TABLE CARD */
        .table-card {
            background: #173b32;
            border-radius: 14px;
            padding: 45px 30px;
            text-align: center;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 380px;
            box-shadow: 0 8px 25px rgba(23,59,50,0.12);
        }

        .table-icon {
            width: 65px;
            height: 65px;
            border: 1px solid #e5c58a;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #e5c58a;
            font-size: 30px;
            margin-bottom: 25px;
        }

        .table-label {
            color: #e5c58a;
            font-size: 12px;
            letter-spacing: 3px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .table-number {
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #ffffff;
        }

        .table-caption {
            color: #d5ded9;
            font-size: 13px;
            font-weight: 300;
        }

        /* QR CODE CARD */
        .qr-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 35px 30px;
            text-align: center;
            min-height: 380px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }

        .qr-icon {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: #f3f0e8;
            color: #173b32;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 15px;
        }

        .qr-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 25px;
            color: #173b32;
            margin-bottom: 8px;
        }

        .qr-card p {
            color: #777;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .qr-frame {
            background: #ffffff;
            border: 1px solid #eee;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 13px;
        }

        .qr-frame img {
            width: 150px;
            height: 150px;
            display: block;
        }

        .qr-card .qr-note {
            color: #888;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .menu-button {
            display: inline-block;
            background: #173b32;
            color: white;
            padding: 11px 28px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: 0.3s;
        }

        .menu-button:hover {
            background: #b18b55;
        }

        /* FOOTER */
        footer {
            background: #173b32;
            color: #d5ded9;
            text-align: center;
            padding: 25px 15px;
            font-size: 12px;
        }

        footer a {
            color: #e5c58a;
            text-decoration: none;
            margin-left: 8px;
        }

        /* MOBILE RESPONSIVE */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 18px;
            }

            nav {
                flex-wrap: wrap;
                justify-content: center;
                gap: 16px;
            }

            .hero {
                min-height: 400px;
            }

            .hero h1 {
                font-size: 42px;
            }

            .hero-description {
                font-size: 15px;
            }

            .section-heading h2 {
                font-size: 30px;
            }

            .dining-container {
                grid-template-columns: 1fr;
            }

            .table-card,
            .qr-card {
                min-height: 350px;
            }
        }

        @media (max-width: 480px) {
            .logo {
                font-size: 24px;
            }

            nav a {
                font-size: 12px;
            }

            .hero h1 {
                font-size: 34px;
            }

            .dining-section {
                padding: 55px 6%;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->
    <header>
        <a href="index.php" class="logo">Sofia Seafood</a>

        <nav>
            <a href="index.php">Home</a>
            <a href="menu.php">Menu</a>
            <a href="menu.php">Order</a>
            <a href="login.php" class="admin-button">Admin Login</a>
        </nav>
    </header>

    <!-- HOMEPAGE HERO -->
    <section class="hero">
        <div class="hero-content">

            <p class="hero-subtitle">WELCOME TO</p>

            <h1>SOFIA SEAFOOD</h1>

            <p class="hero-description">
                Delicious Food, Made for Everyone.
            </p>

            <a href="menu.php" class="hero-button">
                Explore Our Menu
            </a>

        </div>
    </section>

    <!-- DINING INFORMATION -->
    <section class="dining-section">

        <div class="section-heading">
            <p class="section-subtitle">SOFIA SEAFOOD</p>
            <h2>Your Dining Information</h2>
        </div>

        <div class="dining-container">

            <!-- TABLE NUMBER -->
            <div class="table-card">

                <div class="table-icon">♧</div>

                <p class="table-label">YOUR TABLE</p>

                <h3 class="table-number">
                    <?php
                    if ($table_no !== null) {
                        echo 'Table ' . e($table_no);
                    } else {
                        echo '—';
                    }
                    ?>
                </h3>

                <p class="table-caption">
                    Enjoy your dining experience with us.
                </p>

            </div>

            <!-- QR CODE -->
            <div class="qr-card">

                <div class="qr-icon">▦</div>

                <h3>Scan & Order</h3>

                <p>Explore our delicious menu.</p>

                <div class="qr-frame">
                    <img
                        src="<?php echo e($qr_image); ?>"
                        alt="Sofia Seafood Menu QR Code"
                    >
                </div>

                <p class="qr-note">
                    Scan the QR code to view our menu.
                </p>

                <a href="menu.php" class="menu-button">
                    View Menu
                </a>

            </div>

        </div>

    </section>

    <!-- FOOTER -->
    <footer>
        <p>
            &copy; <?php echo date('Y'); ?> Sofia Seafood.
            All Rights Reserved.
            <a href="login.php">Admin Login</a>
        </p>
    </footer>

</body>
</html>



