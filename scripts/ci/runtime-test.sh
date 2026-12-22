#!/usr/bin/env bash
# Installiert das Release-Paket in einem frischen Nextcloud-Container und prüft die App über HTTP.
# Aufruf: scripts/ci/runtime-test.sh <nextcloud-version> <sqlite|mysql|pgsql> <ergebnis.json>
# Braucht docker, curl und jq. Räumt die eigenen Container am Ende wieder weg.
set -uo pipefail

NC_VERSION=${1:?Nextcloud-Version fehlt}
DB=${2:?Datenbank fehlt}
OUT=${3:?Ausgabedatei fehlt}
PORT=${PORT:-8080}
BASE="http://127.0.0.1:${PORT}/index.php/apps/rewardhub"
PREFIX="rhrt-${NC_VERSION}-${DB}"
NET="${PREFIX}-net"
NC="${PREFIX}-nc"
DBC="${PREFIX}-db"

cd "$(dirname "$0")/../.."
ROOT=$(pwd)
WORK=$(mktemp -d)
CHECKS="$WORK/checks.jsonl"
: > "$CHECKS"

ADMIN_PW=$(openssl rand -hex 16)
USER_PW=$(openssl rand -hex 16)
DB_PW=$(openssl rand -hex 16)

cleanup() {
	docker rm -f -v "$NC" "$DBC" >/dev/null 2>&1
	docker network rm "$NET" >/dev/null 2>&1
	rm -rf "$WORK"
}
trap cleanup EXIT

check() {
	local name=$1 ok=$2 detail=${3:-}
	jq -nc --arg n "$name" --argjson ok "$ok" --arg d "$detail" '{name:$n, ok:$ok, detail:$d}' >> "$CHECKS"
	if [ "$ok" = true ]; then echo "  ok    $name"; else echo "  FEHLER $name ($detail)"; fi
}

expect() {
	local name=$1 actual=$2 wanted=$3
	if [ "$actual" = "$wanted" ]; then check "$name" true "$actual"; else check "$name" false "erwartet $wanted, bekommen $actual"; fi
}

occ() {
	docker exec -u www-data "$NC" php occ "$@"
}

# req <benutzer> <passwort> <methode> <pfad> [json] -> setzt STATUS und BODY
req() {
	local data=()
	[ -n "${5:-}" ] && data=(--data "$5")
	STATUS=$(curl -s -o "$WORK/body" -w '%{http_code}' -u "$1:$2" -X "$3" \
		-H 'OCS-APIRequest: true' -H 'Content-Type: application/json' -H 'Accept: application/json' \
		"${data[@]}" "$BASE$4")
	BODY=$(cat "$WORK/body")
}
as_admin() { req admin "$ADMIN_PW" "$@"; }
as_user() { req mitarbeiter "$USER_PW" "$@"; }
as_user2() { req kollegin "$USER_PW" "$@"; }

points_of() {
	req "$1" "$USER_PW" GET /points
	echo "$BODY" | jq -r '.points'
}

write_result() {
	local nc_full=${1:-$NC_VERSION}
	jq -s --arg nc "$nc_full" --arg db "$DB" --arg app "$APP_VERSION" --arg preview "${RUNTIME_PREVIEW:-0}" \
		'{nextcloud:$nc, db:$db, app_version:$app, preview:($preview == "1"), checks:.}' "$CHECKS" > "$OUT"
}

APP_VERSION=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' appinfo/info.xml | head -n1)

echo "== Paket bauen"
if ! bash scripts/build-release.sh > "$WORK/build.log" 2>&1; then
	cat "$WORK/build.log"
	check "Release-Paket bauen" false "build-release.sh fehlgeschlagen"
	write_result; exit 1
fi
tar -xzf "build/rewardhub-${APP_VERSION}.tar.gz" -C "$WORK"
check "Release-Paket bauen" true "rewardhub-${APP_VERSION}.tar.gz"

echo "== Nextcloud ${NC_VERSION} mit ${DB} starten"
docker network create "$NET" >/dev/null
nc_env=(-e NEXTCLOUD_ADMIN_USER=admin -e "NEXTCLOUD_ADMIN_PASSWORD=$ADMIN_PW" -e NEXTCLOUD_TRUSTED_DOMAINS=127.0.0.1)
case "$DB" in
	sqlite)
		nc_env+=(-e SQLITE_DATABASE=nextcloud)
		;;
	mysql)
		docker run -d --name "$DBC" --network "$NET" -e "MARIADB_ROOT_PASSWORD=$DB_PW" \
			-e MARIADB_DATABASE=nextcloud -e MARIADB_USER=nextcloud -e "MARIADB_PASSWORD=$DB_PW" \
			mariadb:11.4 --transaction-isolation=READ-COMMITTED >/dev/null
		nc_env+=(-e "MYSQL_HOST=$DBC" -e MYSQL_DATABASE=nextcloud -e MYSQL_USER=nextcloud -e "MYSQL_PASSWORD=$DB_PW")
		;;
	pgsql)
		docker run -d --name "$DBC" --network "$NET" -e POSTGRES_DB=nextcloud -e POSTGRES_USER=nextcloud \
			-e "POSTGRES_PASSWORD=$DB_PW" postgres:17-alpine >/dev/null
		nc_env+=(-e "POSTGRES_HOST=$DBC" -e POSTGRES_DB=nextcloud -e POSTGRES_USER=nextcloud -e "POSTGRES_PASSWORD=$DB_PW")
		;;
	*) echo "Unbekannte Datenbank: $DB" >&2; exit 2 ;;
esac
# Die Datenbank braucht ein paar Sekunden, bevor Nextcloud sich verbinden kann.
if [ "$DB" != sqlite ]; then
	for _ in $(seq 1 60); do
		case "$DB" in
			mysql) docker exec "$DBC" healthcheck.sh --connect >/dev/null 2>&1 && break ;;
			pgsql) docker exec "$DBC" pg_isready -U nextcloud >/dev/null 2>&1 && break ;;
		esac
		sleep 2
	done
fi
docker run -d --name "$NC" --network "$NET" -p "127.0.0.1:${PORT}:80" "${nc_env[@]}" \
	"nextcloud:${NC_VERSION}-apache" >/dev/null

installed=false
for _ in $(seq 1 150); do
	if occ status --output=json 2>/dev/null | jq -e '.installed == true' >/dev/null 2>&1; then
		installed=true; break
	fi
	sleep 2
done
NC_FULL=$(occ status --output=json 2>/dev/null | jq -r '.versionstring // empty')
if [ "$installed" != true ]; then
	docker logs "$NC" 2>&1 | tail -40
	check "Nextcloud installiert" false "nach 5 Minuten nicht fertig"
	write_result; exit 1
fi
check "Nextcloud installiert" true "$NC_FULL"
for _ in $(seq 1 30); do
	curl -s -o /dev/null "http://127.0.0.1:${PORT}/status.php" && break
	sleep 1
done

echo "== App installieren"
docker cp "$WORK/rewardhub" "$NC:/var/www/html/custom_apps/rewardhub"
docker exec "$NC" chown -R www-data:www-data /var/www/html/custom_apps/rewardhub
# Vorschau auf eine noch nicht freigegebene Nextcloud-Version: max-version in info.xml übergehen
enable_args=(rewardhub)
[ "${RUNTIME_PREVIEW:-0}" = "1" ] && enable_args+=(--force)
if occ app:enable "${enable_args[@]}" > "$WORK/enable.log" 2>&1; then
	check "App aktivieren" true "$(tr '\n' ' ' < "$WORK/enable.log")"
else
	check "App aktivieren" false "$(tail -5 "$WORK/enable.log" | tr '\n' ' ')"
	write_result "$NC_FULL"; exit 1
fi
expect "Installierte Version" "$(occ app:list --output=json | jq -r '.enabled.rewardhub // "fehlt"')" "$APP_VERSION"

docker exec -e "OC_PASS=$USER_PW" -u www-data "$NC" php occ user:add --password-from-env mitarbeiter >/dev/null
docker exec -e "OC_PASS=$USER_PW" -u www-data "$NC" php occ user:add --password-from-env kollegin >/dev/null

# Apache hält die Routenliste kurz im Cache; bis die App-Routen da sind, kommt 404.
routes_ready=false
for _ in $(seq 1 60); do
	as_admin GET /rewards
	if [ "$STATUS" = 200 ]; then routes_ready=true; break; fi
	sleep 2
done
if [ "$routes_ready" = true ]; then check "App-Routen erreichbar" true ""; else check "App-Routen erreichbar" false "HTTP $STATUS nach 2 Minuten"; fi

echo "== Startdaten"
as_admin GET /admin/levels;        expect "Startdaten: Ränge" "$(echo "$BODY" | jq '.levels | length')" 5
as_admin GET /admin/wheel-prizes;  expect "Startdaten: Glücksrad-Preise" "$(echo "$BODY" | jq '.prizes | length')" 7
as_admin GET /admin/badges;        expect "Startdaten: Abzeichen" "$(echo "$BODY" | jq '.badges | length')" 4
as_user GET /rewards;              expect "Startdaten: Belohnungen" "$(echo "$BODY" | jq '.rewards | length')" 3
as_admin GET /admin/config
expect "Startdaten: Bonus ist aus" "$(echo "$BODY" | jq -r '.bonus_enabled')" 0
expect "Startdaten: Glücksrad ab 100 Punkten" "$(echo "$BODY" | jq -r '.wheel_min_points')" 100

echo "== Mitarbeiter-Endpunkte"
for ep in /points /activities /leaderboard /rewards /wheel/status /summary /design/seasonal /trainings /seasonal/events; do
	as_user GET "$ep"; expect "Mitarbeiter GET $ep" "$STATUS" 200
done
as_user GET /;        expect "Mitarbeiter öffnet Hauptseite" "$STATUS" 200
NC_ROOT="http://127.0.0.1:${PORT}/index.php"
page_status() { curl -s -o /dev/null -w '%{http_code}' -u "$1:$2" "$NC_ROOT$3"; }
expect "Mitarbeiter öffnet persönliche Einstellungen" "$(page_status mitarbeiter "$USER_PW" /settings/user/rewardhub)" 200
expect "Mitarbeiter öffnet Widget-Seite" "$(page_status mitarbeiter "$USER_PW" /apps/rewardhub/widget)" 200
expect "Admin öffnet Verwaltung" "$(page_status admin "$ADMIN_PW" /settings/admin/rewardhub)" 200
for lang in de en; do
	docker exec -u www-data "$NC" php occ user:setting admin rewardhub language "$lang" >/dev/null
	expect "Admin-Verwaltung auf $lang" "$(page_status admin "$ADMIN_PW" /settings/admin/rewardhub)" 200
	expect "Hauptseite auf $lang" "$(page_status admin "$ADMIN_PW" /apps/rewardhub/)" 200
done
docker exec -u www-data "$NC" php occ user:setting --delete admin rewardhub language >/dev/null

echo "== Rechte"
as_user GET /admin/config;  expect "Mitarbeiter: /admin/config gesperrt" "$STATUS" 403
as_user GET /admin/users;   expect "Mitarbeiter: /admin/users gesperrt" "$STATUS" 403
as_user POST /admin/award '{"userId":"mitarbeiter","points":1000,"reason":"x"}'
expect "Mitarbeiter kann sich keine Punkte geben" "$STATUS" 403
as_user POST /admin/config '{"key":"bonus_enabled","value":"1"}'
expect "Mitarbeiter kann keine Einstellungen ändern" "$STATUS" 403
STATUS=$(curl -s -o /dev/null -w '%{http_code}' -H 'Accept: application/json' "$BASE/points")
expect "Ohne Anmeldung kein Zugriff" "$STATUS" 401

echo "== Eingabeprüfung"
as_admin POST /admin/award '{"userId":"mitarbeiter","points":0,"reason":"x"}'
expect "0 Punkte werden abgelehnt" "$STATUS" 400
as_admin POST /admin/award '{"userId":"gibtsnicht","points":10,"reason":"x"}'
expect "Unbekannter Benutzer wird abgelehnt" "$STATUS" 400
as_user POST /redeem '{"rewardId":999999}'
expect "Unbekannte Belohnung wird abgelehnt" "$STATUS" 400

echo "== Sprache"
as_user GET /language
expect "Sprache noch nicht gewählt" "$(echo "$BODY" | jq -r '.choice')" ""
expect "Deutsch und Englisch verfügbar" "$(echo "$BODY" | jq -r '.available | has("de") and has("en")')" true
STATUS=$(curl -s -o "$WORK/page" -w '%{http_code}' -u "mitarbeiter:$USER_PW" "$BASE/")
expect "Hauptseite liefert Übersetzungen mit" "$(grep -c 'initial-state-rewardhub-l10n' "$WORK/page")" 1
as_user POST /language '{"language":"de"}'
expect "Deutsch wählen" "$STATUS" 200
as_user POST /redeem '{"rewardId":999999}'
expect "Fehlermeldung auf Deutsch" "$(echo "$BODY" | jq -r '.error')" "Belohnung nicht gefunden"
as_user POST /language '{"language":"en"}'
as_user POST /redeem '{"rewardId":999999}'
expect "Fehlermeldung auf Englisch" "$(echo "$BODY" | jq -r '.error')" "Reward not found"
as_user POST /language '{"language":"xx"}'
expect "Unbekannte Sprache wird abgelehnt" "$STATUS" 400
as_user POST /language '{"language":"auto"}'
expect "Automatisch (wie Nextcloud) wählen" "$STATUS" 200

echo "== Punkte, Glücksrad, Einlösen"
as_admin POST /admin/award '{"userId":"mitarbeiter","points":300,"reason":"Laufzeittest"}'
expect "Admin vergibt Punkte" "$STATUS" 200
expect "Punkte kommen an" "$(points_of mitarbeiter)" 300

as_user GET /wheel/status
token=$(echo "$BODY" | jq -r '.token // empty')
expect "Glücksrad freigeschaltet" "$(echo "$BODY" | jq -r '.can_spin')" true
as_user POST /wheel/spin "$(jq -nc --arg t "$token" '{token:$t}')"
expect "Glücksrad drehen" "$(echo "$BODY" | jq -r '.success')" true
as_user POST /wheel/spin "$(jq -nc --arg t "$token" '{token:$t}')"
expect "Token gilt nur einmal" "$(echo "$BODY" | jq -r '.success')" false
as_user GET /wheel/status
expect "Danach Abklingzeit" "$(echo "$BODY" | jq -r '.can_spin')" false

as_user GET /rewards
cheapest=$(echo "$BODY" | jq -c '[.rewards[] | {id, points}] | min_by(.points)')
reward_id=$(echo "$cheapest" | jq -r '.id')
reward_cost=$(echo "$cheapest" | jq -r '.points')
before=$(points_of mitarbeiter)
as_user POST /redeem "{\"rewardId\":$reward_id}"
expect "Belohnung einlösen" "$STATUS" 200
expect "Einlösen zieht Punkte ab" "$(points_of mitarbeiter)" "$((before - reward_cost))"
STATUS=$(curl -s -o "$WORK/notifications" -w '%{http_code}' -u "mitarbeiter:$USER_PW" \
	-H 'OCS-APIRequest: true' -H 'Accept: application/json' \
	"http://127.0.0.1:${PORT}/ocs/v2.php/apps/notifications/api/v2/notifications?format=json")
expect "Benachrichtigung zur Einlösung kommt an" "$(jq '[.ocs.data[] | select(.app == "rewardhub")] | length > 0' "$WORK/notifications" 2>/dev/null)" true
curl -s -o "$WORK/navigation" -u "mitarbeiter:$USER_PW" -H 'OCS-APIRequest: true' -H 'Accept: application/json' \
	"http://127.0.0.1:${PORT}/ocs/v2.php/core/navigation/apps?format=json"
expect "Menüeintrag führt in die App" "$(jq -r '[.ocs.data[] | select(.id == "rewardhub") | .href | test("/apps/rewardhub/?$")] | first' "$WORK/navigation" 2>/dev/null)" true
as_user POST /language '{"language":"de"}'
as_user GET /activities
expect "Verlauf auf Deutsch" "$(echo "$BODY" | jq '[.activities[].reason_label | select(startswith("Belohnung eingelöst: "))] | length > 0')" true
as_user POST /language '{"language":"en"}'
as_user GET /activities
expect "Verlauf auf Englisch" "$(echo "$BODY" | jq '[.activities[].reason_label | select(startswith("Reward redeemed: "))] | length > 0')" true

echo "== Gleichzeitiges Einlösen"
# Genug Punkte für genau eine Einlösung, dann fünf Anfragen gleichzeitig.
as_admin POST /admin/award "{\"userId\":\"kollegin\",\"points\":$reward_cost,\"reason\":\"Laufzeittest\"}"
for i in 1 2 3 4 5; do
	curl -s -o /dev/null -w '%{http_code}\n' -u "kollegin:$USER_PW" -X POST \
		-H 'OCS-APIRequest: true' -H 'Content-Type: application/json' \
		--data "{\"rewardId\":$reward_id}" "$BASE/redeem" > "$WORK/race-$i" &
done
wait
ok_count=$(cat "$WORK"/race-* | grep -c '^200$')
expect "Nur eine von fünf gleichzeitigen Einlösungen klappt" "$ok_count" 1
expect "Kontostand bleibt bei 0" "$(points_of kollegin)" 0

echo "== Einlösen mit langer Benutzer-ID"
LONG_UID="mitarbeiterin-mit-einer-sehr-langen-benutzerkennung-aus-ldap-01"
docker exec -e "OC_PASS=$USER_PW" -u www-data "$NC" php occ user:add --password-from-env "$LONG_UID" >/dev/null
as_admin POST /admin/award "{\"userId\":\"$LONG_UID\",\"points\":$reward_cost,\"reason\":\"Laufzeittest\"}"
req "$LONG_UID" "$USER_PW" POST /redeem "{\"rewardId\":$reward_id}"
expect "Einlösen mit ${#LONG_UID} Zeichen langer ID klappt" "$STATUS" 200
expect "Lange ID: Punkte genau einmal abgezogen" "$(points_of "$LONG_UID")" 0

echo "== Schulung gleichzeitig abschließen"
# Fünf Abschlüsse gleichzeitig: genau einer zahlt aus, niemand bekommt doppelt Punkte.
as_admin POST /admin/trainings '{"title":"Laufzeittest","points":90,"maxParticipants":5,"distribution":"equal"}'
expect "Schulung anlegen" "$STATUS" 200
training_id=$(echo "$BODY" | jq -r '.id')
as_user POST "/trainings/$training_id/join"; expect "Mitarbeiter meldet sich an" "$STATUS" 200
as_user2 POST "/trainings/$training_id/join"; expect "Kollegin meldet sich an" "$STATUS" 200
as_user POST "/trainings/$training_id/join"; expect "Doppelte Anmeldung wird abgelehnt" "$STATUS" 400
as_user GET /trainings
expect "Schulungsliste ohne Teilnehmer- und Admin-IDs" "$(echo "$BODY" | jq '[.trainings[] | select(has("participants") or has("admin"))] | length')" 0
expect "Schulungsliste zeigt: angemeldet" "$(echo "$BODY" | jq --argjson id "$training_id" '[.trainings[] | select(.id == $id)][0].joined')" true
user_before=$(points_of mitarbeiter)
user2_before=$(points_of kollegin)
for i in 1 2 3 4 5; do
	curl -s -o "$WORK/complete-$i" -u "admin:$ADMIN_PW" -X POST \
		-H 'OCS-APIRequest: true' -H 'Content-Type: application/json' \
		"$BASE/admin/trainings/$training_id/complete" &
done
wait
complete_ok=$(cat "$WORK"/complete-* | jq -s '[.[] | select(.success == true)] | length' 2>/dev/null)
expect "Nur einer von fünf gleichzeitigen Abschlüssen zahlt aus" "$complete_ok" 1
expect "Mitarbeiter bekommt seinen Anteil genau einmal" "$(points_of mitarbeiter)" "$((user_before + 45))"
expect "Kollegin bekommt ihren Anteil genau einmal" "$(points_of kollegin)" "$((user2_before + 45))"
as_admin POST "/admin/trainings/$training_id/complete"
expect "Abgeschlossene Schulung zahlt nicht erneut" "$(echo "$BODY" | jq -r '.success')" false

echo "== Rangliste und Datenschutz"
as_user GET /leaderboard
expect "Rangliste enthält keine Benutzer-IDs" "$(echo "$BODY" | jq '[.leaderboard[] | select(has("uid"))] | length')" 0
expect "Eigener Eintrag ist markiert" "$(echo "$BODY" | jq '[.leaderboard[] | select(.self == true)] | length')" 1
expect "Konten ohne Punkte stehen nicht in der Rangliste" "$(echo "$BODY" | jq '[.leaderboard[] | select(.user == "admin")] | length')" 0
board_size=$(echo "$BODY" | jq '.leaderboard | length')
as_user POST /leaderboard/visibility '{"hidden":true}'
expect "Mitarbeiter blendet sich selbst aus" "$STATUS" 200
as_user2 GET /leaderboard
expect "Ausgeblendeter fehlt für andere" "$(echo "$BODY" | jq '.leaderboard | length')" "$((board_size - 1))"
as_user GET /summary
expect "Übersicht zeigt: ausgeblendet" "$(echo "$BODY" | jq -r '.leaderboard_hidden')" true
expect "Ohne Platzierung, solange ausgeblendet" "$(echo "$BODY" | jq -r '.rank')" null
as_user POST /leaderboard/visibility '{"hidden":false}'
as_admin POST /admin/config '{"key":"leaderboard_enabled","value":"0"}'
as_user GET /summary
expect "Keine Platzierung bei abgeschalteter Rangliste" "$(echo "$BODY" | jq -r '.rank')" null
as_admin POST /admin/config '{"key":"leaderboard_enabled","value":"1"}'
as_user2 GET /leaderboard
expect "Wieder eingeblendet" "$(echo "$BODY" | jq '.leaderboard | length')" "$board_size"

echo "== Bonus"
as_user GET /seasonal/events
expect "Bonus standardmäßig aus" "$(echo "$BODY" | jq -r '.enabled')" false
as_admin POST /admin/config '{"key":"bonus_enabled","value":"1"}'
expect "Admin schaltet Bonus ein" "$STATUS" 200
as_admin POST /admin/seasonal-events '{"season":"bonus","title":"Laufzeittest","points":25}'
expect "Bonus-Aufgabe anlegen" "$STATUS" 200
event_id=$(echo "$BODY" | jq -r '.id')
as_user POST "/seasonal/events/$event_id/claim"
expect "Bonus melden" "$STATUS" 200
as_user POST "/seasonal/events/$event_id/claim"
expect "Doppelt melden wird abgelehnt" "$STATUS" 400
before=$(points_of mitarbeiter)
as_admin GET /admin/seasonal-events
claim_id=$(echo "$BODY" | jq -r '[.claims[] | select(.title == "Laufzeittest")][0].id // empty')
as_admin POST "/admin/seasonal-claims/$claim_id/review" '{"decision":"approve"}'
expect "Admin bestätigt Bonus" "$STATUS" 200
expect "Bonus-Punkte kommen an" "$(points_of mitarbeiter)" "$((before + 25))"
as_admin POST /admin/config '{"key":"bonus_enabled","value":"0"}'

echo "== Aus- und wieder einschalten"
occ app:disable rewardhub >/dev/null && occ app:enable "${enable_args[@]}" >/dev/null
expect "App erneut aktivieren" "$?" 0
expect "Punkte bleiben erhalten" "$(points_of mitarbeiter)" "$((before + 25))"

echo "== Nextcloud-Log"
log_errors=$(docker exec "$NC" sh -c 'cat /var/www/html/data/nextcloud.log 2>/dev/null' \
	| jq -c 'select(.level >= 3) | select((.app == "rewardhub") or ((.message | tostring) | test("RewardHub|rewardhub")) or ((.exception // "" | tostring) | test("RewardHub")))' 2>/dev/null \
	| head -5)
if [ -z "$log_errors" ]; then
	check "Keine Fehler im Nextcloud-Log" true ""
else
	check "Keine Fehler im Nextcloud-Log" false "$(echo "$log_errors" | jq -r '.message' | head -3 | tr '\n' ' ')"
fi

write_result "$NC_FULL"
failed=$(jq '[.checks[] | select(.ok == false)] | length' "$OUT")
total=$(jq '.checks | length' "$OUT")
echo "== $((total - failed))/$total Prüfungen bestanden (Nextcloud $NC_FULL, $DB)"
[ "$failed" -eq 0 ]
