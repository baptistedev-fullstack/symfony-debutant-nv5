#!/usr/bin/env bash
# Usage : bash tests/verifier-postgresql.sh <adresse du site>
#
# Vérifie, sur un site branché sur PostgreSQL et rempli par les fixtures, ce que les tests
# sous SQLite ne peuvent pas prouver : PostgreSQL refuse l'UTF-8 invalide, l'octet nul, les
# dates trop anciennes et les entiers trop grands, et ces valeurs doivent donner un 404 ou
# un 422, jamais une erreur 500.
#
# Chaque contrôle est affiché. Le premier écart arrête le script (code 1) avec la valeur
# attendue et la valeur reçue. Un échec de curl (site injoignable, délai dépassé) est aussi
# un échec : le script ne peut pas réussir sans réponse.
#
# Un commentaire de contrôle est ajouté à un article : le script s'utilise sur une base de test.
# Compatible bash 3.2 (macOS) et Ubuntu 24.04. Demande curl 7.71 ou plus (--retry-all-errors).
set -u

site="${1:?Usage : bash tests/verifier-postgresql.sh http://localhost:8080}"
site="${site%/}"

dossier="$(mktemp -d)"
trap 'rm -rf "$dossier"' EXIT

echec() {
  echo "ÉCHEC : $1" >&2
  shift
  for ligne in "$@"; do
    echo "  $ligne" >&2
  done
  exit 1
}

# Le site doit répondre avant le premier contrôle.
curl --silent --show-error --retry 10 --retry-delay 2 --retry-all-errors --max-time 10 -o /dev/null "$site/" \
  || { echo "ÉCHEC : $site/ ne répond pas." >&2; exit 1; }

# requete <fichier du corps> <méthode et options de curl...> -> écrit le statut dans $statut.
# curl ne suit pas les redirections (303 attendu tel quel) et garde les % de l'adresse tels quels.
requete() {
  corps="$1"
  shift
  statut="$(curl --silent --show-error --max-time 10 --path-as-is -o "$corps" -w '%{http_code}' "$@")" \
    || echec "curl a échoué (code $?) pour : $*"
}

verifier_statut() {
  etiquette="$1"
  chemin="$2"
  attendu="$3"
  requete "$dossier/corps" "$site$chemin"
  [ "$statut" = "$attendu" ] \
    || echec "$etiquette ($chemin)" "attendu : statut $attendu" "reçu    : statut $statut"
  echo "OK : $etiquette ($chemin) -> $statut"
}

verifier_texte() {
  etiquette="$1"
  chemin="$2"
  attendu="$3"
  statut_attendu="${4:-200}"
  requete "$dossier/corps" "$site$chemin"
  [ "$statut" = "$statut_attendu" ] \
    || echec "$etiquette ($chemin)" "attendu : statut $statut_attendu" "reçu    : statut $statut"
  grep -qF -- "$attendu" "$dossier/corps" \
    || echec "$etiquette ($chemin)" "attendu : la page contient « $attendu »" "reçu    : (texte absent, statut $statut)"
  echo "OK : $etiquette ($chemin) -> $statut, contient « $attendu »"
}

echo "== Textes des pages =="
verifier_texte "total des articles publiés" "/" "24 articles"
verifier_texte "dernière page" "/?page=3" "Page 3 sur 3"
# Le titre vient de la base : Twig écrit son apostrophe sous la forme &#039;.
verifier_texte "recherche sans accent" "/?q=ete" "Préparer son projet avant l&#039;été"
verifier_texte "recherche en majuscules accentuées" "/?q=%C3%89T%C3%89" "Préparer son projet avant l&#039;été"
# Ce titre est écrit en dur dans le gabarit : son apostrophe n'est pas échappée.
verifier_texte "page d'erreur 404" "/_error/404" "Cette page n'existe pas." 404
verifier_statut "filtre étiquette et date" "/?etiquette=doctrine&depuis=2026-03-01" 200

echo "== Valeurs que PostgreSQL refuserait : 404 exactement =="
verifier_statut "page après la dernière" "/?page=4" 404
verifier_statut "page au maximum d'un entier 64 bits" "/?page=9223372036854775807" 404
verifier_statut "catégorie en UTF-8 invalide" "/?categorie=%E9" 404
verifier_statut "étiquette en UTF-8 invalide" "/?etiquette=%E9" 404
verifier_statut "recherche en UTF-8 invalide" "/?q=%E9" 404
verifier_statut "recherche avec octet nul" "/?q=%00" 404
verifier_statut "date zéro" "/?depuis=0" 404
verifier_statut "date avant l'an 2000" "/?depuis=0001-01-01" 404
verifier_statut "article en UTF-8 invalide" "/article/%E9" 404
verifier_statut "article avec octet nul" "/article/%00" 404
verifier_statut "article au slug plus long que la colonne" "/article/$(printf 'a%.0s' $(seq 1 171))" 404

echo "== Commentaires =="
requete "$dossier/liste" "$site/"
[ "$statut" = "200" ] || echec "liste des articles pour choisir un article" "attendu : statut 200" "reçu    : statut $statut"
slug="$(grep -o 'href="/article/[a-z0-9-]*"' "$dossier/liste" | head -n 1 | sed 's/^href="//; s/"$//')"
[ -n "$slug" ] || echec "aucun lien /article/... dans la liste" "attendu : au moins un article" "reçu    : aucun lien"
echo "Article choisi : $slug"

# Envoi sans navigateur : jeton fixe et en-tête Origin, c'est la protection CSRF sans état de Symfony.
# Les valeurs sont déjà encodées : %00 et %E9 ne peuvent pas passer par une variable bash.
envoyer() {
  requete "$dossier/corps" --request POST --header "Origin: $site" --data-raw "$1&comment%5B_token%5D=csrf-token" "$site$slug"
}

marqueur="Commentaire de contrôle PostgreSQL"
envoyer "comment%5Bauthor%5D=Test+CI&comment%5Bcontent%5D=Commentaire+de+contr%C3%B4le+PostgreSQL"
[ "$statut" = "303" ] \
  || echec "commentaire valide ($slug)" "attendu : statut 303" "reçu    : statut $statut"
echo "OK : commentaire valide -> 303"

requete "$dossier/corps" "$site$slug"
[ "$statut" = "200" ] && grep -qF -- "$marqueur" "$dossier/corps" \
  || echec "le commentaire valide n'apparaît pas sur $slug" "attendu : statut 200 et « $marqueur »" "reçu    : statut $statut"
echo "OK : le commentaire est affiché sur la page de l'article"

envoyer "comment%5Bauthor%5D=Test+CI&comment%5Bcontent%5D=a%00b"
[ "$statut" = "422" ] \
  || echec "commentaire avec octet nul ($slug)" "attendu : statut 422" "reçu    : statut $statut"
echo "OK : commentaire avec octet nul -> 422"

envoyer "comment%5Bauthor%5D=Test+CI&comment%5Bcontent%5D=a%E9b"
[ "$statut" = "422" ] \
  || echec "commentaire en UTF-8 invalide ($slug)" "attendu : statut 422" "reçu    : statut $statut"
echo "OK : commentaire en UTF-8 invalide -> 422"

echo "OK : tous les contrôles PostgreSQL passent."
