<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #F8FAFC;
            color: #1E293B;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }

        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.25rem;
            font-weight: 800;
            color: #1E2A78;
        }
        .logo i {
            width: 40px;
            height: 40px;
            background: #1E2A78;
            color: #fff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .top-links {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .top-links a {
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            color: #475569;
            transition: color 0.2s;
        }
        .top-links a:hover { color: #1E2A78; }
        .btn-outline {
            padding: 8px 20px;
            border: 2px solid #1E2A78;
            border-radius: 8px;
            color: #1E2A78;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-outline:hover {
            background: #1E2A78;
            color: #fff !important;
        }
        .btn-primary {
            padding: 8px 20px;
            border-radius: 8px;
            background: #1E2A78;
            color: #fff !important;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-primary:hover { background: #283593; }

        .hero {
            display: flex;
            align-items: center;
            gap: 60px;
            padding: 80px 0 60px;
            min-height: calc(100vh - 80px);
        }
        .hero-content { flex: 1; }
        .hero-content h1 {
            font-size: 3.2rem;
            font-weight: 800;
            line-height: 1.12;
            color: #0f172a;
            margin-bottom: 20px;
        }
        .hero-content h1 .highlight { color: #1E2A78; position: relative; }
        .hero-content h1 .highlight::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 0;
            right: 0;
            height: 6px;
            background: rgba(251, 192, 45, 0.3);
            border-radius: 3px;
        }
        .hero-content p {
            font-size: 1.15rem;
            color: #64748b;
            margin-bottom: 36px;
            max-width: 520px;
        }
        .hero-buttons {
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
        }
        .hero-buttons .btn-primary {
            padding: 14px 32px;
            font-size: 1rem;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(30, 42, 120, 0.3);
        }
        .hero-buttons .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 42, 120, 0.4);
        }
        .hero-buttons .btn-outline {
            padding: 14px 32px;
            font-size: 1rem;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .hero-image {
            flex: 1;
            display: flex;
            justify-content: center;
        }
        .hero-illustration {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.08);
            padding: 28px;
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
        }
        .hero-illustration::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(30,42,120,0.03) 0%, transparent 70%);
            pointer-events: none;
        }
        .ill-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #f1f5f9;
        }
        .ill-header .ill-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            font-size: 0.9rem;
            color: #1E2A78;
        }
        .ill-header .ill-brand i {
            width: 30px;
            height: 30px;
            background: #1E2A78;
            color: #fff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .ill-header .ill-icons { display: flex; gap: 12px; color: #94a3b8; font-size: 0.9rem; }
        .ill-reception {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 16px;
            border: 1px solid #e2e8f0;
        }
        .ill-reception .desk-icon {
            width: 48px;
            height: 48px;
            background: #1E2A78;
            color: #fff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .ill-reception .desk-info { flex: 1; }
        .ill-reception .desk-info .name { font-weight: 700; font-size: 0.9rem; color: #0f172a; }
        .ill-reception .desk-info .role { font-size: 0.75rem; color: #94a3b8; }
        .ill-reception .desk-status {
            padding: 4px 12px;
            border-radius: 20px;
            background: #d1fae5;
            color: #059669;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .ill-stats {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
        }
        .ill-stat {
            flex: 1;
            padding: 14px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            text-align: center;
        }
        .ill-stat .num { font-size: 1.5rem; font-weight: 800; color: #0f172a; }
        .ill-stat .lbl { font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; margin-top: 2px; }
        .ill-stat:nth-child(1) .num { color: #1E2A78; }
        .ill-stat:nth-child(2) .num { color: #10b981; }
        .ill-stat:nth-child(3) .num { color: #FBC02D; }
        .ill-visitor-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            background: #fff;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            margin-bottom: 8px;
        }
        .ill-visitor-row:last-child { margin-bottom: 0; }
        .ill-visitor-row .v-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #eef1f8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            color: #1E2A78;
            font-weight: 700;
            flex-shrink: 0;
        }
        .ill-visitor-row .v-info { flex: 1; }
        .ill-visitor-row .v-info .v-name { font-size: 0.82rem; font-weight: 600; color: #0f172a; }
        .ill-visitor-row .v-info .v-host { font-size: 0.7rem; color: #94a3b8; }
        .ill-visitor-row .v-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .ill-visitor-row .v-badge.checked-in { background: #d1fae5; color: #059669; }
        .ill-visitor-row .v-badge.pending { background: #FFF8E1; color: #d97706; }

        .features {
            padding: 100px 0;
            text-align: center;
        }
        .features h2 {
            font-size: 2.2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
        }
        .features > p {
            color: #64748b;
            margin-bottom: 56px;
            font-size: 1.05rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px;
            text-align: left;
        }
        .feature-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 32px 28px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #1E2A78;
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }
        .feature-card:hover::before { transform: scaleX(1); }
        .feature-card:hover {
            box-shadow: 0 12px 40px rgba(0,0,0,0.08);
            transform: translateY(-4px);
            border-color: #cbd5e1;
        }
        .feature-card .icon {
            width: 52px;
            height: 52px;
            background: #eef1f8;
            color: #1E2A78;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 18px;
            transition: all 0.3s ease;
        }
        .feature-card:hover .icon {
            background: #1E2A78;
            color: #fff;
            box-shadow: 0 8px 20px rgba(30, 42, 120, 0.2);
        }
        .feature-card h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .feature-card p {
            font-size: 0.9rem;
            color: #64748b;
            line-height: 1.6;
        }

        .footer {
            text-align: center;
            padding: 40px 0;
            border-top: 1px solid #e2e8f0;
            color: #94a3b8;
            font-size: 0.85rem;
        }

        @media (max-width: 992px) {
            .hero { gap: 40px; padding: 60px 0 40px; }
            .hero-content h1 { font-size: 2.4rem; }
            .feature-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .hero {
                flex-direction: column;
                padding: 40px 0 32px;
                gap: 36px;
                min-height: auto;
            }
            .hero-content h1 { font-size: 2rem; }
            .hero-illustration { max-width: 100%; }
            .feature-grid { grid-template-columns: 1fr; }
            .hero-buttons { flex-direction: column; align-items: stretch; }
            .hero-buttons a { text-align: center; justify-content: center; }
            .features { padding: 60px 0; }
            .features h2 { font-size: 1.6rem; }
        }

        @media (max-width: 480px) {
            .hero-content h1 { font-size: 1.6rem; }
            .top-links a:not(.btn-primary):not(.btn-outline) { display: none; }
            .ill-stats { flex-direction: column; }
            .feature-card { padding: 24px 20px; }
        }

        @media (max-width: 320px) {
            .container { padding: 0 12px; }
            .hero-content h1 { font-size: 1.4rem; }
            .hero-buttons .btn-primary,
            .hero-buttons .btn-outline { padding: 12px 20px; font-size: 0.85rem; }
            .feature-card { padding: 20px 16px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-bar" data-aos="fade-down" data-aos-duration="600">
            <div class="logo">
                <i class="fas fa-building"></i>
                VMS
            </div>
            <div class="top-links">
                <a href="#features">Features</a>
                <a href="login.php" class="btn-outline"><i class="fas fa-lock"></i> Sign In</a>
                <a href="login.php" class="btn-primary"><i class="fas fa-arrow-right"></i> Get Started</a>
            </div>
        </div>

        <section class="hero">
            <div class="hero-content" data-aos="fade-right" data-aos-duration="800">
                <h1>Streamline Your <span class="highlight">Visitor Experience</span></h1>
                <p>A modern, secure visitor management system for professional environments. Track, manage, and report on all visitor activity in real time.</p>
                <div class="hero-buttons">
                    <a href="login.php" class="btn-primary">
                        <i class="fas fa-arrow-right"></i> Get Started
                    </a>
                    <a href="login.php" class="btn-outline">
                        <i class="fas fa-lock"></i> Sign In
                    </a>
                </div>
            </div>
            <div class="hero-image" data-aos="fade-left" data-aos-duration="800" data-aos-delay="100">
                <div class="hero-illustration">
                    <div class="ill-header">
                        <div class="ill-brand"><i class="fas fa-building"></i> Reception</div>
                        <div class="ill-icons">
                            <i class="fas fa-search"></i>
                            <i class="fas fa-bell"></i>
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                    <div class="ill-reception">
                        <div class="desk-icon"><i class="fas fa-user-tie"></i></div>
                        <div class="desk-info">
                            <div class="name">Reception Desk</div>
                            <div class="role">Front Office</div>
                        </div>
                        <span class="desk-status"><i class="fas fa-circle" style="font-size:0.4rem;margin-right:4px;vertical-align:middle"></i> Open</span>
                    </div>
                    <div class="ill-stats">
                        <div class="ill-stat">
                            <div class="num" id="counterToday">0</div>
                            <div class="lbl">Today</div>
                        </div>
                        <div class="ill-stat">
                            <div class="num" id="counterInside">0</div>
                            <div class="lbl">Inside</div>
                        </div>
                        <div class="ill-stat">
                            <div class="num" id="counterTotal">0</div>
                            <div class="lbl">Total</div>
                        </div>
                    </div>
                    <div class="ill-visitor-row">
                        <div class="v-avatar">JS</div>
                        <div class="v-info">
                            <div class="v-name">John Smith</div>
                            <div class="v-host">Meeting with Sarah Chen</div>
                        </div>
                        <span class="v-badge checked-in">Checked In</span>
                    </div>
                    <div class="ill-visitor-row">
                        <div class="v-avatar">AK</div>
                        <div class="v-info">
                            <div class="v-name">Alice Kim</div>
                            <div class="v-host">Interview - HR Dept</div>
                        </div>
                        <span class="v-badge pending">Pending</span>
                    </div>
                    <div class="ill-visitor-row">
                        <div class="v-avatar">MR</div>
                        <div class="v-info">
                            <div class="v-name">Mike Roberts</div>
                            <div class="v-host">Delivery - Receiving</div>
                        </div>
                        <span class="v-badge checked-in">Checked In</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="features" id="features">
            <h2 data-aos="fade-up">Everything You Need</h2>
            <p data-aos="fade-up" data-aos-delay="50">Powerful tools to manage visitors from arrival to departure.</p>
            <div class="feature-grid">
                <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="icon"><i class="fas fa-sign-in-alt"></i></div>
                    <h3>Check-In / Check-Out</h3>
                    <p>Fast, digital check-in with badge printing and automatic host notification.</p>
                </div>
                <div class="feature-card" data-aos="fade-up" data-aos-delay="150">
                    <div class="icon"><i class="fas fa-chart-bar"></i></div>
                    <h3>Real-Time Dashboard</h3>
                    <p>Live visitor statistics, traffic charts, and quick access to key actions.</p>
                </div>
                <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <h3>Visitor Management</h3>
                    <p>Full visitor profiles with search, filtering, sort, and bulk operations.</p>
                </div>
                <div class="feature-card" data-aos="fade-up" data-aos-delay="250">
                    <div class="icon"><i class="fas fa-history"></i></div>
                    <h3>Activity Log</h3>
                    <p>Complete audit trail of all visitor and admin actions for compliance.</p>
                </div>
                <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="icon"><i class="fas fa-shield-alt"></i></div>
                    <h3>Secure Access</h3>
                    <p>Role-based permissions, remember-me tokens, and encrypted sessions.</p>
                </div>
                <div class="feature-card" data-aos="fade-up" data-aos-delay="350">
                    <div class="icon"><i class="fas fa-search"></i></div>
                    <h3>Advanced Search</h3>
                    <p>Quickly find any visitor by name, phone, email, date, or status.</p>
                </div>
            </div>
        </section>

        <div class="footer" data-aos="fade-up">
            &copy; <?php echo date('Y'); ?> Visitor Management System. All rights reserved.
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 700,
            once: true,
            offset: 60
        });

        function animateCounter(el, target, duration) {
            const start = 0;
            const startTime = performance.now();
            function step(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = Math.floor(start + (target - start) * eased);
                if (progress < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        }

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    animateCounter(document.getElementById('counterToday'), 28, 1200);
                    animateCounter(document.getElementById('counterInside'), 12, 1200);
                    animateCounter(document.getElementById('counterTotal'), 143, 1200);
                    observer.disconnect();
                }
            });
        }, { threshold: 0.5 });

        document.addEventListener('DOMContentLoaded', function() {
            const heroImage = document.querySelector('.hero-image');
            if (heroImage) observer.observe(heroImage);
        });
    </script>
</body>
</html>
