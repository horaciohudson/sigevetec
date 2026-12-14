#!/usr/bin/env bash
set -Eeuo pipefail

REPOSITORY_URL="${REPOSITORY_URL:-https://github.com/horaciohudson/sigevetec.git}"
PROJECT_DIR="${PROJECT_DIR:-/opt/infrastructure/sigevetec}"
ENV_FILE="${ENV_FILE:-$PROJECT_DIR/.env.docker}"
COMPOSE_FILE="${COMPOSE_FILE:-$PROJECT_DIR/compose.yaml}"
RELEASE_REF="${1:-}"
RUN_MIGRATIONS="${RUN_MIGRATIONS:-false}"

if [[ -z "$RELEASE_REF" ]]; then
    echo "Uso: $0 <commit-ou-tag>"
    echo "Exemplo: $0 main"
    exit 1
fi

if [[ "$(id -u)" -ne 0 ]]; then
    echo "ERRO: execute este script como root."
    exit 1
fi

for command in curl date docker git mkdir sed test; do
    command -v "$command" >/dev/null 2>&1 || {
        echo "ERRO: comando obrigatório não encontrado: $command"
        exit 1
    }
done

if [[ ! -d "$PROJECT_DIR/.git" ]]; then
    echo "ERRO: repositório Git não encontrado em $PROJECT_DIR"
    exit 1
fi

if [[ ! -f "$ENV_FILE" ]]; then
    echo "ERRO: arquivo de ambiente não encontrado: $ENV_FILE"
    exit 1
fi

if [[ ! -f "$COMPOSE_FILE" ]]; then
    echo "ERRO: compose não encontrado: $COMPOSE_FILE"
    exit 1
fi

chmod 600 "$ENV_FILE"

echo "=== ATUALIZANDO REFERÊNCIAS ==="
git -C "$PROJECT_DIR" remote get-url origin >/dev/null 2>&1 || git -C "$PROJECT_DIR" remote add origin "$REPOSITORY_URL"
git -C "$PROJECT_DIR" fetch origin --tags --prune

if [[ -n "$(git -C "$PROJECT_DIR" status --porcelain --untracked-files=all | grep -v -E "^\?\? \.env\.docker$" || true)" ]]; then
    echo "ERRO: o repositório possui alterações locais fora de .env.docker."
    git -C "$PROJECT_DIR" status --short
    exit 1
fi

git -C "$PROJECT_DIR" rev-parse --verify "$RELEASE_REF^{commit}" >/dev/null 2>&1 || {
    echo "ERRO: commit ou tag não encontrado: $RELEASE_REF"
    exit 1
}

git -C "$PROJECT_DIR" checkout --detach "$RELEASE_REF"
APP_COMMIT="$(git -C "$PROJECT_DIR" rev-parse HEAD)"
IMAGE_TAG="release-${APP_COMMIT:0:12}"

echo "RELEASE_REF=$RELEASE_REF"
echo "APP_COMMIT=$APP_COMMIT"
echo "IMAGE_TAG=$IMAGE_TAG"

echo "=== VALIDANDO COMPOSE ==="
SIGEVETEC_IMAGE_TAG="$IMAGE_TAG" APP_COMMIT="$APP_COMMIT" \
    docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" config -q

echo "=== BACKUP DE METADADOS ==="
ROLLBACK_DIR="$PROJECT_DIR/rollback-$(date -u +%Y%m%d-%H%M%S)"
mkdir -p "$ROLLBACK_DIR"
printf '%s\n' "$APP_COMMIT" > "$ROLLBACK_DIR/app-commit.txt"
git -C "$PROJECT_DIR" status --short > "$ROLLBACK_DIR/git-status.txt"
docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" ps > "$ROLLBACK_DIR/compose-ps-before.txt" || true
docker image inspect "sigevetec-app:$IMAGE_TAG" > "$ROLLBACK_DIR/app-image-before.json" 2>/dev/null || true
docker image inspect "sigevetec-nginx:$IMAGE_TAG" > "$ROLLBACK_DIR/nginx-image-before.json" 2>/dev/null || true

echo "=== BUILD DAS IMAGENS ==="
SIGEVETEC_IMAGE_TAG="$IMAGE_TAG" APP_COMMIT="$APP_COMMIT" \
    docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" build --pull app nginx

docker image inspect "sigevetec-app:$IMAGE_TAG" >/dev/null
docker image inspect "sigevetec-nginx:$IMAGE_TAG" >/dev/null

echo "=== SUBINDO APP E NGINX ==="
SIGEVETEC_IMAGE_TAG="$IMAGE_TAG" APP_COMMIT="$APP_COMMIT" \
    docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" up -d --no-deps --force-recreate app nginx

echo "=== AGUARDANDO HEALTHCHECKS ==="
for attempt in $(seq 1 60); do
    docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" ps

    APP_HEALTH="$(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" ps -q app | xargs -r docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}unknown{{end}}' 2>/dev/null || true)"
    NGINX_HEALTH="$(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" ps -q nginx | xargs -r docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}unknown{{end}}' 2>/dev/null || true)"
    MYSQL_HEALTH="$(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" ps -q mysql | xargs -r docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}unknown{{end}}' 2>/dev/null || true)"

    printf 'attempt=%s app=%s nginx=%s mysql=%s\n' "$attempt" "${APP_HEALTH:-missing}" "${NGINX_HEALTH:-missing}" "${MYSQL_HEALTH:-missing}"

    if [[ "$APP_HEALTH" == "healthy" && "$NGINX_HEALTH" == "healthy" && "$MYSQL_HEALTH" == "healthy" ]]; then
        break
    fi

    if [[ "$attempt" == 60 ]]; then
        echo "ERRO: os healthchecks não foram aprovados."
        exit 1
    fi

    sleep 5
done

if [[ "$RUN_MIGRATIONS" == "true" ]]; then
    echo "=== STATUS DAS MIGRATIONS ==="
    docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" exec -T app php artisan migrate:status --no-ansi

    read -r -p "Digite MIGRATE para executar migrate --force: " migration_confirmation
    if [[ "$migration_confirmation" != "MIGRATE" ]]; then
        echo "Migrations não executadas."
    else
        docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" exec -T app php artisan migrate --force --no-interaction --no-ansi
    fi
fi

echo "=== LIMPANDO CACHE DA APLICAÇÃO ==="
docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" exec -T app php artisan optimize:clear --no-ansi

echo "=== VALIDAÇÃO FINAL ==="
docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" ps
curl -fsS http://127.0.0.1:8080/nginx-health >/dev/null

echo "Deploy concluído."
echo "APP_COMMIT=$APP_COMMIT"
echo "IMAGE_TAG=$IMAGE_TAG"
echo "ROLLBACK_DIR=$ROLLBACK_DIR"