# Procédure de sauvegarde et restauration — EDC

## 1. Mise en place sur Alwaysdata (une seule fois)

```bash
# 1. Créer la phrase secrète de chiffrement (chmod 600 obligatoire)
openssl rand -base64 32 > ~/.edc-backup-passphrase
chmod 600 ~/.edc-backup-passphrase

# 2. Copier cette phrase secrète dans votre gestionnaire de mots de passe (HORS SERVEUR) !
cat ~/.edc-backup-passphrase

# 3. Rendre le script exécutable et tester manuellement
chmod +x ~/www/edc/scripts/backup.sh
~/www/edc/scripts/backup.sh
```

Planifiez ensuite une tâche cron quotidienne dans l'interface Alwaysdata (ex. tous les jours à 02h30) :
```bash
/bin/bash ~/www/edc/scripts/backup.sh >> ~/backups/edc/backup.log 2>&1
```

---

## 2. Copie hors hébergement (chaque semaine — obligatoire)

Une sauvegarde stockée uniquement sur Alwaysdata ne protège pas contre une perte de compte ou une panne globale. **Chaque semaine**, téléchargez la dernière archive chiffrée et son empreinte SHA-256 sur votre poste / disque externe / stockage cloud chiffré :

```powershell
scp excellencedc@ssh-excellencedc.alwaysdata.net:~/backups/edc/edc_db_*.sql.gz.enc* C:\Sauvegardes\EDC\
```

---

## 3. Procédure de restauration pas à pas (à tester sur une base locale)

1. **Vérifier l'intégrité de l'archive** :
   ```bash
   sha256sum -c edc_db_YYYY-MM-DD_HH-MM-SS.sql.gz.enc.sha256
   ```

2. **Déchiffrer et décompresser dans un fichier temporaire** :
   ```bash
   openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 \
     -in edc_db_YYYY-MM-DD_HH-MM-SS.sql.gz.enc \
     -pass file:~/.edc-backup-passphrase \
     | gunzip > /tmp/edc_restore.sql
   ```

3. **Restaurer sur une base de test locale** (ne jamais écraser la prod sans avoir validé sur une base temporaire) :
   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS edc_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p edc_restore_test < /tmp/edc_restore.sql
   ```

4. **Vérifier les tables critiques** (`users`, `paiements_formation`, `inscriptions_formation`, `demandes_service`, `audit_logs`) :
   ```bash
   mysql -u root -p edc_restore_test -e "SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS payments FROM paiements_formation;"
   ```

5. **Nettoyer le fichier déchiffré temporaire** :
   ```bash
   shred -u /tmp/edc_restore.sql 2>/dev/null || rm -f /tmp/edc_restore.sql
   ```
