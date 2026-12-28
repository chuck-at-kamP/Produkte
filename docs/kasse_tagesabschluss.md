![Logo Produkte](../html/App_Logo.png)

# Tagesabschluss vergleichen
( [Inhalt](content.md) / Tagesabschluss vergleichen )

Im Menü **Tagesabschluss** Jahr, Monat und Tag auswählen und **Anzeigen**
anklicken. Standardmäßig ist das heutige Datum eingestellt.

Die Tabelle zeigt `LINE`, `DATE_TIME` und den Preis der importierten
Journalereignisse. Alle Beträge werden aus Cent in Euro umgerechnet. Verkäufe
werden addiert; Stornos erscheinen als negativer Betrag und werden abgezogen.
Die Summe lässt sich mit dem Tagesabschluss der Kasse vergleichen.

Ereignisse ohne Betrag oder erkannten Typ werden nicht summiert und lösen eine
Warnung aus. Einträge ohne Datum lassen sich keinem Tag zuordnen und werden
ebenfalls gemeldet. Bei unvollständigen Daten ist die Summe ausdrücklich als
unvollständig gekennzeichnet. Keine Ereignisse bedeutet nicht zwingend, dass
keine Verkäufe stattgefunden haben. Eine übereinstimmende Summe beweist nicht,
dass das Journal vollständig ist; auch andere, nicht importierte Ereignistypen
können Abweichungen verursachen.

## Einrichtung

Für bestehende Datenbanken nach `sql/kasse_journal_details.sql` einmalig
`sql/kasse_journal_event_type.sql` ausführen. Bei neu angelegter Tabelle enthält
`sql/kasse.sql` bereits alle Felder. Bei anderem Datenbanknamen `USE produkte`
entsprechend anpassen. Eine Sicherung vor der Änderung erstellen.

Anschließend bereits importierte Journale erneut importieren, damit die
fehlenden Ereignistypen und gegebenenfalls Datum und Preis ergänzt werden;
Bestände werden dabei nicht erneut gebucht. Nicht verfügbare alte Journale
bleiben unvollständig. Die Menüänderung in `config/produkte/frame_web.php`
gegebenenfalls in die aktive externe Konfiguration übernehmen.
