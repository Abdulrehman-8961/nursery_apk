<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title>NurseryFlow — Nursery Management Software for Early Years Teams</title>
    <meta name="description"
        content="NurseryFlow is the all-in-one nursery management platform for early years teams. Manage children, staff, observations, attendance, and billing in one simple system." />
    <meta name="keywords"
        content="nursery management software, early years software, nursery admin system, childcare software, EYFS observations, nursery attendance, nursery billing" />
    <meta name="robots" content="index, follow" />
    <meta name="author" content="NurseryFlow" />
    <link rel="canonical" href="https://nurseryflow.org/" />

    <meta property="og:type" content="website" />
    <meta property="og:url" content="https://nurseryflow.org" />
    <meta property="og:title" content="NurseryFlow — Nursery Management Software for Early Years Teams" />
    <meta property="og:description"
        content="A practical nursery management platform for early years teams. Manage children, staff, observations, attendance, and billing from one place." />
    <meta property="og:image" content="https://nurseryflow.orgog-image.jpg" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="NurseryFlow — Nursery Management Software" />
    <meta name="twitter:description" content="Simple nursery management software for early years teams." />
    <meta name="twitter:image" content="https://nurseryflow.orgog-image.jpg" />

    <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@type": "SoftwareApplication",
    "name": "NurseryFlow",
    "applicationCategory": "BusinessApplication",
    "operatingSystem": "Web",
    "description": "NurseryFlow is nursery management software for early years teams, helping nurseries manage child records, staff, observations, attendance, and billing.",
    "url": "https://www.NurseryFlow.com",
    "provider": {
      "@type": "Organization",
      "name": "NurseryFlow",
      "url": "https://www.NurseryFlow.com"
    }
  }
  </script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            /* padding: 0; */
        }

        :root {
            --bg: #F7F6F2;
            --surface: #ffffff;
            --surface-soft: #f3efe6;
            --border: #e6dfd2;
            --text: #1f2a21;
            --muted: #667267;
            --green: #196f6a;
            --green-dark: #36503b;
            --green-soft: #edf4ee;
            --accent: #c59d5f;
            --shadow: 0 10px 30px rgba(31, 42, 33, 0.06);
            --radius: 18px;
            --container: 1180px;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            max-width: 100%;
            display: block;
        }

        .container {
            width: min(var(--container), calc(100% - 32px));
            margin: 0 auto;
        }

        /* Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: ##F7F6F2;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(230, 223, 210, 0.8);
        }

        .header-inner {
            min-height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            font-size: 1.1rem;
            color: var(--text);
        }

        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--green);
            display: grid;
            place-items: center;
            color: #fff;
            flex-shrink: 0;
        }

        .brand-mark svg {
            width: 20px;
            height: 20px;
            fill: currentColor;
        }

        .brand span {
            color: var(--green);
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .header-nav a {
            font-size: 0.95rem;
            color: var(--muted);
            font-weight: 500;
        }

        .header-nav a:hover {
            color: var(--text);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 12px;
            padding: 12px 18px;
            font-size: 0.95rem;
            font-weight: 600;
            border: 1px solid transparent;
            transition: 0.2s ease;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-outline {
            border-color: var(--border);
            background: transparent;
            color: var(--text);
        }

        .btn-outline:hover {
            background: #fff;
        }

        .btn-primary {
            background: var(--green);
            color: #fff;
            box-shadow: 0 6px 18px rgba(76, 107, 82, 0.18);
        }

        .btn-primary:hover {
            background: var(--green-dark);
        }

        /* Hero */
        .hero {
            padding: 72px 0 48px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 48px;
            align-items: center;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--green);
            background: var(--green-soft);
            border: 1px solid #dfeadf;
            border-radius: 999px;
            padding: 8px 14px;
            margin-bottom: 18px;
        }

        .eyebrow-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--green);
            flex-shrink: 0;
        }

        .hero h1 {
            font-size: clamp(2.4rem, 5vw, 4.4rem);
            line-height: 1.05;
            letter-spacing: -0.03em;
            margin-bottom: 18px;
            max-width: 720px;
        }

        .hero h1 .soft {
            color: var(--green);
        }

        .hero p {
            font-size: 1.05rem;
            color: var(--muted);
            max-width: 620px;
            margin-bottom: 28px;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 26px;
        }

        .hero-note {
            font-size: 0.92rem;
            color: var(--muted);
        }

        .hero-note strong {
            color: var(--text);
            font-weight: 600;
        }

        /* Dashboard mockup */
        .mockup {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .mockup-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 18px;
            border-bottom: 1px solid var(--border);
            background: #fcfbf8;
        }

        .mockup-dots {
            display: flex;
            gap: 7px;
        }

        .mockup-dots span {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #d9d2c5;
        }

        .mockup-title {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--muted);
        }

        .mockup-body {
            padding: 20px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
            margin-bottom: 18px;
        }

        .summary-card {
            background: var(--surface-soft);
            border: 1px solid #ebe3d6;
            border-radius: 16px;
            padding: 16px;
        }

        .summary-card small {
            display: block;
            font-size: 0.78rem;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .summary-card strong {
            display: block;
            font-size: 1.5rem;
            line-height: 1.1;
            color: var(--text);
        }

        .panel {
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px;
            background: #fff;
        }

        .panel+.panel {
            margin-top: 14px;
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .panel-head h3 {
            font-size: 0.95rem;
            font-weight: 700;
        }

        .panel-head span {
            font-size: 0.78rem;
            color: var(--muted);
        }

        .activity-list {
            display: grid;
            gap: 10px;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-top: 1px solid #f0ebe2;
        }

        .activity-item:first-child {
            border-top: none;
            padding-top: 0;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--green-soft);
            color: var(--green-dark);
            display: grid;
            place-items: center;
            font-size: 0.8rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        .activity-copy {
            min-width: 0;
        }

        .activity-copy strong {
            display: block;
            font-size: 0.9rem;
            line-height: 1.3;
        }

        .activity-copy span {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .tag {
            margin-left: auto;
            flex-shrink: 0;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--green-dark);
            background: var(--green-soft);
            border-radius: 999px;
            padding: 6px 10px;
        }

        /* Feature section */
        .section {
            padding: 34px 0 76px;
        }

        .section-head {
            max-width: 760px;
            margin-bottom: 28px;
        }

        .section-head h2 {
            font-size: clamp(1rem, 2.5vw, 2rem);
            line-height: 1.15;
            margin-bottom: 10px;
            letter-spacing: -0.02em;
        }

        .section-head p {
            color: var(--muted);
            font-size: 1rem;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
        }

        .feature-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 4px 14px rgba(31, 42, 33, 0.03);
        }

        .feature-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: var(--green-soft);
            display: grid;
            place-items: center;
            margin-bottom: 14px;
            color: var(--green);
        }

        .feature-icon svg {
            width: 22px;
            height: 22px;
            fill: currentColor;
        }

        .feature-card h3 {
            font-size: 1.05rem;
            line-height: 1.3;
            margin-bottom: 8px;
        }

        .feature-card p {
            color: var(--muted);
            font-size: 0.92rem;
        }

        /* CTA block */
        .cta-block {
            padding-bottom: 80px;
        }

        .cta-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 34px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            box-shadow: var(--shadow);
        }

        .cta-copy h2 {
            font-size: clamp(1.6rem, 3vw, 2.3rem);
            line-height: 1.15;
            margin-bottom: 10px;
            letter-spacing: -0.02em;
        }

        .cta-copy p {
            color: var(--muted);
            max-width: 640px;
        }

        .cta-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Footer */
        .site-footer {
            border-top: 1px solid var(--border);
            padding: 24px 0 40px;
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }

        .footer-copy {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .footer-links {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .footer-links a:hover {
            color: var(--text);
        }

        /* Responsive */
        @media (max-width: 1050px) {

            .hero-grid,
            .feature-grid {
                grid-template-columns: 1fr 1fr;
            }

            .cta-card {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 820px) {
            .header-nav {
                display: none;
            }

            .hero {
                padding-top: 48px;
            }

            .hero-grid {
                grid-template-columns: 1fr;
            }

            .feature-grid {
                grid-template-columns: 1fr 1fr;
            }

            .header-inner {
                min-height: 72px;
            }
        }

        @media (max-width: 560px) {
            .container {
                width: min(var(--container), calc(100% - 20px));
            }

            .header-actions {
                gap: 8px;
            }

            .btn {
                padding: 11px 14px;
                font-size: 0.9rem;
            }

            .summary-grid,
            .feature-grid {
                grid-template-columns: 1fr;
            }

            .hero-actions,
            .cta-actions {
                width: 100%;
            }

            .hero-actions .btn,
            .cta-actions .btn {
                width: 100%;
            }

            .cta-card {
                padding: 24px 18px;
            }
        }

        .mb-1 {
            margin-bottom: .5rem;
        }

        .mb-2 {
            margin-bottom: 1rem;
        }

        .text-primary {
            color: var(--green);
        }
    </style>
</head>

<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ url('/') }}" class="brand" aria-label="NurseryFlow Home">
                Nursery<span>Flow</span>
            </a>

            <nav class="header-nav" aria-label="Main navigation">
                <a href="#features">Features</a>
            </nav>

            <div class="header-actions">
                <a href="{{ url('login') }}" class="btn btn-outline">Sign in</a>
                <a href="{{ url('register') }}" class="btn btn-primary">Get started</a>
            </div>
        </div>
    </header>

    <main>

        <section class="section" id="features">
            <div class="container">
                <div class="section-head">

                    <div class="mb-2">
                        <p class="mb-2">
                            Effective Date: 17 - March - 2026 
                        </p>
                        <p class="mb-1">
                            Welcome to Nursery Flow. By accessing or using our website and services, you agree to comply with and be bound by these Terms of Use.
                        </p>
                        <p>If you do not agree with these terms, you must not use our website or services.</p>
                    </div>

                    <div class="mb-2">
                        <h2>1. About Nursery Flow</h2>
                        <p>Nursery Flow provides digital tools and services designed to support nurseries, early years providers, and childcare professionals.
                        </p>
                    </div>


                    <div class="mb-2">
                        <h2>2. Eligibility</h2>
                        <p>By using our services, you confirm that:</p>
                        <ul style="list-style: none; padding: 0px 20px;">
                          <li>- You are at least 18 years old, or using the service under the supervision of a responsible organisation</li>
                            <li>- You are authorised to act on behalf of your nursery or organisation </li>
                        </ul>
                    </div>
                   

                    <div class="mb-2">
                        <h2>3. Use of the Service</h2>
                    
                        <p>You agree to use Nursery Flow only for lawful purposes. You must not:</p>
                        <ul style="list-style: none; padding: 0px 20px;">
                            <li>- Use the platform in any way that breaches applicable laws or regulations</li>
                            <li>- Upload or share false, harmful, or inappropriate content</li>
                            <li>- Attempt to gain unauthorised access to systems or data</li>
                            <li>- Interfere with the security or functionality of the platform </li>
                        </ul>
                    </div>

                    <div class="mb-2">
                        <h2>4. User Accounts</h2>
                        <p>If you create an account:</p>
                        <ul style="list-style: none; padding: 0px 20px;">
                            <li>- You are responsible for maintaining the confidentiality of your login details</li>
                            <li>- You must ensure that all information provided is accurate and up to date</li>
                            <li>- You are responsible for all activity under your account</li>
                        </ul>
                        <p>We reserve the right to suspend or terminate accounts that violate these terms.</p>
                    </div>

                    <div class="mb-2">
                        <h2>5. Data and Content</h2>
                        <ul style="list-style: none; padding: 0px 20px;">
                            <li>- You retain ownership of the data you upload to Nursery Flow </li>
                            <li>- By using the platform, you grant us a licence to store, process, and use your data to provide our services</li>
                            <li>- You are responsible for ensuring you have the right to use and share any data, including children’s data</li>
                        </ul>
                    </div>

                    <div class="mb-2">
                        <h2>6. Safeguarding and Compliance</h2>
                        <p>Nursery Flow is designed to support early years settings, but:</p>
                        <ul style="list-style: none; padding: 0px 20px;">
                            <li>- You remain fully responsible for safeguarding, compliance, and record-keeping obligations </li>
                            <li>- You must ensure appropriate parental consent is obtained where required </li>
                        </ul>
                    </div>
                    
                    <div class="mb-2">
                        <h2>7. Intellectual Property</h2>
                        <p>All content on the Nursery Flow website, including:</p>
                        <ul style="list-style: none; padding: 0px 20px;">
                            <li>- Text </li>
                            <li>- Design </li>
                            <li>- Logos </li>
                            <li>- Software </li>
                        </ul>
                        <p>is owned by or licensed to Nursery Flow and is protected by intellectual property laws.</p>
                        <p>You may not copy, reproduce, or distribute any content without permission.</p>
                    </div>
                    <div class="mb-2">
                        <h2> 8. Service Availability</h2>
                        <p>We aim to provide a reliable service but do not guarantee:</p>
                        <ul class="mb-2" style="list-style: none; padding: 0px 20px;">
                            <li>- Continuous availability </li>
                            <li>- Error-free operation </li>
                        </ul>
                        <p>We may update, suspend, or discontinue parts of the service at any time.</p>
                    </div>
                    <div class="mb-2">
                        <h2>9. Limitation of Liability</h2>
                        <p class="mb-1">To the fullest extent permitted by law:</p>
                        <ul class="mb-2" style="list-style: none; padding: 0px 20px;">
                            <li>- Nursery Flow shall not be liable for any indirect, incidental, or consequential damages </li>
                            <li>- We are not responsible for loss of data, business interruption, or reliance on the platform </li>
                        </ul>
                        <p>Nothing in these terms excludes liability where it would be unlawful to do so.</p>
                    </div>
                    <div class="mb-2">
                        <h2>10. Termination</h2>

                        <p>We may suspend or terminate your access if:</p>
                        <ul class="mb-2" style="list-style: none; padding: 0px 20px;">
                            <li>- You breach these terms </li>
                            <li>- We are required to do so by law </li>
                            <li>- We discontinue the service</li>
                        </ul>
                        <p>You may stop using the service at any time.</p>
                    </div>
                    <div class="mb-2">
                        <h2>11. Links to Other Websites</h2>
                        <p>Our website may contain links to third-party websites. We are not responsible for their content or privacy practices.</p>
                    </div>
                    <div class="mb-2">
                        <h2>12. Changes to These Terms</h2>
                        <p>We may update these Terms of Use from time to time. Continued use of the website means you accept any updated terms.</p>
                    </div>
                    <div class="mb-2">
                        <h2>13. Governing Law</h2>
                        <p>These Terms of Use are governed by the laws of England and Wales.</p>
                        <p>If you have any questions about these Terms, please contact:</p>
                    </div>
                    <div class="mb-2">
                        <h3>Nursery Flow</h3>
                        <p class="mb-2">Email: <a href="mailto:info@nurseryflow.org" class="text-primary">info@nurseryflow.org</a>
                        </p>
                        <p>Address: 74 - 80 Markfield Road </p>
                        <p>London</p>
                        <p>N15 4QF</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-copy">
                &copy; <span id="year"></span> NurseryFlow. Built for early years teams.
            </p>

            <nav class="footer-links" aria-label="Footer navigation">
                <a href="{{ url('privacy') }}">Privacy Policy</a>
                <a href="{{ url('terms') }}">Terms of Use</a>
                <a href="{{ url('login') }}">Sign in</a>
                <a href="{{ url('register') }}">Register</a>
            </nav>
        </div>
    </footer>

    <script>
        document.getElementById("year").textContent = new Date().getFullYear();
    </script>
</body>

</html>
