# 🔐 Auth Service

Auth Service hanterar identiteter, användare, roller och lösenordslös autentisering för simning.ax-plattformen. Tjänsten är byggd med Slim 4 och används av webbklienter och andra mikrotjänster via Gateway Service.

> **Status:** Inloggning med engångskod (OTC), JWT access tokens, stateless refresh tokens och utloggning är implementerade. Magic Links, TOTP och fullständig åtkomstkontroll för administrativa endpoints återstår.

## Funktioner

- Användarhantering: skapa, lista, hämta, uppdatera, soft delete och permanent borttagning.
- Rollhantering och tilldelning/borttagning av användarroller.
- Synkronisering av rollen `Leader` med Group Service.
- Lösenordslös inloggning med **One-Time Code (OTC)** via e-post.
- JWT access tokens signerade med **HS256**.
- Stateless JWT refresh tokens i **Secure, HttpOnly, SameSite=Strict**-cookie.
- Utloggning genom att radera refresh-token-cookien.
- Hälsostatus via `GET /health`.
- OpenAPI-kontrakt, enhets- och integrationstester samt CI-kontroller.

## Arkitektur och ansvar

- **Auth Service** äger användare, roller, inloggningsflöden och utfärdande av tokens.
- **Gateway Service** är den publika ingången och ska verifiera access-token, routa anrop och vidarebefordra betrodd identitetsinformation.
- **Domäntjänster** äger sina egna data och tillämpar relevanta behörighetsregler. De får inte läsa Auth Services databas direkt.
- Auth Services administrativa endpoints behöver skyddas med autentisering och lämpliga rättighetskontroller. Detta är separat arbete och ska inte betraktas som färdigt bara för att JWT utfärdas.

Tjänsten använder ett action-baserat Slim-mönster med tunna HTTP Actions, Commands, Handlers, domänobjekt, repository-interface och DBAL-implementationer.

## Autentisering

### 1. Begär engångskod

`POST /auth/login`

```json
{
  "email": "test@example.com"
}
```

Vid en existerande användare skapas en sexsiffrig kod med begränsad giltighetstid, dess SHA-256-hash sparas i `one_time_codes` och koden skickas via `MailService`.

Svaret avslöjar inte om e-postadressen finns:

```json
{
  "statusCode": 200,
  "data": {
    "message": "Om användaren finns har information skickats."
  }
}
```

### 2. Verifiera engångskod

`POST /auth/verify`

```json
{
  "email": "test@example.com",
  "code": "123456"
}
```

Vid godkänd kod markeras den som använd. Svaret innehåller access-token och användardata:

```json
{
  "statusCode": 200,
  "data": {
    "accessToken": "<jwt-access-token>",
    "user": {
      "id": "550e8400-e29b-41d4-a716-446655440000",
      "email": "test@example.com",
      "firstName": "User",
      "lastName": "Name",
      "roles": []
    }
  }
}
```

*Exemplet visar relevanta fält; det faktiska User-schemat innehåller även tidsstämplar.*

Refresh-token returneras **inte i JSON** utan sätts i en HTTP-cookie:

```http
Set-Cookie: refreshToken=<jwt-refresh-token>; Path=/auth/refresh; HttpOnly; Secure; SameSite=Strict
```

### 3. Förnya tokens

`POST /auth/refresh`

Ingen JSON-body behövs. Webbläsaren skickar cookien till rätt sökväg. Endpointen verifierar tokenens signatur, giltighet och `type=refresh`, hämtar aktuell användare och roller samt utfärdar ny access-token och en ny refresh-cookie.

**Viktigt:** Lösningen är stateless. En ny refresh-token utfärdas vid varje anrop, men den tidigare tokenen återkallas inte på serversidan och kan användas fram till sin utgångstid.

### 4. Logga ut

`DELETE /auth/refresh`

Svaret raderar webbläsarens refresh-cookie med `Max-Age=0` och samma cookie-path. Klienten ska också radera sin access-token. Utloggning återkallar **inte** redan utfärdade stateless JWT:er.

### Säkerhetsprinciper

- Engångskoder sparas som hash, aldrig i klartext.
- Access-token används som `Authorization: Bearer <token>` mot Gateway Service.
- Refresh-token ska inte sparas i `localStorage` eller exponeras för JavaScript.
- `Secure` kräver HTTPS i normal drift; lokal HTTP-testning kan behöva anpassad uppsättning.
- Cookiebaserade anrop kräver en genomtänkt CSRF- och origin-policy. `SameSite=Strict` är ett skydd men ersätter inte alla andra kontroller.
- Tokens och engångskoder ska inte loggas i produktionsmiljö. `AppLogMailService` är endast avsedd för utveckling/test.
- Begränsning av inloggningsförsök, utskick och verifieringsförsök är viktig innan publik driftsättning.

## Användare och roller

API:et omfattar bland annat:

| Metod | Sökväg | Funktion |
|---|---|---|
| GET | `/users` | Lista användare |
| POST | `/users` | Skapa användare |
| GET | `/users/{id}` | Hämta användare |
| PUT | `/users/{id}` | Uppdatera användare |
| DELETE | `/users/{id}` | Soft delete |
| DELETE | `/users/{id}/permanent` | Permanent borttagning |
| GET/POST | `/roles` | Lista/skapa roller |
| GET/PUT/DELETE | `/roles/{id}` | Hämta/ändra/ta bort roll |
| GET/POST | `/users/{id}/roles` | Lista/tilldela roller |
| DELETE | `/users/{id}/roles/{roleId}` | Ta bort rolltilldelning |
| GET | `/roles/{id}/users` | Lista användare med roll |

Roller har bland annat `adminLevel` för administrativ delegering. Regler som hindrar användare från att höja sin egen nivå måste tillämpas i behörighetslagret.

När rollen `Leader` tilldelas eller tas bort synkroniseras motsvarande användare med Group Service. Vid misslyckad synkronisering avbryts den lokala rolländringen och ett fel returneras. Observera att en lokal databastransaktion inte ensam kan garantera atomisk rollback över två tjänsters databaser.

## Teknikstack

- PHP 8.5, Slim 4 och PHP-DI
- Doctrine DBAL och Phinx
- MariaDB
- `firebase/php-jwt` (HS256)
- Symfony Mailer och Mailpit
- Monolog
- Docker Compose
- PHPUnit, PHPStan, PHP-CS-Fixer och GrumPHP
- OpenAPI 3.0.3 och kontraktstester

## Lokal utveckling

### Förutsättningar

- Git
- Docker med Docker Compose
- Composer för arbete utanför containern (valfritt)
- Tillgänglig MariaDB på värddatorn, med databas och användare för tjänsten

### Klona och konfigurera

```bash
git clone <repo-url>
cd auth-service
```

Konfigurera projektets `.env` och motsvarande `.env.*`-filer. `.env` är referens för konfigurationsnycklar och integrationstesterna kontrollerar att filerna har samma nycklar.

Exempel på relevanta inställningar (anpassa till din miljö):

```dotenv
DB_HOST=host.docker.internal
DB_PORT=3306
DB_NAME=auth
DB_USER=auth
DB_PASSWORD=<lokalt-losenord>

JWT_SECRET=<slumpmassig-hemlighet>
JWT_ISSUER=auth-service
JWT_ACCESS_TOKEN_LIFETIME=900
JWT_REFRESH_TOKEN_LIFETIME=2592000

MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME=Auth Service
```

Generera en separat hemlighet för varje miljö, exempelvis med `openssl rand -hex 32`. Lägg aldrig verkliga hemligheter i Git.

### Starta containrar

Den aktuella utvecklingskonfigurationen använder `Dockerfile.dev`, monterar källkoden under `/var/www`, exponerar Auth Service på port 8080 och startar Mailpit.

```bash
docker compose up --build -d
```

- Auth Service: `http://localhost:8080`
- Mailpit webbgränssnitt: `http://localhost:8025`
- Mailpit SMTP internt: `mailpit:1025`

Databasen körs på värddatorn och nås från containern via `host.docker.internal` i den aktuella utvecklingsuppsättningen.

### Databasmigreringar

Projektet använder **Phinx**. Kör migrationerna med projektets Phinx-konfiguration, exempelvis:

```bash
docker compose exec auth-service vendor/bin/phinx migrate
```

Ange miljö/konfigurationsfil enligt projektets faktiska `phinx.php` vid behov.

### Testa inloggning lokalt

Begär en kod:

```bash
curl -X POST http://localhost:8080/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"test@example.com"}'
```

Öppna Mailpit på `http://localhost:8025`, läs koden och verifiera den:

```bash
curl -i -c cookies.txt -X POST http://localhost:8080/auth/verify \
  -H 'Content-Type: application/json' \
  -d '{"email":"test@example.com","code":"123456"}'
```

Byt ut exempelkoden mot den kod som faktiskt skickades. `-c cookies.txt` sparar cookies som klienten accepterar. Vid lokal HTTP kan `Secure`-cookiebeteendet skilja sig mellan klienter; använd helst HTTPS för ett fullständigt cookie-test.

Förnya sessionen (när cookien finns tillgänglig):

```bash
curl -i -b cookies.txt -c cookies.txt -X POST http://localhost:8080/auth/refresh
```

Logga ut:

```bash
curl -i -b cookies.txt -X DELETE http://localhost:8080/auth/refresh
```

Radera även lokalt sparade access tokens i klienten.

## OpenAPI och tester

`openapi.yaml` beskriver endpoints, request-/responseformat, felmodeller och cookie-headers. Kontraktet ska hållas synkroniserat med implementationen.

Exempel på lokala kontroller:

```bash
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix --dry-run --diff
composer audit
```

GrumPHP kör kvalitetskontroller vid commit och CI kör testsviten vid push/PR. Bland integrationstesterna finns kontroller för OpenAPI-kontrakt och att `.env.*` innehåller samma konfigurationsnycklar som `.env`.

Versionen definieras i `VERSION` och ska överensstämma med `info.version` i `openapi.yaml` enligt projektets versionskontroll. Releaser följer SemVer och publiceras via tjänstens releaseflöde.

## Hälsostatus

`GET /health` returnerar HTTP 200 om endpointen kan exekveras. Svarspayloaden visar tjänstens tillstånd (`ok` eller `degraded`) och status för beroenden, exempelvis databasen.

## Kvarstående arbete

- Magic Links som alternativ lösenordslös inloggning.
- TOTP som andra faktor för Admin UI.
- Skydd av administrativa endpoints med identitets- och behörighetskontroller i samspel med Gateway Service.
- Verifiering av gatewayns JWT-hantering och betrodd vidarebefordran av identitetsinformation.
- Ytterligare härdning av autentiseringsflöden: rate limiting, CSRF/origin-kontroller, logghantering och policy för komprometterade stateless refresh tokens.

## Sammanfattning

Auth Service är plattformens källa för identitet och roller. Den utfärdar JWT efter lösenordslös inloggning, medan Gateway Service ansvarar för att verifiera access tokens vid skyddade API-anrop. Varje mikrotjänst behåller ansvaret för sina egna data och domänregler.
