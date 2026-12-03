# DUAL beta — Docker, IsardVDI txantiloian

Irakasle bakoitzak txantiloitik bere mahaigaina jasotzen du, eta bertan **bere DUAL propioa**: datu-base hutsa, bere administratzailea, eta posta guztia makina barruan (Mailpit). Ez da ezer Internetera argitaratzen: dena `localhost`-en.

| Edukiontzia | Zer |
|---|---|
| `web` | Nginx + PHP 8.5 — `https://localhost` |
| `worker` | ilara (gonbidapenak, posta, PDFak) |
| `scheduler` | zeregin programatuak (`schedule:work`) |
| `mysql` | MySQL 8.4 |
| `mailpit` | posta-ontzia — `http://localhost:8025` (mezuak ez dira inora bidaltzen) |

Fitxategiak: `app/docker/beta/` (`install.sh`, `docker-compose.yml`, `Dockerfile`...).

## 1. Txantiloia prestatu (zuk, behin)

Ubuntu Desktop makinan, Interneterako irteerarekin:

```bash
sudo apt-get install -y git
sudo git clone https://github.com/aeluet/dual.git /opt/dual
sudo bash /opt/dual/app/docker/beta/install.sh
```

`install.sh`-k:
1. Docker instalatzen du.
2. Gakoak sortzen ditu (`app/docker/beta/.env.beta`) eta `https://localhost`-erako ziurtagiria, makinako nabigatzaileek fidagarritzat hartzen dutena (Firefox: `/etc/firefox/policies`; Chrome/Chromium: erabiltzailearen NSS).
3. Irudia eraikitzen du (lehen aldian minutu batzuk).
4. `dual` zerbitzua gaitzen du (makina piztean dena abiarazten du) eta **DUAL** ikonoa jartzen du mahaigainean eta aplikazioen menuan; Firefox-ek DUAL eta Mailpit ditu laster-marketan.
5. Funtzionatzen duela egiaztatzen du eta, amaitzeko, **datuak hustu** egiten ditu, kopia bakoitza hutsetik has dadin.

Mahaigaineko erabiltzailea ez bada `sudo` exekutatzen duena: `sudo DESKTOP_USER=<erabiltzailea> bash ...`.
Makina bakar baterako (ez txantiloia), datuak mantentzeko: `sudo KEEP_DATA=1 bash ...`.

Gero: makina itzali eta IsardVDI-n txantiloi bihurtu, eta irakasleekin partekatu.

## 2. Irakasleentzako argibideak

1. Ireki zure IsardVDI mahaigaina eta itxaron minutu bat (lehen aldian DUAL prestatzen ari da).
2. Klik bikoitza **DUAL** ikonoan (edo Firefox → "DUAL" laster-marka). Bi fitxa irekitzen dira: DUAL eta **Posta**.
3. **Posta** fitxan, ireki "aktibatu zure kontua" mezua eta egin klik estekan.
4. Ezarri pasahitza. Administratzailea zarenez, **2FA** aktibatu behar duzu: QR kodea eskaneatu mugikorreko aplikazio batekin (Google Authenticator, Microsoft Authenticator...) eta idatzi kodea. Gorde berreskuratze-kodeak.
5. Hortik, sortu erabiltzaileak (tutoreak, ikasleak...) **asmatutako helbideekin** (adib. `tutorea1@proba.eus`): haien gonbidapenak ere **Posta** fitxan agertzen dira. Ireki esteka beste nabigatzaile-leiho pribatu batean rol hori probatzeko.

Administratzailearen helbidea `admin@dual.beta` da. Gonbidapena 7 egunean iraungitzen da; iraungiz gero, makina berrabiarazi eta berri bat agertuko da Postan.

## 3. Eragiketak (makinan, terminalean)

| Zer | Komandoa |
|---|---|
| Egoera | `sudo docker compose -f /opt/dual/app/docker/beta/docker-compose.yml ps` |
| Log-ak | `sudo docker compose -f /opt/dual/app/docker/beta/docker-compose.yml logs -f web worker` |
| Aplikazioaren log-ak | `sudo docker compose -f /opt/dual/app/docker/beta/docker-compose.yml exec web sh -c 'tail -f storage/logs/laravel-*.log'` |
| Gelditu / abiarazi | `sudo systemctl stop dual` / `sudo systemctl start dual` |
| **Hutsetik hasi** (datu guztiak ezabatzen ditu) | `sudo systemctl stop dual && sudo docker compose -f /opt/dual/app/docker/beta/docker-compose.yml down -v && sudo systemctl start dual` |

## 4. Txantiloia eguneratu (bertsio berria)

```bash
cd /opt/dual && sudo git pull
sudo bash /opt/dual/app/docker/beta/install.sh      # irudia berreraiki eta datuak hustu
```

Dagoeneko sortutako kopiak ez dira eguneratzen: bakoitzak bere irudia du. Kopia batean eskuz eguneratzeko: `git pull` + `sudo docker compose -f ... build && sudo systemctl restart dual` (migrazioak abiaraztean exekutatzen dira; datuak mantentzen dira).

## 5. Mugak

- Kopia bakoitza bakartuta dago: irakasleek ez dituzte besteen datuak ikusten. Rolak elkarrekin probatzeko (tutorea ↔ ikaslea ↔ administratzailea), kopia berean leiho pribatuak erabili.
- Posta ez da inora bidaltzen: dena Mailpit-en (`http://localhost:8025`).
- Kopia guztiek gako eta ziurtagiri berak dituzte (txantiloitik datoz); onargarria da, makina barrutik bakarrik iristen delako (`127.0.0.1`).
- Purga eta SSO itzalita. Ez sartu ikasleen datu errealik.
