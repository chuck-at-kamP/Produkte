![Logo Produkte](../html/App_Logo.png)

# Bestand und Online-Angebote verwalten
( [Inhalt](content.md) / Bestand und Online-Angebote verwalten )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Unter <strong>Bestand</strong> lassen sich für mehrere Artikel einer Liste
Bestands- und Verkaufszahlen sowie die Kennzeichnungen für den Produktkatalog
und Angebote bearbeiten.
</td></tr></table>

## Artikelliste öffnen

1. In der Produkte-Anwendung im Browser den Menüpunkt **Bestand** öffnen.
2. Unter **Category** die Kategorie auswählen. Die Seite wird dabei neu
   geladen; anschließend eine **Subcategory** auswählen.
3. Unter **Im Bestand** auswählen:
   - **Ja**: Artikel mit einem Bestand größer als null.
   - **Nein**: Artikel mit Bestand genau null.
   - **Alle**: Artikel unabhängig vom Bestand, einschließlich negativer Bestände.
4. Auf **Suchen ...** klicken.

Die Liste enthält die Artikel der gewählten Kategorie und Unterkategorie mit
dem gewählten Bestandsfilter. Für negative Bestände **Alle** auswählen.

## Angaben in der Liste

| Spalte | Bedeutung |
| --- | --- |
| **Id**, **Name** | Kennzeichnen den Artikel. |
| **Bestand** | Aktuell verfügbare Stückzahl; kann in der Zeile geändert werden. |
| **Verkauft** | Erfasste Verkaufszahl; kann in der Zeile geändert werden. |
| **Angebot** | Kennzeichnet den Artikel zusätzlich für die besondere Kategorie `Angebote`. |
| **Online** | Kennzeichnet den Artikel für den Online-Produktkatalog. |

## Änderungen speichern

1. Die gewünschten Zahlen und Kontrollkästchen in einer oder mehreren Zeilen
   ändern. Ein Häkchen bei **Online** soll den Artikel für den Katalog
   freigeben; ohne Häkchen ist er offline. Ein Häkchen bei **Angebot** ordnet
   ihn zusätzlich den Angeboten zu; ohne Häkchen entfällt diese Kennzeichnung.
2. Auf **Ändern** klicken, um die Änderungen in der Produktdatenbank zu
   speichern. Die angezeigten Meldungen beachten.
3. Die Suche erneut ausführen und die gespeicherten Werte kontrollieren.
   Nach dem Speichern kann die Ergebnisliste leer sein, bis erneut gesucht wird.

Vor einem Wechsel des Filters oder der Seite zuerst speichern: Nicht gespeicherte
Änderungen können sonst verloren gehen. Die Zeilen werden einzeln aktualisiert;
bei einer Fehlermeldung die betroffenen Artikel erneut prüfen, da andere
Änderungen bereits gespeichert sein können.

## Wirkung im Produktkatalog

Die Änderungen erscheinen nicht unmittelbar im WooCommerce-Produktkatalog;
dafür ist ein separater Synchronisationslauf notwendig. Dabei gilt:

- Nur Artikel mit aktivem **Online** und einem Bestand größer null werden als
  Shop-Produkte angelegt oder aktualisiert.
- Für einen solchen Artikel ergänzt **Angebot** die WooCommerce-Kategorie
  `Angebote` zusätzlich zu seinen sonstigen Kategorien. Ohne diese
  Kennzeichnung wird sie beim Synchronisieren nicht zugeordnet.
- Ist ein Artikel offline oder sein Bestand nicht positiv, wird ein vorhandenes
  Shop-Produkt beim Synchronisieren gelöscht. Nicht anderweitig verwendete
  Produktbilder können dabei ebenfalls gelöscht werden.

**Online** und **Angebot** sind zunächst Kennzeichnungen in der
Produktdatenbank. Nach dem Synchronisationslauf das Ergebnis im Produktkatalog
kontrollieren. Die [Entwicklerdokumentation zum WooCommerce-Abgleich](woo_sync_entwickler.md)
beschreibt die Synchronisation genauer.

## Wenn etwas nicht funktioniert

- **Die Liste ist leer:** Kategorie, Unterkategorie und Bestandsfilter prüfen
  und erneut **Suchen ...** anklicken.
- **Änderungen sind nicht mehr sichtbar:** Nach **Ändern** erneut suchen und
  die Werte kontrollieren. Fehlermeldungen an die Anwendungsbetreuung
  weitergeben.
- **Der Katalog zeigt noch den alten Zustand:** Den separaten
  WooCommerce-Synchronisationslauf und dessen Meldungen prüfen lassen. Für ein
  Online-Produkt muss auch der Bestand größer null sein.
