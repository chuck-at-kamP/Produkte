![Logo Produkte](../html/App_Logo.png)

# Statistik
( [Inhalt](content.md) / Statistik )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Die Statistik zeigt eine Übersicht über Artikel, Bestand und verkaufte
Stückzahlen sowie eine Liste ausgewählter Artikel.
</td></tr></table>

## Statistik öffnen

In der Produkte-Anwendung im Menü **Statistik** auswählen. Die Seite wird im
Browser geöffnet; sie verändert keine Artikeldaten.

## Übersicht lesen

Die obere Tabelle erscheint beim Öffnen der Seite. Sie fasst die Daten nach
Unterkategorien und Kategorien zusammen und zeigt am Ende eine Gesamtsumme.
Kategorie- und Gesamtsummen sind grau hervorgehoben.

| Spalte | Bedeutung |
| --- | --- |
| **Category** | Kategorie der Artikel |
| **Subcategory** | Unterkategorie; `All` kennzeichnet die Summe einer Kategorie |
| **Artikel** | Anzahl verschiedener Artikel in der jeweiligen Gruppe, nicht die Stückzahl |
| **Bestand** | Summe der erfassten Bestandsmengen |
| **Verkauft** | Summe der erfassten Verkaufszahlen |
| **Gesamt** | Summe aus Bestand und verkauft für die Artikel der Gruppe; siehe Hinweis zu leeren Verkaufszahlen unten |

Die dunkelgraue Zeile mit **Category `All`** zeigt die Summe über alle Artikel.
Die Übersicht umfasst die Artikel der Produktdatenbank unabhängig von ihrem
Online-Status und zeigt keinen begrenzten Zeitraum. Preise, Umsatz, Kosten und
Gewinn werden auf dieser Web-Statistikseite nicht angezeigt.

**Wichtige Einschränkungen:**

- Die Unterkategorien werden derzeit nur nach ihrem Namen zusammengefasst,
  nicht zusätzlich nach Kategorie. Kommt derselbe Unterkategoriename in mehreren
  Kategorien vor, können die Unterkategoriezeilen zusammengefasste oder einer
  falschen Kategorie zugeordnete Werte zeigen; dadurch können auch
  Kategoriesummen an unpassender Stelle erscheinen. Betroffene Zahlen vor der
  Verwendung prüfen lassen.
- Ist die verkaufte Anzahl eines Artikels nicht eingetragen, zählt dieser Artikel
  in **Artikel** und **Bestand** mit. Sein Beitrag zu **Gesamt** wird aber
  nicht addiert. **Gesamt** muss daher nicht gleich **Bestand + Verkauft** sein.
- Der [Kassenimport](kasse_import.md) verändert den Bestand, aber nicht die
  erfasste Verkaufszahl. **Verkauft** ist deshalb nicht automatisch eine
  vollständige Auswertung der Kassenverkäufe.

## Einzelne Artikel anzeigen

Unter der Übersicht befindet sich ein Filter für die darunterstehende
Artikelliste:

1. Bei **Category** eine Kategorie auswählen. Die Seite wird neu geladen und
   die dazugehörigen Unterkategorien werden angeboten.
2. Bei **Subcategory** eine Unterkategorie auswählen.
3. Unter **Im Bestand** den gewünschten Bereich wählen:
   - **Ja**: Bestand größer als null.
   - **Nein**: Bestand genau null.
   - **Alle**: alle Bestände, auch negative.
4. Auf **Suchen ...** klicken.

Die untere Tabelle zeigt für passende Artikel Name, ID, Kategorie,
Unterkategorie, Bestand und verkaufte Anzahl. Die Suche verändert **nicht** die
obere Gesamtübersicht; diese bleibt eine Auswertung aller Artikel.

## Wenn etwas nicht funktioniert

- **Die Artikelliste ist leer:** Kategorie, Unterkategorie und Bestandsfilter
  kontrollieren und erneut **Suchen ...** anklicken. Negative Bestände
  erscheinen nur bei **Alle**.
- **Summen wirken unerwartet:** Gleichnamige Unterkategorien, nicht
  eingetragene Verkaufszahlen und den Hinweis zum Kassenimport oben beachten.
  Bei weiterhin unklaren Werten die Anwendungsbetreuung informieren.
