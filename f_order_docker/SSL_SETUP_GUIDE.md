# SSL Certificate Setup Guide - Fix "Your connection is not private"

This guide will help you set up a trusted SSL certificate for your local Docker environment, eliminating the "Your connection is not private" warning in Chrome, Edge, and Firefox.

---

## 🎯 Quick Start (3 Steps)

### Step 1: Generate SSL Certificate

```bash
cd f_order_docker

# Run the certificate generator (Git Bash on Windows)
./generate_ssl_cert.sh
```

This creates:
- ✅ `ssl/localhost.crt` - Certificate file
- ✅ `ssl/localhost.key` - Private key
- ✅ `ssl/localhost.pfx` - Windows format (for manual install)

### Step 2: Install Certificate to Windows Trust Store

**Option A: Automatic (Recommended)**

Right-click on `install_ssl_cert_windows.bat` and select **"Run as Administrator"**

**Option B: Manual via PowerShell**

```powershell
# Open PowerShell as Administrator
cd f_order_docker
powershell -ExecutionPolicy Bypass -File .\install_ssl_cert_windows.ps1
```

**Option C: Manual via Windows Certificate Manager**

1. Double-click `ssl/localhost.pfx`
2. Choose "Local Machine" → Next
3. Keep default file location → Next
4. Leave password blank → Next
5. Select "Place all certificates in the following store"
6. Click "Browse" → Select "Trusted Root Certification Authorities"
7. Finish the wizard

### Step 3: Rebuild Docker & Restart Browser

```bash
cd f_order_docker

# Rebuild with new certificate
docker-compose build --no-cache app

# Restart services
docker-compose up -d

# Verify the container is using custom certificate
docker exec f_order_app ls -la /etc/apache2/ssl/
```

**Important:** Close and reopen your browser completely (not just the tab)

---

## ✅ Verification

### Test the Connection

```bash
# Open in your browser:
https://localhost:8070/

# Or test with curl:
curl -v https://localhost:8070/
```

You should see:
- ✅ No "Not Secure" warning
- ✅ Green padlock icon in the address bar
- ✅ Certificate shows "localhost" with valid date range

### Verify Certificate Details

**In Browser:**
1. Visit `https://localhost:8070/`
2. Click the padlock icon → "Connection is secure"
3. Click "Certificate is valid"
4. Should show:
   - Issued to: localhost
   - Issued by: localhost
   - Valid dates: Today to ~2 years from now

**Via Command Line:**

```bash
# Check certificate on Docker container
docker exec f_order_app openssl x509 -in /etc/apache2/ssl/localhost.crt -text -noout

# Check certificate in Windows store (PowerShell as Admin)
Get-ChildItem -Path Cert:\LocalMachine\Root | Where-Object { $_.Subject -like "*localhost*" }
```

---

## 🔧 Troubleshooting

### Still seeing "Not Secure" warning?

#### 1. Clear Browser Cache & Restart

```bash
# Chrome/Edge - Clear SSL State
chrome://net-internals/#sslchrome://restart
```

Or manually:
- Close ALL browser windows completely
- Open Task Manager and end any browser processes
- Reopen browser and try again

#### 2. Check Certificate is Installed in Windows

```powershell
# PowerShell (as Admin)
Get-ChildItem -Path Cert:\LocalMachine\Root | Where-Object { $_.Subject -like "*localhost*" }
```

Should show at least one certificate with Subject containing "localhost"

If not found, run `install_ssl_cert_windows.bat` again as Administrator.

#### 3. Check Docker is Using Custom Certificate

```bash
# Should show files dated recently (after you generated them)
docker exec f_order_app ls -la /etc/apache2/ssl/

# Should see output about "Using custom trusted SSL certificate"
docker logs f_order_app --tail=50 | grep -i ssl
```

If you see "Using default self-signed certificate", the volume mount may not be working:

```bash
# Check volume mount
docker inspect f_order_app | grep -A 5 "ssl"

# Rebuild with fresh mount
docker-compose down
docker-compose up -d
```

#### 4. Certificate Expired or Invalid

```bash
# Check expiration date
docker exec f_order_app openssl x509 -in /etc/apache2/ssl/localhost.crt -noout -dates

# If expired, regenerate
cd f_order_docker
rm -rf ssl/
./generate_ssl_cert.sh
# Then reinstall with install_ssl_cert_windows.bat
```

---

## 📋 Certificate Details

### What Gets Created?

| File | Purpose |
|------|---------|
| `ssl/localhost.crt` | Certificate file (public) |
| `ssl/localhost.key` | Private key (keep secure) |
| `ssl/localhost.pfx` | Windows format (for import) |
| `ssl/localhost.csr` | Certificate Signing Request |
| `ssl/openssl.cnf` | OpenSSL configuration |

### Certificate Includes

The certificate includes Subject Alternative Names (SAN) for:
- ✅ `localhost`
- ✅ `*.localhost`
- ✅ Your computer hostname (`dw20180726-009`)
- ✅ `*.local`
- ✅ IP: `127.0.0.1`
- ✅ IP: `::1` (IPv6 localhost)

This means it will work for:
- `https://localhost:8070/`
- `https://dw20180726-009:8070/`
- `https://127.0.0.1:8070/`

### Security Notes

⚠️ **Important Security Information:**

1. **For Local Development Only** - This certificate should ONLY be used for local development
2. **Private Key Security** - The `localhost.key` file should be kept secure (but this is localhost only)
3. **Not for Production** - Never use self-signed certificates in production
4. **Trust Store Impact** - You've added a certificate to Windows' trust store. This affects all applications on your computer.

To remove the certificate later:
```powershell
# PowerShell as Administrator
Get-ChildItem -Path Cert:\LocalMachine\Root | Where-Object { $_.Subject -like "*localhost*" } | Remove-Item
```

---

## 🔄 Updating/Renewing Certificate

Certificates are valid for 825 days (~2.25 years). To renew:

```bash
cd f_order_docker

# Remove old certificate from Windows (PowerShell as Admin)
Get-ChildItem -Path Cert:\LocalMachine\Root | Where-Object { $_.Subject -like "*localhost*" } | Remove-Item

# Delete old files
rm -rf ssl/

# Generate new certificate
./generate_ssl_cert.sh

# Install new certificate
# Right-click: install_ssl_cert_windows.bat → Run as Administrator

# Rebuild Docker
docker-compose build --no-cache app
docker-compose up -d

# Restart browser
```

---

## 🌐 Browser-Specific Notes

### Chrome/Edge (Chromium-based)

- Checks Windows Certificate Store ✅
- Should work immediately after installing certificate
- May need to restart browser completely
- Clear SSL state: `chrome://net-internals/#ssl`

### Firefox

Firefox uses its own certificate store by default (not Windows'). To make Firefox use Windows certificates:

1. Open Firefox
2. Go to `about:config`
3. Search for `security.enterprise_roots.enabled`
4. Set to `true`
5. Restart Firefox

Or manually import the certificate:
1. Settings → Privacy & Security → Certificates → View Certificates
2. Authorities tab → Import
3. Select `f_order_docker/ssl/localhost.crt`
4. Check "Trust this CA to identify websites"

### Safari (Mac)

Use Keychain Access to add certificate to System keychain and mark as trusted.

---

## 🎉 Success Checklist

After completing all steps, you should have:

- ✅ Generated SSL certificate files in `f_order_docker/ssl/`
- ✅ Certificate installed in Windows "Trusted Root Certification Authorities"
- ✅ Docker container rebuilt with new certificate
- ✅ Browser shows green padlock when visiting `https://localhost:8070/`
- ✅ No "Your connection is not private" warning

---

## 🆘 Still Having Issues?

Collect diagnostic information:

```bash
cd f_order_docker

# 1. Check certificate files exist
ls -la ssl/

# 2. Check Windows trust store (PowerShell as Admin)
Get-ChildItem -Path Cert:\LocalMachine\Root | Where-Object { $_.Subject -like "*localhost*" } | Format-List

# 3. Check Docker container
docker exec f_order_app cat /etc/apache2/ssl/localhost.crt

# 4. Check Apache SSL configuration
docker exec f_order_app cat /etc/apache2/sites-enabled/default-ssl.conf

# 5. Test SSL connection
curl -v https://localhost:8070/ 2>&1 | grep -i "certificate"

# 6. Check Docker logs
docker logs f_order_app | grep -i ssl
```

Share this output if you need further help.

---

## 📚 Additional Resources

- [OpenSSL Certificate Authority](https://jamielinux.com/docs/openssl-certificate-authority/)
- [Chrome Certificate Transparency](https://www.certificate-transparency.org/)
- [Windows Certificate Store Management](https://docs.microsoft.com/en-us/windows-server/administration/windows-commands/certutil)
- [Docker Secrets Management](https://docs.docker.com/engine/swarm/secrets/)
