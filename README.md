# MPA-Abgabe

Ein Verwaltungssystem für multiperspektivische Arbeiten (MPA) in Schulen. Ermöglicht Schülern die Einreichung von MPA-Themen, Lehrern die Bewertung und Genehmigung dieser Themen, und Administratoren die Verwaltung von Fächern und Einstellungen.

## Hauptfunktionen

### Für Schüler:
- **MPA-Themeneinreichung**: Einreichung von bis zu 3 verschiedenen MPA-Themen
- **Fachauswahl**: Auswahl des Fachs für jedes Thema
- **Optionale Lehrkraftauswahl**: Möglichkeit, eine Lehrkraft für das Thema zu wählen (wenn aktiviert)
- **Status-Übersicht**: Ansicht des Genehmigungs-/Ablehnungsstatus für jedes Thema
- **Bearbeitung**: Überarbeitung abgelehnter Themen basierend auf Feedback

### Für Lehrkräfte:
- **Themenprüfung**: Überprüfung aller zugewiesenen MPA-Themen
- **Genehmigung/Ablehnung**: Themen annehmen oder mit Begründung ablehnen
- **Übersicht**: Dashboard mit Statistiken zu ausstehenden, genehmigten und abgelehnten Themen
- **Filterfunktion**: Nach Status filtern (Ausstehend, Genehmigt, Abgelehnt)

### Für Administratoren:
- **Fächerverwaltung**: Hinzufügen, Bearbeiten und Deaktivieren von Fächern
- **Lehrkraftauswahl-Toggle**: Aktivierung/Deaktivierung der optionalen Lehrkraftauswahl
- **Zeitraumverwaltung**: Festlegung von Start- und Enddatum für Themeneinreichungen
- **Benutzerverwaltung**: Verwaltung von Schülern, Lehrern und Administratoren

## Installation

1. Laden Sie alle Dateien auf Ihren Webserver hoch
2. Erstellen Sie eine MySQL-Datenbank
3. Importieren Sie die Datei `berufsmesse.sql` für die Basistabellen
4. Importieren Sie die Datei `migrations-mpa.sql` für die MPA-spezifischen Tabellen
5. Passen Sie die Datenbankverbindung in `config.php` an
6. Standard-Login: `admin` / `test`

## MPA-Spezifische Einstellungen

Die folgenden Einstellungen können über das Admin-Dashboard konfiguriert werden:

- `submission_start`: Startdatum für Themeneinreichungen
- `submission_end`: Enddatum für Themeneinreichungen
- `max_topics_per_student`: Anzahl der einzureichenden Themen (Standard: 3)
- `enable_teacher_selection`: Aktiviert/deaktiviert die Lehrkraftauswahl für Schüler

## Technische Details

- **PHP 7.4+** erforderlich
- **MySQL 5.7+** oder **MariaDB 10.2+**
- Verwendet PDO für Datenbankzugriff
- Responsive Design mit Tailwind CSS
- Session-basierte Authentifizierung

## Datenbankstruktur (MPA)

### Tabelle: `subjects`
Speichert verfügbare Fächer für MPA-Einreichungen

### Tabelle: `mpa_topics`
Speichert eingereichte MPA-Themen mit Status (pending/approved/rejected)

### Tabelle: `users`
Benutzer mit Rollen: student, teacher, admin

## Sicherheit

- Passwörter werden mit `password_hash()` verschlüsselt
- SQL-Injection-Schutz durch Prepared Statements
- XSS-Schutz durch Eingabe-Sanitization
- Session-basierte Authentifizierung

## Legacy-Funktionen (Berufsmesse)

Das System behält die ursprüngliche "Berufsmesse"-Funktionalität bei:
- Ausstellerverwaltung
- Raumverwaltung
- Zeitslot-Registrierungen

Diese Funktionen können weiterhin verwendet oder bei Bedarf entfernt werden.

## Support & Entwicklung

Weitere Informationen und Dokumentation finden Sie in den folgenden Dateien:
- `INSTALLATION.md` - Detaillierte Installationsanleitung
- `CHANGES.md` - Änderungsprotokoll
- `migrations-mpa.sql` - MPA-Datenbankmigrationen
