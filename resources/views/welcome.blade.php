<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <title>NurseryFlow — Nursery Management Software for Early Years Teams</title>
  <meta
    name="description"
    content="NurseryFlow is the all-in-one nursery management platform for early years teams. Manage children, staff, observations, attendance, and billing in one simple system."
  />
  <meta
    name="keywords"
    content="nursery management software, early years software, nursery admin system, childcare software, EYFS observations, nursery attendance, nursery billing"
  />
  <meta name="robots" content="index, follow" />
  <meta name="author" content="NurseryFlow" />
  <link rel="canonical" href="https://nurseryflow.org/" />

  <meta property="og:type" content="website" />
  <meta property="og:url" content="https://nurseryflow.org" />
  <meta property="og:title" content="NurseryFlow — Nursery Management Software for Early Years Teams" />
  <meta
    property="og:description"
    content="A practical nursery management platform for early years teams. Manage children, staff, observations, attendance, and billing from one place."
  />
  <meta property="og:image" content="https://nurseryflow.orgog-image.jpg" />

  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="NurseryFlow — Nursery Management Software" />
  <meta
    name="twitter:description"
    content="Simple nursery management software for early years teams."
  />
  <meta name="twitter:image" content="https://nurseryflow.orgog-image.jpg" />

  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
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
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
  />

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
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
      background:##F7F6F2;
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

    .btn-apk {
      border-color: rgba(25, 111, 106, 0.18);
      background: #ffffff;
      color: var(--green);
      box-shadow: 0 8px 22px rgba(25, 111, 106, 0.1);
    }

    .btn-apk:hover {
      background: var(--green-soft);
      border-color: rgba(25, 111, 106, 0.32);
    }

    .btn svg {
      width: 18px;
      height: 18px;
      fill: none;
      stroke: currentColor;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
      flex-shrink: 0;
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

    .panel + .panel {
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
      font-size: clamp(1.7rem, 3vw, 2.5rem);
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
    <section class="hero">
      <div class="container hero-grid">
        <div class="hero-copy">
         

          <h1>
            One place to manage your
            <span class="soft">nursery day to day</span>
          </h1>

          <p>
            NurseryFlow helps early years teams keep everything organised — from child
            records and attendance to observations, staff, and billing. A practical
            platform built to save time and reduce admin.
          </p>

          <div class="hero-actions">
            <a href="{{ url('register') }}" class="btn btn-primary">Create account</a>
            <a href="{{ url('login') }}" class="btn btn-outline">Sign in</a>
            <a href="{{ url('nurseryflow.apk') }}" class="btn btn-apk" download>
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 3v11"></path>
                <path d="m7 10 5 5 5-5"></path>
                <path d="M5 21h14"></path>
              </svg>
              Download APK
            </a>
          </div>

          <p class="hero-note">
            <strong>Designed for nursery teams</strong> who want a cleaner, simpler
            way to stay on top of daily operations.
          </p>
        </div>

        <div class="mockup" aria-hidden="true">
          <div class="mockup-top">
            <div class="mockup-dots">
              <span></span><span></span><span></span>
            </div>
            <div class="mockup-title">NurseryFlow Dashboard</div>
          </div>

          <div class="mockup-body">
            <div class="summary-grid">
              <div class="summary-card">
                <small>Children enrolled</small>
                <strong>48</strong>
              </div>
              <div class="summary-card">
                <small>Staff on rota</small>
                <strong>12</strong>
              </div>
              <div class="summary-card">
                <small>Attendance today</small>
                <strong>94%</strong>
              </div>
              <div class="summary-card">
                <small>New observations</small>
                <strong>7</strong>
              </div>
            </div>

            <div class="panel">
              <div class="panel-head">
                <h3>Recent activity</h3>
                <span>Today</span>
              </div>

              <div class="activity-list">
                <div class="activity-item">
                  <div class="avatar">EM</div>
                  <div class="activity-copy">
                    <strong>Emma added an observation</strong>
                    <span>Lily R. · Communication and language</span>
                  </div>
                  <div class="tag">EYFS</div>
                </div>

                <div class="activity-item">
                  <div class="avatar">JT</div>
                  <div class="activity-copy">
                    <strong>James marked attendance</strong>
                    <span>Room 2 · Morning check-in completed</span>
                  </div>
                  <div class="tag">Register</div>
                </div>

                <div class="activity-item">
                  <div class="avatar">AD</div>
                  <div class="activity-copy">
                    <strong>Invoices prepared</strong>
                    <span>3 parent accounts ready to send</span>
                  </div>
                  <div class="tag">Billing</div>
                </div>
              </div>
            </div>

            <div class="panel">
              <div class="panel-head">
                <h3>Today at a glance</h3>
                <span>Overview</span>
              </div>
              <p style="color:#667267;font-size:0.92rem;">
                Keep attendance, child updates, observations and admin tasks together
                in one clear workspace.
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="section" id="features">
      <div class="container">
        <div class="section-head">
          <h2>Everything your nursery needs in one system</h2>
          <p>
            Built to support the daily work of managers, practitioners, and admin teams
            without making the software feel complicated.
          </p>
        </div>

        <div class="feature-grid">
          <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"></path>
              </svg>
            </div>
            <h3>Child records</h3>
            <p>
              Store profiles, contact details, notes, and key information securely in one place.
            </p>
          </article>

          <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"></path>
              </svg>
            </div>
            <h3>Attendance and staffing</h3>
            <p>
              Track daily attendance, manage room numbers, and keep staff rotas easier to follow.
            </p>
          </article>

          <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <path d="M9 21c0 .55.45 1 1 1h4c.55 0 1-.45 1-1v-1H9v1zm3-19C8.14 2 5 5.14 5 9c0 2.38 1.19 4.47 3 5.74V17c0 .55.45 1 1 1h6c.55 0 1-.45 1-1v-2.26c1.81-1.27 3-3.36 3-5.74 0-3.86-3.14-7-7-7z"></path>
              </svg>
            </div>
            <h3>EYFS observations</h3>
            <p>
              Record learning observations clearly and keep progress notes organised for staff and parents.
            </p>
          </article>

          <article class="feature-card">
            <div class="feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24">
                <path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"></path>
              </svg>
            </div>
            <h3>Billing and invoices</h3>
            <p>
              Keep parent billing straightforward with invoices, payment tracking, and less manual admin.
            </p>
          </article>
        </div>
      </div>
    </section>

    <section class="cta-block">
      <div class="container">
        <div class="cta-card">
          <div class="cta-copy">
            <h2>Ready to get started with NurseryFlow?</h2>
            <p>
              Sign in to your account or create a new one to start managing your nursery
              in one simple system.
            </p>
          </div>

          <div class="cta-actions">
            <a href="{{ url('register') }}" class="btn btn-primary">Create account</a>
            <a href="{{ url('login') }}" class="btn btn-outline">Sign in</a>
            <a href="{{ url('nurseryflow.apk') }}" class="btn btn-apk" download>
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 3v11"></path>
                <path d="m7 10 5 5 5-5"></path>
                <path d="M5 21h14"></path>
              </svg>
              Download APK
            </a>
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
