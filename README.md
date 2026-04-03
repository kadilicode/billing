# Kadili Hotspot v2.0 — Installation Guide

Automated Network Management & Billing SaaS for MikroTik hotspots.

---

## Requirements

- PHP 8.0+ (8.3 recommended)
- MySQL 5.7+ or MariaDB 10.4+
- Apache/Nginx with mod_rewrite
- Composer (for RouterOS API library)
- cURL extension enabled

---

## Installation Steps

### 1. Upload Files

Upload the entire `kadili-hotspot/` folder to your server's `public_html` (or web root).

### 2. Install RouterOS API Library

SSH into your server and run:

```bash
cd /path/to/kadili-hotspot
composer install
```

Or install manually:
```bash
composer require evilfreelancer/routeros-api-php
```

### 3. Create Database

In cPanel (or phpMyAdmin):
1. Create a new MySQL database (e.g. `kadili_hotspot`)
2. Create a database user and assign full privileges
3. Import the file: `installer/schema.sql`

### 4. Configure Database

Edit `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'kadili_hotspot');   // Your DB name
define('DB_USER', 'your_db_user');     // Your DB user
define('DB_PASS', 'your_db_pass');     // Your DB password

define('APP_URL', 'https://yourdomain.com');  // Your domain (no trailing slash)
define('SECRET_KEY', 'change_this_secret');   // Change to random string
```

### 5. Set Folder Permissions

```bash
chmod 755 /path/to/kadili-hotspot
chmod 644 /path/to/kadili-hotspot/includes/config.php
```

### 6. Login to Admin

URL: `https://yourdomain.com/login.php`

- **Email:** `Kadiliy17@gmail.com`
- **Password:** `Kadili@123`

**Change these credentials immediately after first login!**

---

## Configuration (Admin Settings)

Go to **Settings** tab in the admin panel:

### Payment Gateways
- Enable PalmPesa, enter API token and set callback URL:
  `https://yourdomain.com/api/callback_palmpesa.php`

### Beem SMS
- API Key: `f8d1f94c2e0c105e`
- Secret Key: (already pre-filled)
- Sender ID: Max 11 characters (e.g. `KadiliNet`)
- Enable toggle to activate

### OTP
- API Key: `e7290c98483303bf`
- Secret Key: (already pre-filled)
- Enable to require phone verification on registration
- Enable "Hotspot OTP Gate" to require OTP before buying on captive portal

---

## Captive Portal

For each hotspot router, the captive portal URL is:
```
https://yourdomain.com/captive/?r={ROUTER_ID}
```

In MikroTik Hotspot settings, set the login page to point to this URL.

**Walled Garden** — add these to your MikroTik walled garden:
- `yourdomain.com`
- `fonts.googleapis.com`
- `cdnjs.cloudflare.com`
- `i.ibb.co`

---

## Onboarding a Router

1. Login → Routers → Add Router → Enter name
2. **Step 1**: Enter router IP, API credentials, VPN type
3. Copy the auto-generated MikroTik script and paste into Winbox terminal
4. **Step 2**: System fetches interfaces automatically — select WAN and LAN ports
5. **Step 3**: Review settings → Click "Deploy Hotspot"
   - Bridge, DHCP, NAT, Hotspot server all configured automatically

---

## Registration Fee Logic

| User Type        | Registration Fee | Monthly Fee |
|-----------------|-----------------|-------------|
| Regular Reseller | Tsh 150,000     | Tsh 12,000  |
| With Promo Code  | Tsh 0 (waived)  | Tsh 12,000  |

Promo codes can be created in **Admin → Promo Codes**.

---

## Cron Jobs (Recommended)

Add these cron jobs in cPanel:

```bash
# Check subscription expirations daily at 8am
0 8 * * * php /path/to/kadili-hotspot/cron/check_subscriptions.php

# Send daily reports at 9pm
0 21 * * * php /path/to/kadili-hotspot/cron/daily_reports.php
```

---

## Admin Credentials

- **Email:** Kadiliy17@gmail.com
- **Password:** Kadili@123
- **Phone:** 0618240534

---

## Support

- Email: kadiliy17@gmail.com
- Phone: 0618240534
# billing
# billing
