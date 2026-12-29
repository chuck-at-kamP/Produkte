![Logo Produkte](../html/App_Logo.png)

# Unterschiede zu WooCommerce anzeigen
( [Inhalt](content.md) / Unterschiede zu WooCommerce anzeigen )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Der Menüpunkt <strong>Differenz</strong> vergleicht Artikel der
Produktdatenbank mit Produkten im WooCommerce-Shop und zeigt Abweichungen an.
</td></tr></table>

## Vergleich öffnen

Im Browser in der Produkte-Anwendung den Menüpunkt **Differenz** wählen. Der
Vergleich startet beim Öffnen der Seite automatisch. Dazu müssen die
Produktdatenbank und WooCommerce erreichbar sein.

Die Seite liest Daten, ändert aber weder Artikel noch Shop-Produkte. Um den
aktuellen Stand erneut zu prüfen, die Seite neu laden.

## Ergebnis verstehen

Oberhalb der Tabelle stehen die Anzahl der Datenbankprodukte, die Anzahl
der **aktiven Produkte verglichen** und die Anzahl der **Unterschiede**.
Als aktiv für den Vergleich gilt ein Datenbankartikel, der online ist und
einen Bestand größer null hat. Als verglichen werden davon nur Artikel
gezählt, für die ein passendes Shop-Produkt gefunden wurde.

Wenn keine Abweichung festgestellt wurde, erscheint **Keine Unterschiede
gefunden**. Das bedeutet nur, dass die hier geprüften Merkmale übereinstimmen;
es ist keine vollständige Prüfung aller Shop-Daten.

| Spalte | Bedeutung |
| --- | --- |
| **ID** | ID des Artikels in der Produktdatenbank; `—`, wenn kein passender Datenbankartikel gefunden wurde |
| **SKU** | Artikelkennung im Shop; für Datenbankartikel `item-<ID>` |
| **Feld** | Das abweichende Merkmal, beispielsweise Preis oder Bestand |
| **Datenbank** | Erwarteter Wert aus der Produktdatenbank |
| **WooCommerce** | Wert oder Zustand im Shop |

Ein Produkt kann für mehrere Felder je eine eigene Zeile erzeugen. Die Zahl
der Unterschiede ist daher nicht unbedingt die Zahl betroffener Produkte.
`(leer)` kennzeichnet einen leeren Wert.

## Welche Unterschiede werden angezeigt?

- Ein aktiver Artikel fehlt im Shop, oder ein offline geschalteter Artikel
  beziehungsweise Artikel mit nicht positivem Bestand ist noch im Shop.
- Ein Shop-Produkt mit SKU hat keinen zugeordneten Datenbankartikel.
- Bei einem passenden aktiven Produkt weichen Name, Preis, Kurzbeschreibung,
  Beschreibung, Lagerverwaltung, Bestand, Veröffentlichungsstatus,
  Kategorien oder das erste Bild ab.
- Nichtleere Zusatzangaben aus der Datenbank wie Barcode, Zustand, Geschlecht,
  Einkaufspreis und Lagerort werden mit den entsprechenden Shop-Metadaten
  verglichen.

Für den Bildvergleich wird der Dateiname des ersten Shop-Bilds verwendet,
nicht dessen Bildinhalt. Weitere Bilder werden nicht geprüft. Shop-Produkte
ohne SKU werden bei der Zuordnung übersprungen; leere Zusatzangaben aus der
Datenbank werden nicht auf veraltete Shop-Metadaten geprüft.

**Wichtig:** Auch Shop-SKUs, die nicht dem Schema `item-<ID>` entsprechen,
können als fehlendes Datenbankprodukt angezeigt werden. Eine solche Meldung
ist nicht automatisch eine Aufforderung, das Shop-Produkt zu löschen.

## Bei Abweichungen

1. Artikel anhand von **ID**, **SKU** und **Feld** prüfen und klären, welcher
   Wert richtig ist.
2. Daten bei Bedarf über [Artikel ändern](web_artikel_verwalten.md#ändern)
   beziehungsweise mit der Anwendungsbetreuung korrigieren.
3. Falls erforderlich, den separaten WooCommerce-Synchronisationslauf
   durchführen lassen und **Differenz** erneut öffnen.

Der Vergleich führt keine Synchronisation durch. Die Synchronisation kann
Shop-Produkte löschen, wenn Artikel offline sind oder keinen positiven Bestand
haben; Details stehen unter [Bestand und Online-Angebote](stock.md#wirkung-im-produktkatalog).
Bereits aus der Datenbank gelöschte Artikel werden vom normalen
Synchronisationslauf nicht automatisch aus WooCommerce entfernt.

## Wenn etwas nicht funktioniert

Wird statt der Tabelle eine Fehlermeldung angezeigt, die Meldung an die
Anwendungsbetreuung weitergeben. Mögliche Ursachen sind eine nicht erreichbare
Datenbank oder WooCommerce-API sowie fehlende oder falsche Zugangsdaten.
