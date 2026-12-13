# Rapport de travaux pratiques - Injection SQL

## 1. Présentation

Ce travail consiste à étudier les injections SQL dans une application PHP utilisant PDO et une base MySQL. Le laboratoire `sqli-lab` présente sept scénarios: authentification, injection numérique, UNION, erreurs SQL, injection blind booléenne, injection blind temporelle et injection dans le tri `ORDER BY`.

Chaque scénario possède deux modes:

- **Vulnerable**: la saisie utilisateur peut modifier la structure de la requête.
- **Corrigé**: les données sont validées ou envoyées séparément de la structure SQL.

L'adresse locale utilisée durant les tests est `http://127.0.0.1:8084`.

## 2. Architecture

Le laboratoire utilise HTML, CSS et JavaScript pour l'interface, PHP pour le serveur, PDO pour la connexion à MySQL, Docker Compose pour l'environnement prévu et WAMP lorsque Docker ne publie pas correctement les ports.

Les données sont fictives. Pour les besoins pédagogiques, les mots de passe des comptes `admin` et `student` sont stockés en clair dans la base. Cette configuration est volontairement non sécurisée et ne doit jamais être reprise dans une application réelle. Les comptes utilisés sont:

| Compte | Mot de passe |
|---|---|
| admin | Admin123! |
| student | Student123! |

## 3. Protocole de tests

Pour chaque scénario:

1. Ouvrir l'URL avec `mode=vulnerable`.
2. Tester une valeur normale.
3. Tester l'entrée SQL prévue.
4. Observer la requête affichée, le résultat et l'éventuelle erreur.
5. Passer à `mode=corrected`.
6. Refaire les mêmes tests.

### Authentification

Valeur normale: `admin` avec `Admin123!`.

Payload vulnérable:

```text
' OR '1'='1' -- 
```

Dans le mode vulnérable, le nom et le mot de passe sont concaténés dans la requête. La saisie peut ainsi modifier la condition `WHERE` et contourner la vérification. Pour MySQL, ajoutez un espace après `--` pour que celui-ci démarre un commentaire. Dans le mode corrigé, le nom et le mot de passe sont transmis comme paramètres liés et comparés aux valeurs stockées.

### Injection numérique

Valeurs testées:

```text
1
1 OR 1=1
abc
```

La valeur `1 OR 1=1` peut élargir les résultats dans le mode vulnérable. La valeur `abc` peut provoquer une erreur SQL. Dans le mode corrigé, les deux entrées sont rejetées car elles ne sont pas des entiers.

### UNION

Valeur testée:

```text
-1 UNION SELECT 101,'Produit fictif',99.99
```

Le mode vulnérable peut ajouter une ligne fictive au résultat. Le mode corrigé exige un identifiant numérique.

### Injection fondée sur les erreurs

Valeur testée:

```text
'
```

Le mode vulnérable affiche une exception MySQL contenant un code SQL, notamment `1064`. Le mode corrigé utilise une requête préparée et affiche un message générique.

### Blind booléenne

Valeurs testées:

```text
1 OR 1=1
1 AND 1=0
```

La première condition correspond à vrai et la seconde à faux. Le mode vulnérable peut changer le message retourné sans afficher les données. Le mode corrigé rejette les expressions et utilise un entier paramétré.

### Blind temporelle

Valeurs testées:

```text
1
1 AND SLEEP(1)
1 AND 1=1
```

Les mesures sont répétées plusieurs fois pour éviter les variations normales de réseau ou de charge. Le mode vulnérable peut produire un délai avec `SLEEP(1)`. Le mode corrigé ne permet pas l'exécution de cette fonction.

### ORDER BY

Colonnes testées:

```text
name ASC
price DESC
```

Le mode vulnérable modifie directement la partie SQL après `ORDER BY`. Le mode corrigé utilise une liste blanche pour les colonnes et limite la direction à `ASC` ou `DESC`.

## 4. Matrice de validation

| Test | Mode vulnérable | Mode corrigé |
|---|---|---|
| Identifiant étudiant `1` | Affiche l'étudiant demandé | Affiche le même étudiant |
| `1 OR 1=1` sur l'identifiant | Peut afficher tous les étudiants | Identifiant rejeté |
| `abc` sur l'identifiant | Peut provoquer une erreur SQL | Affiche « Identifiant invalide » |
| Authentification normale | Réussit avec les vrais identifiants | Réussit après comparaison des deux paramètres |
| Injection d'authentification | Peut contourner l'authentification | Identifiants refusés |
| UNION avec une ligne fictive | Peut ajouter `Produit fictif` | Catégorie invalide, aucune ligne injectée |
| Apostrophe dans le texte | Retourne une exception détaillée | Recherche préparée, aucun détail SQL |
| Blind booléenne vraie/fausse | Deux réponses différentes possibles | Une seule saisie entière valide |
| Blind temporelle avec `SLEEP` | Peut retarder la réponse | Aucun délai injecté |
| Colonne `name` ou `price` | Tri demandé | Tri autorisé |
| Colonne ou direction interdite | Structure SQL modifiée ou erreur | Valeur remplacée ou limitée |

## 5. Réponses aux questions

### Partie I

**Q1. Quel rôle joue PDO ?**  
PDO fournit une interface PHP commune pour se connecter à MySQL. Il permet la gestion des exceptions, les requêtes préparées et la récupération des résultats.

**Q2. La valeur reçue dans l'URL est-elle fiable ?**  
Non. Toute donnée HTTP peut être modifiée par l'utilisateur.

**Q3. Quelle différence entre structure SQL et valeurs des paramètres ?**  
La structure SQL contient les mots-clés et les colonnes. Les valeurs représentent les données recherchées. Elles ne doivent pas être concaténées dans la structure.

**Q4. Quelles erreurs permettraient de modifier le comportement SQL ?**  
La concaténation directe des données utilisateur dans une requête, l'absence de validation et l'utilisation de colonnes ou directions non contrôlées.

**Q5. Pourquoi `OR 1=1` change-t-il le résultat ?**  
Il transforme une condition initialement limitée en une condition toujours vraie pour les lignes concernées.

**Q6. Quelle est la cause racine ?**  
Les données utilisateur sont interprétées comme du code SQL au lieu de rester des valeurs.

**Q7. Quels impacts sur la confidentialité ?**  
Une injection peut révéler des données auxquelles l'application n'aurait pas dû donner accès, comme des comptes ou des produits.

**Q8. Masquer le champ corrigerait-il le problème ?**  
Non. Un utilisateur peut modifier directement l'URL ou la requête HTTP avec les outils du navigateur.

**Q9. Différence entre validation et requête préparée ?**  
La validation vérifie le format de l'entrée. La requête préparée sépare les valeurs SQL de la structure et les traite comme des données.

**Q10. Pourquoi la validation seule ne suffit-elle pas ?**  
Certaines données doivent être utilisées dans des structures SQL ou dans des requêtes plus complexes. Une validation doit donc être complétée par des mécanismes adaptés.

**Q11. Comment sécuriser les noms de colonnes ou les directions de tri ?**  
Les choix publics sont associés à une liste blanche. L'application convertit les mots clés autorisés en noms SQL prédéfinis; PDO ne remplace pas directement les identifiants SQL.

### Partie II

**Q12. Comment l'injection modifie-t-elle l'authentification ?**  
Elle peut neutraliser une condition de nom ou rendre une partie de la clause `WHERE` toujours vraie.

**Q13. Rôle du commentaire `--` suivi d'un espace ?**  
Dans MySQL, `-- ` transforme le reste de la ligne SQL en commentaire. Dans le scénario vulnérable, cela peut neutraliser la comparaison du mot de passe placée après.

**Q14. Pourquoi est-il dangereux de stocker les mots de passe en clair ?**  
Une fuite de la base exposerait immédiatement tous les mots de passe et permettrait leur réutilisation sur d'autres services. Le stockage en clair utilisé dans ce laboratoire est uniquement pédagogique.

**Q15. Pourquoi le stockage sécurisé des mots de passe et les requêtes préparées sont-ils complémentaires ?**  
La requête préparée protège contre l'injection. Dans une application réelle, un hachage dédié protège les mots de passe contre la lecture directe en cas de fuite de la base.

**Q16. Pourquoi le même nombre de colonnes est-il nécessaire avec UNION ?**  
MySQL associe les colonnes des deux instructions. Les résultats doivent avoir des structures compatibles.

**Q17. Comment UNION peut-il divulguer des données ?**  
Il permet d'ajouter des lignes ou des valeurs provenant d'une autre requête au résultat déjà retourné.

**Q18. Comment le moindre privilège réduit-il l'impact ?**  
Un compte MySQL limité ne peut pas lire les bases ou les fichiers auxquels il n'a pas besoin d'accéder.

**Q19. Quelles informations peuvent révéler les erreurs ?**  
Des détails sur le type de base, une fonction, une table, une colonne, une ligne SQL ou une configuration interne.

**Q20. Pourquoi supprimer les messages visibles ne supprime-t-il pas la SQLi ?**  
Le remplacement du message ne corrige pas la concaténation SQL. La donnée peut toujours modifier la requête.

**Q21. Différence entre message public et journal technique ?**  
Le public reçoit une réponse courte. Les administrateurs peuvent consulter un journal détaillé contenant l'exception, avec accès restreint.

### Partie III

**Q22. Pourquoi dit-on injection aveugle ?**  
L'application ne fournit pas les données SQL directement. Elle ne montre qu'un comportement indirect, tel qu'un message oui/non ou un délai.

**Q23. Comment un simple oui/non révèle-t-il une information ?**  
En testant plusieurs conditions vraies ou fausses, un attaquant peut déduire des caractères ou des valeurs étape par étape.

**Q24. Une page sans erreur visible est-elle nécessairement sûre ?**  
Non. Elle peut rester vulnérable à une injection booléenne ou temporelle sans afficher d'erreur.

**Q25. Comment un délai révèle-t-il une condition ?**  
Une fonction comme `SLEEP(1)` retarde la réponse seulement si la condition injectée est exécutée comme prévue.

**Q26. Pourquoi répéter les mesures ?**  
Des variations réseau ou système peuvent imiter ou masquer un délai. Plusieurs mesures permettent de comparer les tendances.

**Q27. Quelles autres causes expliquent les variations de durée ?**  
La charge du serveur, la latence réseau, l'état du cache, le système d'exploitation, Docker ou WAMP peuvent modifier le temps de réponse.

**Q28. Pourquoi PDO ne peut-il pas lié directement un identifiant SQL ?**  
Les paramètres PDO représentent des valeurs. Les noms de colonnes, tables et mots-clés restent des éléments de structure qui doivent être définis à l'avance.

**Q29. Qu'est-ce qu'une liste blanche ?**  
C'est un ensemble fermé de valeurs autorisées. Toute autre valeur est refusée ou remplacée par une valeur par défaut.

**Q30. Comment sécuriser ASC et DESC ?**  
Les valeurs sont limitées à deux constantes seulement. Tout autre contenu est remplacé par `ASC` ou une autre valeur définie par l'application.

### Synthèse finale

**Q31. Quelle est la cause commune aux injections étudiées ?**  
La concaténation de données utilisateur dans une requête SQL permet à une saisie de devenir une instruction.

**Q32. Une application sans message d'erreur peut-elle rester vulnérable ?**  
Oui. Les injections aveugles booléennes ou temporelles peuvent fonctionner sans message d'erreur.

**Q33. Différencier validation, requêtes préparées, contrôle d'accès et moindre privilège.**

- La validation vérifie le format ou le domaine d'une saisie.
- Les requêtes préparées séparent les données de la structure SQL.
- Le contrôle d'accès décide si un utilisateur peut effectuer une action.
- Le moindre privilège limite les droits techniques du compte MySQL ou du processus applicatif.

**Q34. Quelles limites les requêtes préparées présentent-elles pour les éléments SQL structurels ?**  
Les préparations protègent principalement les valeurs. Elles ne permettent pas de paramétrer un nom de table, une colonne ou un mot-clé de tri.

**Q35. Comment démontrer expérimentalement qu'une vulnérabilité est corrigée ?**  
Il faut tester les entrées normales et injectées dans les deux modes, comparer les requêtes exécutées, vérifier les résultats et confirmer qu'aucune donnée ou structure SQL n'est modifiée.

**Q36. Quelles précautions pour distribuer un laboratoire vulnérable ?**  
Le serveur doit rester local ou dans un réseau isolé, les données doivent être fictives, les droits MySQL limités, aucun accès Internet ne doit être donné aux endpoints vulnérables, et l'application ne doit jamais être déployée en production.

## 6. Conclusion

Le laboratoire permet de comparer les effets d'une concaténation SQL et d'une implémentation protégée. Dans les scénarios vulnérables, les entrées peuvent modifier les conditions, ajouter des résultats ou produire des erreurs. Dans les scénarios corrigés, la validation, les requêtes préparées et les listes blanches empêchent l'interprétation des données comme du SQL. Le scénario d'authentification stocke volontairement les mots de passe fictifs en clair pour rester simple à observer; ce choix est dangereux et réservé à ce laboratoire local.

## 7. Réinitialisation du laboratoire

### Docker

```powershell
docker compose down -v
docker compose up --build -d
```

### Base WAMP

Le script `database/init.sql` permet de recréer les tables et les données fictives. L'application peut être lancée avec PHP natif sur `127.0.0.1:8084` en utilisant les identifiants configurés pour WAMP.
