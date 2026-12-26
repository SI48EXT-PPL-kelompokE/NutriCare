<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak (403) - NutriCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(180deg, #cdf2f5 0%, #f8fafc 100%);
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }

        .wrapper {
            width: 100%;
            max-width: 560px;
        }

        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid #0d9488;
            border-radius: 20px;
            padding: 36px 40px;
            box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.14);
        }

        .header {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .icon-box {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #e11d48;
        }

        .icon-box svg {
            width: 24px;
            height: 24px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 9999px;
            background: #ffe4e6;
            color: #be123c;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .brand-label {
            margin: 4px 0 0;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #0f766e;
        }

        h1 {
            margin: 22px 0 0;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -0.02em;
            color: #0f172a;
        }

        .subtitle {
            margin: 10px 0 0;
            font-size: 15px;
            line-height: 1.6;
            color: #475569;
        }

        .exception-box {
            margin: 16px 0 0;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #fecdd3;
            background: #fff1f2;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.5;
            color: #9f1239;
        }

        .user-box {
            margin-top: 20px;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 13px;
            line-height: 1.5;
            color: #334155;
        }

        .user-box strong {
            color: #0f172a;
            font-weight: 700;
        }

        .user-box .role-name {
            color: #0f766e;
            font-weight: 700;
        }

        .user-box .dot {
            margin: 0 6px;
            color: #94a3b8;
        }

        .actions {
            margin-top: 28px;
            padding-top: 24px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 12px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.4;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn:focus-visible {
            outline: 2px solid #0d9488;
            outline-offset: 2px;
        }

        .btn-primary {
            border: 1px solid #0f766e;
            background: #0f766e;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(15, 118, 110, 0.22);
        }

        .btn-primary:hover {
            background: #115e59;
            border-color: #115e59;
        }

        .btn-secondary {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-weight: 600;
        }

        .btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .logout-form {
            margin: 0 0 0 auto;
        }

        .btn-danger-soft {
            border: 1px solid #fecdd3;
            background: #fff1f2;
            color: #be123c;
            font-weight: 600;
        }

        .btn-danger-soft:hover {
            background: #ffe4e6;
        }

        .btn-teal-soft {
            margin-left: auto;
            border: 1px solid #99f6e4;
            background: #f0fdfa;
            color: #0f766e;
        }

        .btn-teal-soft:hover {
            background: #ccfbf1;
        }

        @media (max-width: 520px) {
            .card {
                padding: 28px 24px;
                border-radius: 16px;
            }

            h1 {
                font-size: 24px;
            }

            .actions {
                flex-direction: column;
                align-items: stretch;
            }

            .logout-form,
            .btn-teal-soft {
                margin-left: 0;
                width: 100%;
            }

            .logout-form .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="wrapper">
        <section class="card" aria-labelledby="forbidden-heading">
            <div class="header">
                <div class="icon-box" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="m15 9-6 6"/>
                        <path d="m9 9 6 6"/>
                    </svg>
                </div>
                <div>
                    <span class="badge">Kode Error 403</span>
                    <p class="brand-label">Portal NutriCare</p>
                </div>
            </div>

            <h1 id="forbidden-heading">Akses Ditolak</h1>
            <p class="subtitle">
                Maaf, role akun Anda tidak memiliki hak akses untuk membuka halaman ini.
            </p>

            @if (isset($exception) && $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.')
                <p class="exception-box">{{ $exception->getMessage() }}</p>
            @endif

            @auth
                <div class="user-box">
                    Masuk sebagai:
                    <strong>{{ auth()->user()->name }}</strong>
                    <span class="dot">&bull;</span>
                    Role:
                    <span class="role-name">{{ auth()->user()->role?->name_role ?? 'Tidak Diketahui' }}</span>
                </div>
            @endauth

            <div class="actions">
                <a href="{{ route('home') }}" class="btn btn-primary">
                    Kembali ke Halaman Utama
                </a>

                <button type="button" onclick="window.history.back()" class="btn btn-secondary">
                    Halaman Sebelumnya
                </button>

                @auth
                    <form method="POST" action="{{ route('logout') }}" class="logout-form">
                        @csrf
                        <button type="submit" class="btn btn-danger-soft">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-teal-soft">
                        Masuk ke Akun
                    </a>
                @endauth
            </div>
        </section>
    </main>
</body>
</html>
