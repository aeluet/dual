# DUAL beta — Ubuntu zerbitzarian hedatzea

Irakasleek probak egiteko beta-instalazioa, IsardVDI makina batean (`isard@10.2.249.127`).
Datu-base hutsa; lehen administratzailea eskuz sortzen da, eta hortik gonbidatzen dira irakasleak.

Kodea: <https://github.com/aeluet/dual> (publikoa). Zerbitzarian `/srv/dual` klona da, eta `/var/www/dual` → `/srv/dual/app` esteka (Nginx-en erroa: `/var/www/dual/public`).

| Fitxategia | Zertarako |
|---|---|
| `deploy/beta/provision.sh` | behin, `sudo`: PHP 8.4, MySQL, Nginx, Supervisor, Composer, Node 22, TLS, cron, suebakia eta errepositorioaren klona |
| `deploy/beta/server-deploy.sh` | hedatu/eguneratu, `sudo`: `.env` (lehen aldian), `composer`, assetak, `migrate`, `db:seed`, cacheak, langilea |
| `deploy/beta/deploy.sh`, `create-admin.sh` | gauza bera Mac-etik SSH bidez (VPNa behar da) |

## A. Zerbitzaritik zuzenean (IsardVDI kontsolan)

### 1. Prestatu (behin)

```bash
curl -fsSLO https://raw.githubusercontent.com/aeluet/dual/main/app/deploy/beta/provision.sh
sudo SERVER_IP=10.2.249.127 bash provision.sh
```

Erabiltzailea `isard` ez bada: `sudo DEPLOY_USER=<erabiltzailea> ...`. Talde-aldaketa aplikatzeko, saioa itxi eta berriz ireki.

### 2. Hedatu

```bash
sudo HOST_IP=10.2.249.127 bash /var/www/dual/deploy/beta/server-deploy.sh
```

Lehen aldian `.env` sortzen du gako berriekin (`APP_KEY`, `DNI_HASH_KEY`, DB pasahitza); gero ez da inoiz gainidazten.

### 3. Lehen administratzailea

```bash
cd /var/www/dual
sudo -u www-data php artisan tinker --execute '
$u = App\Models\User::query()->firstOrNew(["email" => "aelu@imaltuna.com"]);
$u->name = "Aitzol Elu"; $u->locale = "eu"; $u->save();
$u->syncRoles([App\Domain\Identity\Enums\Role::Admin->value]);
echo app(App\Domain\Identity\Actions\InviteUser::class)($u, $u)->url, PHP_EOL;'
```

Gonbidapen-esteka inprimatzen du (7 egun). Ireki nabigatzailean, pasahitza ezarri eta 2FA aktibatu (administratzaileentzat derrigorrezkoa).
Gainerako irakasleak aplikaziotik gonbidatzen dira, erabiltzaileen pantailatik (`https://10.2.249.127/admin/users`).

### Eguneratu (Mac-ean `git push` egin ondoren)

```bash
cd /srv/dual && git pull
sudo HOST_IP=10.2.249.127 BUILD_ASSETS=1 bash /var/www/dual/deploy/beta/server-deploy.sh
```

## B. Mac-etik SSH bidez (aukerakoa)

IsardVDI-ren VPNarekin (`10.2.x.x` sare pribatua da) eta SSH gakoarekin (`ssh-copy-id isard@10.2.249.127`):
`app/deploy/beta/deploy.sh` (assetak Mac-ean konpilatu eta lan-zuhaitza `rsync` bidez bidaltzen du) eta
`app/deploy/beta/create-admin.sh "Aitzol Elu" aelu@imaltuna.com`.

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
