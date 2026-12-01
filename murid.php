<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <title>Ujianku - Siswa</title>

    <style>

@import url('https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --yellow: #FFD60A;
            --yellow-deep: #F2C200;
            --ink: #0E0E0E;
            --ink-soft: #4A463C;
            --paper: #FFFFFF;
            --cream: #FFFDF3;
            --line: #141414;
            --red: #D22B2B;
            --red-bg: #FFF0EF;
            --green: #1F9D55;
            --green-bg: #EAFBF0;

            --display: 'Bricolage Grotesque', system-ui, sans-serif;
            --ui: 'Inter', system-ui, sans-serif;

            --bd: 2px solid var(--line);
            --shadow: 10px 10px 0 var(--ink);
            --radius: 16px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--ui);

            min-height: 100vh;

            background: linear-gradient(
                135deg,
                var(--yellow),
                var(--yellow-deep)
            );

            display: flex;
            justify-content: center;
            align-items: center;

            color: var(--ink);
        }

        .container {
            width: 100%;
            padding: 20px;
        }

        .card {
            width: 100%;
            max-width: 500px;

            margin: auto;
            padding: 40px;

            background: var(--paper);

            border: var(--bd);
            border-radius: var(--radius);

            text-align: center;

            box-shadow: var(--shadow);
        }

        .icon {
            width: 70px;
            height: 70px;

            margin: 0 auto 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: var(--yellow);

            border: var(--bd);
            border-radius: 16px;

            font-size: 32px;

            box-shadow: 5px 5px 0 var(--ink-shade,var(--ink));
        }

        .icon svg {
            width: 34px;
            height: 34px;
        }

        h1 {
            font-family: var(--display);
            font-size: 36px;

            color: var(--ink);

            margin-bottom: 10px;
        }

        .subtitle {
            color: var(--ink-soft);

            font-size: 15px;

            margin-bottom: 30px;
        }

        .info-box {
            text-align: left;

            padding: 20px;

            background: var(--cream);

            border: var(--bd);
            border-radius: var(--radius);

            margin-bottom: 25px;
        }

        .info-box h2 {
            font-size: 19px;

            color: var(--ink);

            margin-bottom: 8px;
        }

        .info-box p {
            color: var(--ink-soft);

            font-size: 14px;

            line-height: 1.6;
        }

        .button-area {
            margin-top: 10px;
        }

        .btn {
            display: block;

            width: 100%;

            padding: 14px;

            background: var(--yellow);

            color: var(--ink);

            border: var(--bd);
            border-radius: 12px;

            box-shadow: 5px 5px 0 var(--ink-shade,var(--ink));

            text-decoration: none;

            font-size: 16px;
            font-weight: bold;

            transition: 0.2s;
        }

        .btn:hover {
            background: var(--yellow-deep);

            transform: translate(3px, 3px);

            box-shadow: 2px 2px 0 var(--ink-shade,var(--ink));
        }

        .footer-text {
            margin-top: 20px;

            font-size: 12px;

            color: var(--ink-soft);
        }

    </style>
<link rel="icon" href="assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/img/icon-180.png">
<link rel="manifest" href="manifest.json">
<script src="assets/js/tema.js?v=5"></script>
<link rel="stylesheet" href="assets/css/tema.css?v=9">
<link rel="stylesheet" href="assets/css/quiziz.css?v=15">
<link rel="stylesheet" href="assets/css/tema-natural.css?v=15">
<link rel="stylesheet" href="assets/css/tema-gelap.css?v=20">
<link rel="stylesheet" href="assets/css/tema-kaca.css?v=1">
<link rel="stylesheet" href="assets/css/layar-besar.css?v=1">
<link rel="stylesheet" href="assets/css/gerak.css?v=1">
<script defer src="assets/js/gerak.js?v=1"></script>
</head>

<body>

    <div class="container">

        <div class="card">

            <div class="icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                </svg>
            </div>

            <h1>Ujianku</h1>

            <p class="subtitle">
                Kerjakan ulangan dengan tenang dan teliti.
            </p>

            <div class="info-box">

                <h2>Ulangan Harian</h2>

                <p>
                    Silakan masuk sebagai siswa untuk mulai
                    mengerjakan ulangan.
                </p>

            </div>

            <div class="button-area">

                <a href="login-siswa.php" class="btn">
                    Mulai Ulangan
                </a>

            </div>

            <p class="footer-text">
                Pastikan data diri yang digunakan sudah benar.
            </p>

        </div>

    </div>

</body>
</html>