# sqli-lab

Laboratoire Docker local pour étudier sept familles d'injection SQL en PHP/PDO. Toutes les données sont fictives. N'exposez pas ce laboratoire sur Internet.

## Démarrage

```powershell
docker compose up --build -d
docker compose ps
```

Ouvrez http://127.0.0.1:8084

## Scénarios

- Authentification
- Injection numérique
- UNION
- Injection fondée sur les erreurs
- Blind booléenne
- Blind temporelle
- ORDER BY

Chaque page propose les modes `Vulnerable` et `Corrigé`. Le mode corrigé valide les entrées, utilise des paramètres PDO ou des listes blanches selon le type de donnée.

## Réinitialisation

```powershell
docker compose down -v
docker compose up --build -d
```

## Comptes fictifs

- `admin` / `Admin123!`
- `student` / `Student123!`

## Tests reproductibles

1. Authentification: saisir `' OR '1'='1' -- ` comme nom en mode vulnérable, avec un espace après `--` (obligatoire pour un commentaire MySQL), puis comparer au mode corrigé. Le mode vulnérable concatène le nom et le mot de passe; le mode corrigé lie les deux paramètres.

> Les mots de passe des comptes fictifs sont stockés en clair uniquement pour illustrer l'injection dans ce laboratoire local. Ne réutilisez jamais ce modèle dans une application réelle.
2. Identifiant `1` puis `1 OR 1=1` dans le scénario numérique.
3. UNION avec `-1 UNION SELECT 101,'Produit fictif',99.99`.
4. Apostrophe dans le scénario erreurs.
5. Conditions vraies/fausses dans les scénarios blind.
6. `1 AND SLEEP(1)` puis une valeur normale dans le scénario temporel.
7. `name`/`price` avec ASC/DESC dans le scénario ORDER BY.

Pour chaque test, comparer d'abord le mode vulnérable puis le mode corrigé. Vérifier dans les outils développeur la méthode HTTP, les paramètres transmis et les réponses.
