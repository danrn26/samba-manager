# IsrBox

A lightweight, self-hosted Web Desktop and Private Cloud environment for Linux servers. Access files, edit Office documents, manage SMB/NFS shares and WebDAV, provision per-user WireGuard VPN access, and administer the server directly from a browser.

## Key Features
- **Web Desktop**: Movable and resizable windows, internal tabs, taskbar, desktop shortcuts, saved window layouts, themes, and English/French UI.
- **Built-In Apps**: File Explorer (drag-and-drop, column sorting, folder sizes, Quick Access, Trash, sharing), Notepad Pro (search/replace, line sort, deduplicate, TTS, reader preview, PDF print), ONLYOFFICE (.docx, .xlsx, .pptx), and calculator.
- **Storage & Access**: Samba (SMB), NFS, WebDAV network drive mounting, and per-user WireGuard VPN with QR codes and internet gateway toggle.
- **Admin & Monitoring**: Users, groups, quotas, /data storage paths, backups, schedules, live CPU/RAM/disk/network/WireGuard stats, audit logs, and one-click Git updates.

## Architecture
- **Frontend**: HTML5, CSS3, vanilla JavaScript, and PHP
- **Backend**: Python 3 daemon (samba-manager-socketd) over Unix socket + MariaDB

## Installation & Updates
Clone the repository onto a Debian/Ubuntu server:
git clone https://github.com/danrn26/isrbox.git /opt/samba-manager

To update an existing installation:
cd /opt/samba-manager && git pull origin main && systemctl restart samba-manager-api.service
