#!/usr/bin/env bash
export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"
TARGET_DIR="${1:-/data}"
USER_NAME=$(id -un)
if [[ "$TARGET_DIR" == */groups/* ]]; then
   GRP_SHORT=$(basename "$TARGET_DIR")
   SYS_GRP="smbgrp_${GRP_SHORT}"
   if getent group "$SYS_GRP" >/dev/null 2>&1; then
      GQUOTA_LINE=$(quota -g -w -p "$SYS_GRP" 2>/dev/null | awk 'NR==3 {print $2, $3, $4}')
      if [[ -n "$GQUOTA_LINE" ]]; then
         read -r GUSED_KB GSOFT_KB GHARD_KB <<< "$GQUOTA_LINE"
         GLIMIT_KB="$GHARD_KB"; [[ "$GLIMIT_KB" -eq 0 ]] && GLIMIT_KB="$GSOFT_KB"
         if [[ "$GLIMIT_KB" -gt 0 ]]; then
            GFREE_KB=$(( GLIMIT_KB - GUSED_KB )); [[ "$GFREE_KB" -lt 0 ]] && GFREE_KB=0
            echo "$GLIMIT_KB $GFREE_KB"; exit 0
         fi
      fi
   fi
fi
QUOTA_LINE=$(quota -u -w -p "$USER_NAME" 2>/dev/null | awk 'NR==3 {print $2, $3, $4}')
if [[ -n "$QUOTA_LINE" ]]; then
   read -r USED_KB SOFT_KB HARD_KB <<< "$QUOTA_LINE"
   LIMIT_KB="$HARD_KB"; [[ "$LIMIT_KB" -eq 0 ]] && LIMIT_KB="$SOFT_KB"
   if [[ "$LIMIT_KB" -gt 0 ]]; then
      FREE_KB=$(( LIMIT_KB - USED_KB )); [[ "$FREE_KB" -lt 0 ]] && FREE_KB=0
      echo "$LIMIT_KB $FREE_KB"; exit 0
   fi
fi
df -Pk "$TARGET_DIR" | awk 'NR==2 {print $2, $4}'
