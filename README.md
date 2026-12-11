# Samba Manager — Web Desktop & Server Suite

A self-hosted Windows 11-style web desktop and Samba administration suite for Ubuntu/Debian servers.

## Features / Fonctionnalités
- **Web File Explorer**: multi-window & multi-tab explorer, drag-and-drop uploads, desktop shortcuts, Quick Access, image & PDF preview.
- **Notepad Pro & EPUB Studio**: plain text & WYSIWYG rich text editor, colors/fonts/tables/images/links, auto-save drafts, anti-overwrite Save As modal, full EPUB 3 editor, E-Reader preview, exports (PDF/HTML/MD/TXT) and Calibre server conversion (EPUB ↔ DOCX / MOBI / AZW3).
- **Samba & System Administration**: users, groups, quotas, scheduled & manual backups with granular restore, disk/path migration, WireGuard VPN per user with QR codes, live SMB/system monitoring, and 1-click updates.
- **Bilingual**: English (default) & French.

## One-Line Installation (Fresh Ubuntu/Debian Server)

```bash
curl -sSL https://raw.githubusercontent.com/danrn26/samba-manager/main/install.sh | sudo bash
```

### Requirements
- Fresh Ubuntu Server 22.04 / 24.04 (or Debian 12) with `root` / `sudo` access.
- 2 GB RAM recommended if Calibre conversion is enabled.
- Ports: `8088/tcp` (Web UI), `445/tcp` (SMB), `51820/udp` (WireGuard VPN).
