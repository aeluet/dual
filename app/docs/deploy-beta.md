# DUAL beta — Ubuntu zerbitzarian hedatzea

Irakasleek probak egiteko beta-instalazioa, IsardVDI makina batean (`isard@10.2.249.127`).
Datu-base hutsa; lehen administratzailea eskuz sortzen da, eta hortik gonbidatzen dira irakasleak.

| Fitxategia | Non exekutatzen da | Zertarako |
|---|---|---|
| `deploy/beta/provision.sh` | zerbitzarian, behin, `sudo` | PHP 8.4, MySQL, Nginx, Supervisor, Composer, TLS, cron, suebakia |
| `deploy/beta/deploy.sh` | Mac-ean | assetak konpilatu, kodea `rsync`, zerbitzariko pausoak abiarazi |
| `deploy/beta/server-deploy.sh` | zerbitzarian (`deploy.sh`-k deitua) | `.env` (lehen aldian), `composer`, `migrate`, `db:seed`, cacheak, langilea |
| `deploy/beta/create-admin.sh` | Mac-ean | lehen administratzailea + gonbidapen-esteka |

## 0. Aurrebaldintzak

- Mac-etik zerbitzarira SSH bidez iristea: `10.2.x.x` IsardVDI-ren sare pribatua da. **IsardVDI-ren VPNa (WireGuard) aktibatuta** edo ikastetxeko sarean egon behar da. Proba: `ssh isard@10.2.249.127 true`.
- SSH gakoa zerbitzarian: `ssh-copy-id isard@10.2.249.127`.
- `isard` erabiltzaileak `sudo` izan behar du.
- Mac-ean: Node (assetak konpilatzeko) eta `rsync`.

## 1. Zerbitzaria prestatu (behin)

```bash
scp app/deploy/beta/provision.sh isard@10.2.249.127:/tmp/
ssh -t isard@10.2.249.127 'sudo bash /tmp/provision.sh'
```

Zerbitzariaren IPa ez bada lehen interfazearena: `sudo SERVER_IP=10.2.249.127 bash /tmp/provision.sh`.

## 2. Kodea hedatu (eta eguneratu, beti komando bera)

```bash
app/deploy/beta/deploy.sh                    # isard@10.2.249.127 lehenetsia
```

Uneko lan-zuhaitza bidaltzen du (commit-eratu gabeko aldaketak barne): hedatu aurretik `main` garbi egotea gomendatzen da.
Lehen aldian `.env` sortzen du gako berriekin (`APP_KEY`, `DNI_HASH_KEY`, DB pasahitza). `.env` ez da inoiz gainidazten.

## 3. Lehen administratzailea

```bash
app/deploy/beta/create-admin.sh "Aitzol Elu" aelu@imaltuna.com
```

Gonbidapen-esteka inprimatzen du (7 egun). Ireki, pasahitza ezarri eta 2FA aktibatu (administratzaileentzat derrigorrezkoa).
Gainerako irakasleak aplikaziotik gonbidatzen dira, erabiltzaileen pantailatik (`https://10.2.249.127/admin/users`).

## 4. Posta (Google Workspace, aelu@imaltuna.com)

Google-k ez du pasahitz arrunta onartzen SMTPn: sortu **aplikazio-pasahitza** (Google kontua → Segurtasuna → 2 urratseko egiaztapena → Aplikazio-pasahitzak). Gero zerbitzarian:

```bash
ssh -t isard@10.2.249.127
cd /var/www/dual
sudo sed -i -e 's/^MAIL_MAILER=.*/MAIL_MAILER=smtp/' \
            -e 's/^MAIL_USERNAME=.*/MAIL_USERNAME=aelu@imaltuna.com/' \
            -e 's/^MAIL_FROM_ADDRESS=.*/MAIL_FROM_ADDRESS=aelu@imaltuna.com/' .env
sudo nano .env        # MAIL_PASSWORD=<aplikazio-pasahitza, hutsunerik gabe>
sudo -u www-data php artisan config:cache && sudo supervisorctl restart dual-worker
```

Posta konfiguratu arte (`MAIL_MAILER=log`), gonbidapenak `storage/logs/laravel-*.log` fitxategian geratzen dira; esteka hortik kopiatu daiteke.

## 5. HTTPS eta ziurtagiria

Aplikazioak HTTPS behartzen du eta saio-cookieak `Secure` dira (ADR-0017), beraz HTTP hutsean ez dabil.
Domeinurik ez dagoenez, ziurtagiria **autosinatua** da (IParentzat, 825 egun): irakasleek behin onartu behar dute nabigatzailearen abisua (*Aurreratua → Jarraitu*).
Helbidea: `https://10.2.249.127`.

## 6. Eguneroko eragiketak

| Zer | Komandoa (zerbitzarian, `/var/www/dual`) |
|---|---|
| Aplikazioaren log-ak | `sudo tail -f storage/logs/laravel-$(date +%F).log` |
| Ilara-langilea | `sudo supervisorctl status dual-worker` · log: `/var/log/dual-worker.log` |
| Zeregin programatuak | `sudo -u www-data php artisan schedule:list` |
| Mantentze-modua | `sudo -u www-data php artisan down` / `up` |
| DB babeskopia eskuz | `sudo mysqldump dual \| gzip > ~/dual-$(date +%F).sql.gz` |

## 7. Beta-ren mugak

- Purga (`DUAL_FEATURE_PURGE`) eta SSO (`DUAL_FEATURE_SSO`) itzalita, garapenean bezala.
- Ez dago babeskopia automatikorik (`docs/backups.md`): beta-n ez sartu ikasleen datu errealik DPOren onarpenik gabe.
- `APP_DEBUG=false`: erroreak ez dira pantailan ikusten; begiratu log-ak.
