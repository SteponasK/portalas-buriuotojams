# Portalas buriuotojams: paleidimas su Docker (MariaDB + Mailpit) ir PHP serveriu
#   make paruosti  - paleidžia DB ir pašto konteinerius, užkrauna švarią DB
#   make paleisti  - paleidžia portalą (Ctrl+C - sustabdyti)
#   make viskas    - paruosti + paleisti
#   make sustabdyti - sustabdo konteinerius (duomenys lieka)
#   make istrinti  - ištrina konteinerius ir DB duomenis
#   make paketai   - įdiegia docker ir php (Ubuntu, reikia sudo)

# jei docker be sudo neveikia - naudojamas sudo docker
DOCKER := $(shell docker ps >/dev/null 2>&1 && echo docker || echo sudo docker)
DB_PRIEVADAS := 3317
WEB_PRIEVADAS := 8080
PASTO_PRIEVADAS := 8025
SMTP_PRIEVADAS := 1025

.PHONY: pagalba paketai paruosti paleisti viskas sustabdyti istrinti adresai setup start delete

pagalba:
	@echo "make paruosti   - paleisti DB ir paštą, užkrauti švarią DB"
	@echo "make paleisti   - paleisti portalą"
	@echo "make viskas     - paruosti + paleisti"
	@echo "make sustabdyti - sustabdyti konteinerius"
	@echo "make istrinti   - ištrinti konteinerius ir DB duomenis"
	@echo "make paketai    - įdiegti docker ir php (sudo)"

paketai:
	sudo apt update && sudo apt install -y docker.io php-cli php-mysql php-mbstring php-curl

paruosti:
	@command -v php >/dev/null || { echo "Nėra php - paleisk: make paketai"; exit 1; }
	@$(DOCKER) start portalas-db >/dev/null 2>&1 || $(DOCKER) run -d --name portalas-db --restart unless-stopped \
		-e MARIADB_ROOT_PASSWORD=rootpw -p 127.0.0.1:$(DB_PRIEVADAS):3306 -v portalas-db-data:/var/lib/mysql mariadb:11.4
	@$(DOCKER) start mailpit >/dev/null 2>&1 || $(DOCKER) run -d --name mailpit --restart unless-stopped \
		-p 127.0.0.1:$(SMTP_PRIEVADAS):1025 -p 127.0.0.1:$(PASTO_PRIEVADAS):8025 axllent/mailpit
	@echo "Laukiama DB..."
	@until $(DOCKER) exec portalas-db mariadb -h127.0.0.1 -uroot -prootpw -e "SELECT 1" >/dev/null 2>&1; do sleep 1; done
	$(DOCKER) exec -i portalas-db mariadb -uroot -prootpw < db/portalas.sql
	$(DOCKER) exec portalas-db mariadb -uroot -prootpw -e "CREATE USER IF NOT EXISTS 'portalas'@'%' IDENTIFIED BY 'Portalas_2026!'; GRANT ALL ON portalas.* TO 'portalas'@'%'; UPDATE portalas.nustatymai SET reiksme='127.0.0.1' WHERE raktas='smtp_serveris';"
	@echo "DB paruošta."

adresai:
	@echo "=================================================="
	@echo " Portalas:  http://localhost:$(WEB_PRIEVADAS)"
	@echo " Paštas:    http://localhost:$(PASTO_PRIEVADAS)  (Mailpit)"
	@echo " SMTP:      127.0.0.1:$(SMTP_PRIEVADAS)"
	@echo " DB:        127.0.0.1:$(DB_PRIEVADAS)  root/rootpw, portalas/Portalas_2026!"
	@echo " Prisijungimas: admin@portalas.lt / test1234"
	@echo "=================================================="

paleisti: adresai
	PORTALAS_DB_HOST="127.0.0.1;port=$(DB_PRIEVADAS)" php -S 127.0.0.1:$(WEB_PRIEVADAS)

viskas: paruosti paleisti

sustabdyti:
	-$(DOCKER) stop portalas-db mailpit

istrinti:
	-$(DOCKER) rm -f portalas-db mailpit
	-$(DOCKER) volume rm portalas-db-data
	@echo "Ištrinta."

setup: paruosti
start: paleisti
delete: istrinti
