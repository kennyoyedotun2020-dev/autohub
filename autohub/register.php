<?php
require_once __DIR__ . '/includes/security.php';
$csrf_token_value = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">
    <title>Create Account | Car Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/site.css" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --ink: #172033;
            --accent: #ffd51f;
        }

        .register-aside .text-white-50 {
            color: rgba(23, 25, 31, .72) !important;
        }

        body {
            min-height: 100vh;
            color: var(--ink);
            background:
                radial-gradient(ellipse at 85% 20%, rgba(245, 166, 35, .15), transparent 34rem),
                #f3f5f9;
        }

        .topbar {
            background: #111827;
        }

        .brand-mark {
            display: inline-grid;
            width: 2rem;
            height: 2rem;
            margin-right: .55rem;
            place-items: center;
            border-radius: .65rem;
            color: #172033;
            background: var(--accent);
        }

        .register-shell {
            width: min(100% - 2rem, 980px);
            margin: auto;
            padding-block: clamp(2.5rem, 8vh, 5rem);
        }

        .register-card {
            overflow: hidden;
            border: 0;
            border-radius: 1.25rem;
            box-shadow: 0 1.5rem 4rem rgba(23, 32, 51, .12);
        }

        .register-aside {
            position: relative;
            display: flex;
            min-height: 100%;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: clamp(2rem, 5vw, 3.5rem);
            color: var(--ink);
            background: linear-gradient(145deg, #ffd51f, #ffe77e);
        }

        .register-aside::after {
            position: absolute;
            right: -5rem;
            bottom: -7rem;
            width: 20rem;
            height: 20rem;
            border: 1px solid rgba(23, 25, 31, .14);
            border-radius: 50%;
            box-shadow: 0 0 0 2rem rgba(23, 25, 31, .035), 0 0 0 4rem rgba(23, 25, 31, .025);
            content: "";
        }

        .aside-copy,
        .aside-note {
            position: relative;
            z-index: 1;
        }

        .aside-kicker {
            color: #4a3b00;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .register-form {
            padding: clamp(2rem, 6vw, 4.5rem);
        }

        .form-control {
            min-height: 3.1rem;
            border-color: #e1e5ec;
            border-radius: .7rem;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 .22rem rgba(245, 166, 35, .18);
        }

        .btn-register {
            min-height: 3.1rem;
            border: 0;
            border-radius: .7rem;
            color: #172033;
            background: var(--accent);
            font-weight: 700;
        }

        .btn-register:hover,
        .btn-register:focus {
            color: #172033;
            background: #efc400;
        }

        @media (max-width: 767.98px) {
            .register-aside {
                min-height: 14rem;
            }
        }
    </style>
</head>
<body>
<?php require __DIR__ . '/includes/site_nav.php'; ?>

<main class="register-shell">
    <div class="card register-card">
        <div class="row g-0">
            <aside class="col-md-5 register-aside">
                <div class="aside-copy">
                    <p class="aside-kicker mb-3">Join the marketplace</p>
                    <h1 class="display-6 fw-bold">Find your place in the driver’s seat.</h1>
                    <p class="mt-3 mb-0 text-white-50">Create an account to list cars, save favorites, and connect with sellers.</p>
                </div>
                <p class="aside-note small mb-0 text-white-50">It only takes a moment to get started.</p>
            </aside>

            <section class="col-md-7">
                <div class="register-form">
                    <div class="mb-4">
                        <h2 class="h3 fw-bold mb-2">Create your account</h2>
                        <p class="text-secondary mb-0">Enter your details to join Car Marketplace.</p>
                    </div>

                    <form action="register_process.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token_value; ?>">

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="fullname">Full name</label>
                            <input
                                class="form-control"
                                type="text"
                                id="fullname"
                                name="fullname"
                                placeholder="Your full name"
                                autocomplete="name"
                                maxlength="100"
                                required
                                autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="email">Email address</label>
                            <input
                                class="form-control"
                                type="email"
                                id="email"
                                name="email"
                                placeholder="kennyoyedotun2020@gmail.com"
                                autocomplete="email"
                                maxlength="100"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="phone">Phone number <span class="text-secondary fw-normal">(optional)</span></label>
                            <input
                                class="form-control"
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="09152247180"
                                autocomplete="tel"
                                maxlength="20">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium" for="password">Password</label>
                            <input
                                class="form-control"
                                type="password"
                                id="password"
                                name="password"
                                placeholder="At least 8 characters"
                                autocomplete="new-password"
                                minlength="8"
                                required>
                            <div class="form-text">Use at least 8 characters.</div>
                        </div>

                        <button class="btn btn-register w-100" type="submit">Create account</button>
                    </form>

                    <p class="text-secondary text-center mt-4 mb-0">
                        Already have an account?
                        <a class="link-dark fw-semibold" href="login.php">Log in</a>
                    </p>
                </div>
            </section>
        </div>
    </div>
</main>
</body>
</html>
