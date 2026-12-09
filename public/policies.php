<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>System Policies — Agricore</title>
  <style>
    /* Simple agriculture-themed styling */
    :root{
      --bg:#f6fbf3;
      --card:#ffffff;
      --accent:#2f8f3b;
      --accent-2:#6fbf4b;
      --muted:#6b6b6b;
      --radius:12px;
      font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
    }
    html,body{height:100%}
    body{
      margin:0;
      background: linear-gradient(180deg, var(--bg) 0%, #eef7ea 100%);
      padding:28px;
      color:#163618;
      -webkit-font-smoothing:antialiased;
    }
    .container{
      max-width:980px;
      margin:0 auto;
      background:var(--card);
      border-radius:var(--radius);
      box-shadow: 0 8px 30px rgba(20,40,20,0.06);
      overflow:hidden;
    }
    header{
      padding:28px 32px;
      display:flex;
      gap:18px;
      align-items:center;
      border-bottom:1px solid rgba(20,40,20,0.05);
      background: linear-gradient(90deg, rgba(47,143,59,0.06), rgba(111,191,75,0.03));
    }
    .logo {
      width:64px;
      height:64px;
      border-radius:10px;
      background:linear-gradient(135deg,var(--accent),var(--accent-2));
      display:flex;
      align-items:center;
      justify-content:center;
      color:white;
      font-weight:700;
      font-size:18px;
      box-shadow:0 6px 18px rgba(47,143,59,0.18);
    }
    header h1{ margin:0; font-size:20px;}
    header p{ margin:0; color:var(--muted); font-size:13px;}
    main{ padding:28px 32px; line-height:1.6;}
    h2{ color:var(--accent); margin-top:18px; margin-bottom:8px; font-size:18px;}
    p.lead{ color:var(--muted); margin-top:6px; margin-bottom:18px;}
    section.policy{
      border-left:4px solid rgba(47,143,59,0.07);
      padding:16px 18px;
      background:linear-gradient(180deg, rgba(240,255,240,0.7), transparent);
      border-radius:8px;
      margin-bottom:14px;
    }
    ul{ margin:10px 0 0 20px;}
    footer{
      padding:16px 32px;
      display:flex;
      gap:12px;
      align-items:center;
      justify-content:space-between;
      border-top:1px solid rgba(20,40,20,0.04);
      background:#fbfff9;
    }
    .ack {
      display:flex;
      gap:10px;
      align-items:center;
    }
    .btn{
      background:var(--accent);
      color:white;
      border:none;
      padding:10px 14px;
      border-radius:10px;
      cursor:pointer;
      font-weight:600;
      box-shadow: 0 6px 16px rgba(47,143,59,0.12);
    }
    .btn:disabled{
      opacity:0.5;
      cursor:not-allowed;
      box-shadow:none;
    }
    small{ color:var(--muted); font-size:12px; }
    .policy-meta { display:flex; gap:12px; align-items:center; color:var(--muted); font-size:13px; }
    .pill { background: rgba(47,143,59,0.08); padding:6px 10px; border-radius:999px; font-size:13px; color:var(--accent); }
    /* responsive */
    @media (max-width:640px){
      header{ flex-direction:column; align-items:flex-start; gap:8px; }
      footer{ flex-direction:column; align-items:stretch; gap:10px; }
    }
  </style>
</head>
<body>
  <div class="container" role="document" aria-labelledby="title">
    <header>
      <div class="logo" aria-hidden="true">AG</div>
      <div>
        <h1 id="title">Agricore — System Policies</h1>
        <p class="lead">Clear guidelines for using the Agriculture Database Management System (Agricore).</p>
      </div>
      <div style="margin-left:auto;text-align:right" class="policy-meta" aria-hidden="true">
        <div class="pill">Version 1.0</div>
        <div>Effective: <strong id="effectiveDate">October 31, 2025</strong></div>
      </div>
    </header>

    <main>
      <section class="policy" aria-labelledby="usageTitle">
        <h2 id="usageTitle">System Usage Policy</h2>
        <p>Purpose: Agricore is used to register, profile, and manage farmer data for program planning and distribution of agricultural inputs.</p>
        <ul>
          <li>Authorized users only. Accounts are assigned to staff and partners; sharing credentials is prohibited.</li>
          <li>Keep information accurate — users entering data are responsible for the correctness of records they submit.</li>
          <li>Do not attempt to bypass access controls, alter system logs, or insert fraudulent data.</li>
          <li>Report system issues to the administrator immediately.</li>
        </ul>
      </section>

      <section class="policy" aria-labelledby="privacyTitle">
        <h2 id="privacyTitle">Privacy Policy (Summary)</h2>
        <p>We collect farmer and project data necessary to deliver services. This is a summary — consult the full privacy policy for legal details.</p>
        <ul>
          <li><strong>Data collected:</strong> names, contact info, RSBSA numbers, location (province/municipality/barangay), farm profile, and distribution records.</li>
          <li><strong>Use of data:</strong> program planning, beneficiary verification, reporting to authorized agencies.</li>
          <li><strong>Access:</strong> Only authorized staff and assigned partners can access identifiable data.</li>
          <li><strong>Retention:</strong> Data is retained per agency rules; ask the administrator for retention schedule details.</li>
          <li><strong>Security:</strong> We use role-based access, encrypted connections (HTTPS), and periodic backups. Users must protect their credentials.</li>
        </ul>
      </section>

      <section class="policy" aria-labelledby="termsTitle">
        <h2 id="termsTitle">Terms &amp; Conditions (Key Points)</h2>
        <ul>
          <li>By using Agricore, you agree to follow these policies and to use the system for official purposes only.</li>
          <li>Users are responsible for actions performed using their accounts. Notify admin immediately if your account is compromised.</li>
          <li>The system owner may modify, suspend, or terminate access for policy violations.</li>
          <li>Users must complete periodic training and data quality checks when requested by the administrator.</li>
        </ul>
      </section>

      <section class="policy" aria-labelledby="disclaimerTitle">
        <h2 id="disclaimerTitle">Disclaimer</h2>
        <p>The system and its reports are provided "as is". While we aim for accuracy, users must verify critical data (e.g., beneficiary lists) before use in formal decisions. The system operator is not liable for decisions made solely on unverified output.</p>
      </section>

      <section class="policy" aria-labelledby="helpTitle">
        <h2 id="helpTitle">Help, Reporting &amp; Contacts</h2>
        <p>If you encounter data errors, security incidents, or technical issues:</p>
        <ul>
          <li>Report to your system administrator or helpdesk.</li>
          <li>Include details: affected record IDs, screenshots, timestamps, and user account.</li>
          <li>For privacy questions, contact the Data Protection Officer (DPO) at: <em>dpo@example.org</em> (replace with real contact).</li>
        </ul>
      </section>

      <section class="policy" aria-labelledby="ackTitle">
        <h2 id="ackTitle">Acknowledgment</h2>
        <p>Please read the policies above. Checking the acknowledgment and clicking <strong>I Agree</strong> records your acceptance and that you understand your duties as a system user.</p>

        <div style="margin-top:12px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
          <label style="display:flex;gap:10px;align-items:center;">
            <input id="ackCheckbox" type="checkbox" />
            <span>I have read, understood, and agree to follow these policies.</span>
          </label>

          <button id="agreeBtn" class="btn" disabled>I Agree</button>

          <button id="downloadBtn" class="btn" style="background:transparent;color:var(--accent);border:1px solid var(--accent);box-shadow:none;">
            Download (PDF/Print)
          </button>
        </div>

        <p style="margin-top:10px;"><small>Note: Acceptance will be saved to this browser. Administrators can also require acceptance on first login.</small></p>
      </section>
    </main>

    <footer>
      <div>
        <small>Last updated: <span id="lastUpdated">October 31, 2025</span></small>
      </div>
      <div style="display:flex;gap:12px;align-items:center;">
        <small>Policy ID: <strong>AG-PLCY-001</strong></small>
      </div>
    </footer>
  </div>

  <script>
    // Simple client-side logic: enable button when checkbox checked; save to localStorage; print/download handler.
    (function(){
      const checkbox = document.getElementById('ackCheckbox');
      const agreeBtn = document.getElementById('agreeBtn');
      const downloadBtn = document.getElementById('downloadBtn');

      // Load effective/last updated dates if needed (server can replace placeholders)
      // Example: set effective date to today if absent
      const effectiveEl = document.getElementById('effectiveDate');
      const lastEl = document.getElementById('lastUpdated');

      // Toggle button
      checkbox.addEventListener('change', () => {
        agreeBtn.disabled = !checkbox.checked;
      });

      // On agree, save acceptance timestamp and user agent to localStorage.
      agreeBtn.addEventListener('click', () => {
        const acceptance = {
          acceptedAt: new Date().toISOString(),
          userAgent: navigator.userAgent || null
        };
        try {
          localStorage.setItem('agricore_policy_acceptance', JSON.stringify(acceptance));
          agreeBtn.textContent = 'Accepted ✓';
          agreeBtn.disabled = true;
          checkbox.disabled = true;
          alert('Thank you — your acceptance has been recorded on this device.');
        } catch (err) {
          console.error(err);
          alert('Unable to save acceptance locally. Please contact your administrator to record acceptance.');
        }
      });

      // Print/download handler (opens print dialog)
      downloadBtn.addEventListener('click', () => {
        // We will open the print dialog. Admins can replace this with server-side PDF generation.
        window.print();
      });

      // Pre-check if already accepted
      try {
        const existing = localStorage.getItem('agricore_policy_acceptance');
        if (existing) {
          agreeBtn.textContent = 'Accepted ✓';
          agreeBtn.disabled = true;
          checkbox.checked = true;
          checkbox.disabled = true;
        }
      } catch(e){ /* ignore */ }
    })();
  </script>
</body>
</html>
