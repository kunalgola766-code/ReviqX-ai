# Third-Party Software & Asset Notices

Review Flow AI bundles or loads selected third-party open-source assets and libraries. Each component remains subject to its respective original license and copyright notice.

---

## 1. Bundled Frontend Assets

- **Font Awesome Free 6.5.0**
  - Location: `assets/css/font-awesome.min.css`, `assets/webfonts/fa-brands-400.woff2`, `assets/webfonts/fa-regular-400.woff2`, `assets/webfonts/fa-solid-900.woff2`
  - Copyright: Copyright (c) Fonticons, Inc.
  - Licenses: Icons (CC BY 4.0), Fonts (SIL OFL 1.1), Code (MIT License)
  - Reference: https://fontawesome.com/license/free

---

## 2. CDN-Referenced Libraries & Fonts

Depending on the page rendered, the frontend and admin panels load the following external assets via CDN:

- **Chart.js**
  - Purpose: Dashboard analytics charts (`pages/admin/dashboard.php`, `pages/admin/analytics.php`, `pages/business/dashboard.php`, `pages/business/analytics.php`)
  - License: MIT License
  - Reference: https://github.com/chartjs/Chart.js/blob/master/LICENSE.md

- **html2canvas**
  - Purpose: Printable flyer/QR export rendering
  - License: MIT License
  - Reference: https://github.com/niklasvh/html2canvas/blob/master/LICENSE

- **jsPDF**
  - Purpose: Client-side PDF generation for printable flyers
  - License: MIT License
  - Reference: https://github.com/parallax/jsPDF/blob/master/LICENSE

- **Bootstrap CSS & Bootstrap Icons** (used in payment/diagnostics views)
  - License: MIT License
  - Reference: https://github.com/twbs/bootstrap/blob/main/LICENSE

- **Google Fonts (`IBM Plex Sans`, `Plus Jakarta Sans`, `JetBrains Mono`, `Sora`, `Inter`)**
  - License: SIL Open Font License 1.1 (SIL OFL 1.1)
  - Reference: https://fonts.google.com/attribution
