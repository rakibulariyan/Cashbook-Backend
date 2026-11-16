# CashBook One — Domain Email & DNS Configuration (barakwebsoft.com)

To ensure **100% inbox deliverability** for `noreply@barakwebsoft.com` without being marked as spam or rejected by Gmail, Yahoo, Microsoft Outlook, and corporate email servers, the following DNS records must be configured in the DNS management console for `barakwebsoft.com` (e.g., Cloudflare or Hostinger DNS).

---

## 1. SPF (Sender Policy Framework) Record

SPF specifies which mail servers are authorized to send email on behalf of `barakwebsoft.com`.

- **Type:** `TXT`
- **Host / Name:** `@` (or `barakwebsoft.com`)
- **Value / Content:**
  ```text
  v=spf1 include:_spf.mailhostbox.com include:spf.hostinger.com ip4:YOUR_VPS_IP ~all
  ```
  *(Replace `YOUR_VPS_IP` with the public static IP of the Hostinger VPS).*

---

## 2. DKIM (DomainKeys Identified Mail) Record

DKIM attaches a cryptographic digital signature to every email header sent by our server.

- **Type:** `TXT`
- **Host / Name:** `default._domainkey` (or selector specified by mail server)
- **Value / Content:**
  ```text
  v=DKIM1; k=rsa; p=MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA...YOUR_PUBLIC_KEY...IDAQAB
  ```
  *(Obtain the exact RSA 2048-bit public key from Hostinger Email / cPanel / Postfix DKIM setup).*

---

## 3. DMARC (Domain-based Message Authentication, Reporting, and Conformance) Record

DMARC tells receiving mail servers how to treat emails that fail SPF or DKIM checks, and where to send forensic reports.

- **Type:** `TXT`
- **Host / Name:** `_dmarc`
- **Value / Content:**
  ```text
  v=DMARC1; p=quarantine; rua=mailto:dmarc-reports@barakwebsoft.com; pct=100; sp=quarantine; aspf=r; adkim=r
  ```
  *(For initial setup, `p=none` can be used during testing, then upgraded to `p=quarantine` or `p=reject` once SPF and DKIM pass consistently).*

---

## 4. MX (Mail Exchange) Records

If not already configured for incoming replies or bounce processing:

- **Type:** `MX`
- **Host / Name:** `@`
- **Priority:** `10`
- **Value / Content:** `mx1.hostinger.com` (or primary mail server)

---

## 5. Verification Checklist

You can verify proper DNS propagation and alignment using:
1. `dig +short TXT barakwebsoft.com`
2. `dig +short TXT _dmarc.barakwebsoft.com`
3. [MXToolbox Email Health](https://mxtoolbox.com/emailhealth/barakwebsoft.com/)
4. [Mail-Tester](https://www.mail-tester.com/) (target score: 10/10)
