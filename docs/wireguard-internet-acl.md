# Contrôle d'accès Internet par peer WireGuard

- Colonne `internet_access` (`TINYINT(1)`) dans `wg_peers`.
- `api_wg_user_config` génère `AllowedIPs = 0.0.0.0/0` + `DNS` si `internet_access = 1`, ou le sous-réseau local (`10.66.66.0/24`) si `0`.
- `sync_wg_internet_firewall(conn)` place en tête de chaîne `FORWARD` les règles `/32` (`ACCEPT`) pour les peers actifs autorisés et `DROP` sur `wg0 -> eth0` pour le reste.
- L'unité `/etc/systemd/system/wg-quick@wg0.service.d/internet-acl.conf` exécute `sync_wg_internet_firewall` via `ExecStartPost` au démarrage de `wg0`.
