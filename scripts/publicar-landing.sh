#!/bin/bash
# Publica a landing de um imóvel (ou a página inicial) na Hostinger e confere o index.html no servidor.
#
# Uso (de qualquer pasta):
#   bash scripts/publicar-landing.sh <codigo> <bairro>     site/<codigo>/<bairro>/  →  public_html/<codigo>/<bairro>/
#   bash scripts/publicar-landing.sh --home                site/index.html          →  public_html/index.html
#   bash scripts/publicar-landing.sh --guia <slug>         site/guias/<slug>/       →  public_html/guias/<slug>/
#   bash scripts/publicar-landing.sh --alterados <rev>     só os arquivos de site/ que o commit <rev> mudou (reforma
#        propagada a várias páginas): antes de enviar, lê cada um no servidor e para tudo se algum não for a versão
#        de <rev>^1 (alguém publicou por fora); pula o que não existe no servidor (era alteração, não arquivo novo),
#        nunca envia site/_modelo/, não apaga nada e lê de volta cada arquivo enviado. <rev> tem de estar na main.
#   acrescente --dry-run para só listar "local → servidor" e a conferência, sem nenhuma chamada de rede
#
# Credenciais: as mesmas de scripts/crm/publicar.sh, só por variável de ambiente, nunca em arquivo. Saem da
# operação hosting_files_generate-upload-url da Hostinger (pela ferramenta que a sessão listar; usuário e domínio
# em .hostinger/site.json):
#   HOSTINGER_FILES_URL  o "url" devolvido (termina em /api/tus/public_html)
#   HOSTINGER_AUTH_KEY   o "auth_key"
#   HOSTINGER_REST_KEY   o "rest_auth_key"
#
# O destino sai só dos argumentos (código numérico; bairro minúsculo, sem acento, como no Passo 0) e todo caminho
# é conferido antes do primeiro envio. Cada arquivo vai por TUS com ?override=true e o Upload-Offset final tem de
# ser igual ao tamanho; o primeiro erro para tudo. O index.html sobe por último e é lido de volta do servidor
# (api/raw) e comparado byte a byte com o local; fotos e vídeos não (basta o tamanho conferido no envio).
# Arquivos ignorados pelo git (.DS_Store, .gerado-por-landing) não sobem.
# Depois: limpar o cache (hosting_cache_clear, scope all) e conferir no navegador (Passos 9 e 10 da skill).
#
# Saída: 0 ok · 1 uso ou pasta recusada · 2 sem credenciais · 3 credenciais recusadas · 4 envio ou leitura falhou
#        5 o index.html do servidor (no --alterados, qualquer arquivo enviado) não confere com o local
#        6 --alterados: o servidor não tem a versão anterior de algum arquivo; nada foi enviado

set -euo pipefail
# Nomes únicos das credenciais do File Browser da Hostinger (os mesmos de scripts/remover-imovel.py).
# Os nomes antigos CRM_UPLOAD_URL, CRM_AUTH e CRM_REST ainda valem como reserva (obs. 0061, 23/11/2026).
HOSTINGER_FILES_URL=${HOSTINGER_FILES_URL:-${CRM_UPLOAD_URL:-}}
HOSTINGER_AUTH_KEY=${HOSTINGER_AUTH_KEY:-${CRM_AUTH:-}}
HOSTINGER_REST_KEY=${HOSTINGER_REST_KEY:-${CRM_REST:-}}

RAIZ=$(cd "$(dirname "$0")/.." && pwd)
cd "$RAIZ"
SITE_URL="https://marceloosawaimoveis.com.br"

uso(){ sed -n '2,31p' "$0" | sed 's/^# \{0,1\}//'; exit 1; }
recusar(){ echo "Recusado: $*" >&2; exit 1; }

# ---- argumentos ----------------------------------------------------------------------------------------------
SECO=0; INICIAL=0; CODIGO=""; BAIRRO=""; N=0; MODO=imovel; GUIA=""; REV=""
while [ $# -gt 0 ]; do
    case "$1" in
        --dry-run) SECO=1 ;;
        --home) INICIAL=1; MODO=home ;;
        --guia) [ $# -ge 2 ] || recusar "--guia pede o slug do guia (ex.: vila-olimpia)."; MODO=guia; GUIA=$2; shift ;;
        --alterados) [ $# -ge 2 ] || recusar "--alterados pede a revisão (ex.: HEAD ou o hash do merge)."; MODO=alterados; REV=$2; shift ;;
        -h|--help) uso ;;
        -*) recusar "opção desconhecida: $1" ;;
        *) N=$((N + 1))
           case "$N" in 1) CODIGO=$1 ;; 2) BAIRRO=$1 ;; *) recusar "argumento a mais: $1" ;; esac ;;
    esac
    shift
done
if [ "$MODO" != imovel ]; then
    [ "$N" = 0 ] || recusar "--$MODO não leva código nem bairro."
    [ $((INICIAL + $([ -n "$GUIA" ] && echo 1 || echo 0) + $([ -n "$REV" ] && echo 1 || echo 0))) = 1 ] || recusar "use um modo só: --home, --guia ou --alterados."
elif [ "$N" != 2 ]; then
    uso
fi

TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
SEGURO='^[A-Za-z0-9._/-]+$'   # caracteres aceitos num caminho: nada de $, espaço, aspas, % ou acento

# ---- plano: uma linha "local<TAB>servidor" por arquivo ------------------------------------------------------
if [ "$MODO" = home ]; then
    ORIGEM=site
    PREFIXO=public_html/
    INDEX_LOCAL=site/index.html
    [ -f "$INDEX_LOCAL" ] || recusar "$INDEX_LOCAL não existe."
    printf '%s\t%s\n' "$INDEX_LOCAL" "${PREFIXO}index.html" > "$TMP/plano"
elif [ "$MODO" = alterados ]; then
    ORIGEM=site
    PREFIXO=public_html/
    INDEX_LOCAL=""
    REV=$(git rev-parse -q --verify "$REV^{commit}") || recusar "revisão desconhecida."
    git rev-parse -q --verify "$REV^1" >/dev/null || recusar "a revisão não tem commit anterior para comparar."
    # Passo 8: o que vai para o ar sai da main (outras sessões publicam a partir dela).
    git merge-base --is-ancestor "$REV" origin/main 2>/dev/null || recusar "a revisão ${REV:0:9} não está na origin/main: faça o merge (e git fetch) antes."
    git diff --name-status --no-renames "$REV^1" "$REV" -- site/ > "$TMP/mud"
    [ -s "$TMP/mud" ] || recusar "a revisão ${REV:0:9} não muda nada em site/."
    if awk -F'\t' '$1 != "A" && $1 != "M"' "$TMP/mud" | grep -q .; then
        awk -F'\t' '$1 != "A" && $1 != "M"' "$TMP/mud" | sed 's/^/  /' >&2
        recusar "a revisão apaga ou muda o tipo de arquivos acima; este modo só envia (apagar é com scripts/remover-imovel.py)."
    fi
    : > "$TMP/resto"; : > "$TMP/index"
    while IFS=$'\t' read -r st f; do
        case "$f" in site/_modelo/*) echo "fora do envio (modelo): $f"; continue ;; esac
        [[ $f =~ $SEGURO ]] || recusar "nome de arquivo fora do padrão: $f"
        [ -L "$f" ] && recusar "$f é um link simbólico."
        [ -f "$f" ] || recusar "$f não existe no disco."
        git diff --quiet "$REV" -- "$f" || recusar "$f no disco é diferente do que está em ${REV:0:9}: faça checkout da revisão."
        linha=$(printf '%s\t%s%s' "$f" "$PREFIXO" "${f#site/}")
        case "$f" in */index.html|site/index.html) echo "$linha" >> "$TMP/index" ;; *) echo "$linha" >> "$TMP/resto" ;; esac
    done < "$TMP/mud"
    cat "$TMP/resto" "$TMP/index" > "$TMP/plano"             # páginas por último
    [ -s "$TMP/plano" ] || recusar "nada a enviar: a revisão só muda o modelo."
else
    if [ "$MODO" = guia ]; then
        re='^[a-z0-9]+(-[a-z0-9]+)*$'; [[ $GUIA =~ $re ]] || recusar "o guia '$GUIA' tem de ser minúsculo, sem acento, palavras ligadas por hífen."
        ORIGEM="site/guias/$GUIA"
        PREFIXO="public_html/guias/$GUIA/"
        AJUDA="ls site/guias/"
    else
        re='^[0-9]+$';                [[ $CODIGO =~ $re ]] || recusar "o código '$CODIGO' tem de ser só dígitos."
        re='^[a-z0-9]+(-[a-z0-9]+)*$'; [[ $BAIRRO =~ $re ]] || recusar "o bairro '$BAIRRO' tem de ser minúsculo, sem acento, palavras ligadas por hífen."
        ORIGEM="site/$CODIGO/$BAIRRO"
        PREFIXO="public_html/$CODIGO/$BAIRRO/"
        AJUDA="ls site/$CODIGO/"
    fi
    INDEX_LOCAL="$ORIGEM/index.html"
    [ -d "$ORIGEM" ] && [ ! -L "$ORIGEM" ] || recusar "a pasta $ORIGEM/ não existe (veja o nome certo com: $AJUDA)."
    [ -f "$INDEX_LOCAL" ] || recusar "$ORIGEM/ não tem index.html (imóvel vendido, só com o .htaccess? pasta errada?)."
    # Rastreados + novos não ignorados: o mesmo conjunto que o commit levaria.
    git ls-files --cached --others --exclude-standard -- "$ORIGEM/" > "$TMP/lista" || recusar "o git ls-files falhou."
    : > "$TMP/resto"; : > "$TMP/index"
    while IFS= read -r f; do
        [[ $f =~ $SEGURO ]] || recusar "nome de arquivo fora do padrão: $f"
        [ -L "$f" ] && recusar "$f é um link simbólico."
        [ -f "$f" ] || continue                              # apagado da pasta mas ainda no índice do git
        linha=$(printf '%s\t%s%s' "$f" "$PREFIXO" "${f#"$ORIGEM"/}")
        if [ "$f" = "$INDEX_LOCAL" ]; then echo "$linha" > "$TMP/index"; else echo "$linha" >> "$TMP/resto"; fi
    done < <(sort -u "$TMP/lista")
    cat "$TMP/resto" "$TMP/index" > "$TMP/plano"             # index.html por último
fi
INDEX_REMOTO="${PREFIXO}index.html"; [ "$MODO" = alterados ] && INDEX_REMOTO=""

# Conferência de todo destino antes de qualquer envio: dentro do prefixo, caracteres seguros, sem "..", sem "//".
while IFS=$'\t' read -r l r; do
    [[ $r =~ $SEGURO ]] || recusar "destino com caractere proibido: $r"
    case "$r" in *..*|*//*) recusar "destino com '..' ou '//': $r" ;; esac
    case "$r" in "$PREFIXO"?*) ;; *) recusar "destino fora de $PREFIXO: $r" ;; esac
    [ "$r" = "$PREFIXO${l#"$ORIGEM"/}" ] || recusar "destino não corresponde ao arquivo local: $l → $r"
    if [ "$INICIAL" = 1 ] && [ "$r" != public_html/index.html ]; then recusar "--home só envia public_html/index.html."; fi
done < "$TMP/plano"
if [ "$MODO" = alterados ]; then
    cut -f2 "$TMP/plano" | awk '/index\.html$/{p=1; next} p{exit 1}' || recusar "há arquivo depois de uma página no plano."
else
    tail -1 "$TMP/plano" | cut -f2 | grep -qxF "$INDEX_REMOTO" || recusar "o index.html não está no fim do plano."
fi

N_ARQ=$(wc -l < "$TMP/plano" | tr -d ' ')
BYTES=0
while IFS=$'\t' read -r l r; do BYTES=$((BYTES + $(wc -c < "$l"))); done < "$TMP/plano"

# ---- resumo (sempre, antes de enviar) ------------------------------------------------------------------------
if [ "$INICIAL" = 1 ]; then
    echo "Destino: public_html/index.html  ($SITE_URL/)"
elif [ "$MODO" = alterados ]; then
    echo "Destino: os arquivos de site/ que ${REV:0:9} mudou ($(git log -1 --format=%s "$REV"))"
elif [ "$MODO" = guia ]; then
    echo "Destino: $PREFIXO  ($SITE_URL/guias/$GUIA/)"
    ramo=$(git branch --show-current 2>/dev/null || echo '?')
    if [ "$ramo" != main ]; then
        echo "ATENÇÃO: a página inicial só sai da main (Passo 8); a branch ativa é '$ramo'."
        echo "         Antes do envio real, confira que o index.html do ar é igual ao da main e que a diferença é só o cartão novo."
    fi
else
    echo "Destino: $PREFIXO  ($SITE_URL/$CODIGO/$BAIRRO/)"
fi
echo "Arquivos: $N_ARQ ($BYTES bytes)"
while IFS=$'\t' read -r l r; do echo "  $l → $r"; done < "$TMP/plano"
if [ "$MODO" = imovel ] || [ "$MODO" = guia ]; then
    find "$ORIGEM" -type f | sort > "$TMP/todos"
    cut -f1 "$TMP/plano" | sort > "$TMP/enviados"
    if comm -23 "$TMP/todos" "$TMP/enviados" | grep -q .; then
        echo "Não sobem (ignorados pelo git):"; comm -23 "$TMP/todos" "$TMP/enviados" | sed 's/^/  /'
    fi
fi
if [ "$MODO" = alterados ]; then
    echo "Antes do envio: GET {base}/api/raw/<arquivo> de cada um; para tudo se algum não for a versão de ${REV:0:9}^1."
    echo "Depois do envio: GET de cada arquivo enviado e cmp com o local."
else
    echo "Conferência depois do envio: GET {base}/api/raw/$INDEX_REMOTO e cmp com $INDEX_LOCAL"
fi

if [ "$SECO" = 1 ]; then
    for v in HOSTINGER_FILES_URL HOSTINGER_AUTH_KEY HOSTINGER_REST_KEY; do
        if [ -n "${!v:-}" ]; then echo "credencial $v: definida"; else echo "credencial $v: FALTA"; fi
    done
    echo "--dry-run: nada foi enviado, nenhuma chamada de rede."
    exit 0
fi

# ---- envio ---------------------------------------------------------------------------------------------------
if [ -z "${HOSTINGER_FILES_URL:-}" ] || [ -z "${HOSTINGER_AUTH_KEY:-}" ] || [ -z "${HOSTINGER_REST_KEY:-}" ]; then
    echo "Faltam HOSTINGER_FILES_URL, HOSTINGER_AUTH_KEY e HOSTINGER_REST_KEY (as mesmas de scripts/crm/publicar.sh)." >&2
    echo "Gere com hosting_files_generate-upload-url (plugin ou conector da Hostinger). Nada foi enviado." >&2
    exit 2
fi
BASE=${HOSTINGER_FILES_URL%/}
BASE=${BASE%/api/tus/public_html}
BASE=${BASE%/api/tus}
case "$BASE" in https://?*) ;; *) echo "HOSTINGER_FILES_URL não começa com https://. Nada foi enviado." >&2; exit 2 ;; esac
command -v curl >/dev/null || { echo "curl não encontrado. Nada foi enviado." >&2; exit 2; }

enviar(){   # $1 arquivo local, $2 caminho no servidor (a partir da raiz do File Browser); mesmo TUS de publicar.sh
    local size c off
    size=$(wc -c < "$1" | tr -d ' ')
    c=$(curl -s --connect-timeout 20 --max-time 120 -o /dev/null -w '%{http_code}' -X POST "$BASE/api/tus/$2?override=true" \
        -H "X-Auth: $HOSTINGER_AUTH_KEY" -H "X-Auth-Rest: $HOSTINGER_REST_KEY" \
        -H 'Tus-Resumable: 1.0.0' -H "Upload-Length: $size" -H 'Upload-Offset: 0') || c="sem-resposta"
    case "$c" in 401|403) echo "O servidor recusou as credenciais ($c) em $2: gere um novo link de envio." >&2; exit 3 ;; esac
    off=$(curl -s --connect-timeout 20 --max-time 600 -D - -o /dev/null -X PATCH "$BASE/api/tus/$2?override=true" \
        -H "X-Auth: $HOSTINGER_AUTH_KEY" -H "X-Auth-Rest: $HOSTINGER_REST_KEY" \
        -H 'Tus-Resumable: 1.0.0' -H 'Content-Type: application/offset+octet-stream' -H 'Upload-Offset: 0' --data-binary "@$1" \
        | tr -d '\r' | awk 'tolower($1)=="upload-offset:"{v=$2} END{print v}') || off=""
    [ "$off" = "$size" ] && { echo "enviado   $2 ($size bytes)"; return 0; }
    echo "FALHOU    $2: POST $c, gravou '$off' de $size bytes"; return 1
}

ler(){   # $1 caminho no servidor, $2 arquivo de saída; imprime o código HTTP
    curl -s --connect-timeout 20 --max-time 300 -o "$2" -w '%{http_code}' "$BASE/api/raw/$1" \
        -H "X-Auth: $HOSTINGER_AUTH_KEY" -H "X-Auth-Rest: $HOSTINGER_REST_KEY" || true
}

if [ "$MODO" = alterados ]; then
    echo "== conferência do servidor antes do envio"
    : > "$TMP/plano2"; deriva=0
    while IFS=$'\t' read -r l r; do
        st=$(awk -F'\t' -v f="$l" '$2 == f {print $1}' "$TMP/mud")
        rm -f "$TMP/srv"; c=$(ler "$r" "$TMP/srv")
        case "$c" in
            200) if cmp -s "$TMP/srv" "$l"; then echo "já no ar  $r"
                 elif [ "$st" = M ] && git show "$REV^1:$l" | cmp -s - "$TMP/srv"; then echo "a enviar  $r"; printf '%s\t%s\n' "$l" "$r" >> "$TMP/plano2"
                 else echo "DERIVA    $r: o servidor não tem a versão de ${REV:0:9}^1"; deriva=1; fi ;;
            404) if [ "$st" = A ]; then echo "novo      $r"; printf '%s\t%s\n' "$l" "$r" >> "$TMP/plano2"
                 else echo "pulado    $r (não existe no servidor)"; fi ;;
            401|403) echo "O servidor recusou as credenciais ($c) ao ler $r: gere um novo link de envio. Nada foi enviado." >&2; exit 3 ;;
            *) echo "Não consegui ler $r (HTTP $c). Nada foi enviado." >&2; exit 4 ;;
        esac
    done < "$TMP/plano"
    [ "$deriva" = 0 ] || { echo "Recusado: há arquivo no ar que não é a versão anterior (alguém publicou por fora). Nada foi enviado." >&2; exit 6; }
    mv "$TMP/plano2" "$TMP/plano"
    N_ARQ=$(wc -l < "$TMP/plano" | tr -d ' ')
    [ "$N_ARQ" != 0 ] || { echo "Nada a enviar: o servidor já tem tudo."; exit 0; }
fi

echo "== envio"
i=0
while IFS=$'\t' read -r l r; do
    enviar "$l" "$r" || { echo "Parei no primeiro erro: $i de $N_ARQ arquivos enviados antes dele." >&2; exit 4; }
    i=$((i + 1))
    if [ "$MODO" = alterados ]; then
        rm -f "$TMP/lido"; c=$(ler "$r" "$TMP/lido")
        [ "$c" = 200 ] && cmp -s "$TMP/lido" "$l" || { echo "FAIL  $r: HTTP $c, não confere com $l depois do envio." >&2; exit 5; }
        echo "conferido $r"
    fi
done < "$TMP/plano"
if [ "$MODO" = alterados ]; then
    echo "$i arquivos publicados e conferidos."
    echo "Falta: limpar o cache (hosting_cache_clear, scope all) e conferir no navegador (Passos 9 e 10)."
    exit 0
fi

echo "== conferência do index.html no servidor"
c=$(curl -s --connect-timeout 20 --max-time 120 -o "$TMP/lido" -w '%{http_code}' "$BASE/api/raw/$INDEX_REMOTO" \
    -H "X-Auth: $HOSTINGER_AUTH_KEY" -H "X-Auth-Rest: $HOSTINGER_REST_KEY") || c="sem-resposta"
if [ "$c" = 200 ] && cmp -s "$TMP/lido" "$INDEX_LOCAL"; then
    echo "OK    $INDEX_REMOTO é idêntico a $INDEX_LOCAL ($(wc -c < "$INDEX_LOCAL" | tr -d ' ') bytes)"
else
    lidos=$( [ -f "$TMP/lido" ] && wc -c < "$TMP/lido" | tr -d ' ' || echo 0 )
    echo "FAIL  $INDEX_REMOTO: HTTP $c, $lidos bytes lidos; o local tem $(wc -c < "$INDEX_LOCAL" | tr -d ' ') bytes e não confere." >&2
    exit 5
fi
echo "$i arquivos publicados em $PREFIXO."
echo "Falta: limpar o cache (hosting_cache_clear, scope all) e conferir no navegador (Passos 9 e 10)."
