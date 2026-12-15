<?php
include_once "_config.php";
include_once "init.php";
include_once "Vocabulary.php";

class Modules
{
    public $form = array();
    private $copy = false;
    private $authors = "";
    private $editors = "";
    private $preset = array();
    private $first = 1;
    private $last = 1;
    private $authorcount = 0;
    private $user = '';
    private $userlist = array();
    private $conference = array();
    private $fields = array();
    private $type = '';
    private string $entity = 'activities';


    public $all_modules = array(
        "authors" => [
            "fields" => ["authors" => [
                [
                    "last" => "Koblitz",
                    "first" => "Julia",
                    "aoi" => true,
                    "position" => "first",
                    "user" => "jkoblitz",
                    "approved" => true,
                    "sws" => 2
                ],
                [
                    "last" => "Koblitz",
                    "first" => "Dominic",
                    "aoi" => true,
                    "position" => "last",
                    "user" => "dkoblitz",
                    "approved" => true,
                    "sws" => 0.3
                ]
            ]],
            "name" => "Authors",
            "name_de" => "Autoren",
            'label' => 'forms.authors_responsible',
            "description" => "A compressed module for authors, with 'tag-like' input fields for authors. Supports multiple authors, drag-and-drop, auto-suggest and affiliation-flagging via double click.",
            "description_de" => "Ein komprimiertes Modul für Autoren, mit 'tag-ähnlichen' Eingabefeldern für Autoren. Unterstützt mehrere Autoren, Drag-and-Drop, Auto-Suggest und Affiliation-Flagging per Doppelklick.",
            "width" => 0,
            "portfolio" => "impossible",
            "tags" => ['authors'],
            "section" => "authors",
            "entities" => ['activities', 'initiatives']
        ],
        "author-table" => [
            "fields" => ["authors" => [
                [
                    "last" => "Koblitz",
                    "first" => "Julia",
                    "aoi" => true,
                    "position" => "first",
                    "user" => "jkoblitz",
                    "approved" => true,
                    "sws" => 2
                ],
                [
                    "last" => "Koblitz",
                    "first" => "Dominic",
                    "aoi" => true,
                    "position" => "last",
                    "user" => "dkoblitz",
                    "approved" => true,
                    "sws" => 0.3
                ]
            ]],
            "name" => "Author Table",
            "name_de" => "Autoren-Tabelle",
            'label' => 'forms.authors_responsible',
            "description" => "A comprehensive table for authors, with individual input fields for authors, including first an last name, position, username and an affiliation checkbox. Supports multiple authors, drag-and-drop, and auto-suggest on username field.",
            "description_de" => "Eine umfassende Tabelle für Autoren, mit individuellen Eingabefeldern für Autoren, einschließlich Vor- und Nachname, Position, Benutzername und einem Affiliation-Checkbox. Unterstützt mehrere Autoren, Drag-and-Drop und Auto-Suggest im Benutzernamenfeld.",
            "width" => 0,
            "portfolio" => "impossible",
            "tags" => ['authors'],
            "section" => "authors",
            "entities" => ['activities']
        ],
        "book-series" => [
            "fields" => ["series" => 'Book Series on Open Source Systems'],
            "name" => "Book-Series",
            "name_de" => "Bücherreihe",
            'label' => 'forms.book_series',
            "description" => "A field for the book series, where the publication is part of.",
            "description_de" => "Ein Feld für die Buchreihe, zu der die Publikation gehört.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "book-title" => [
            "fields" => ["book" => 'Research Information Systems'],
            "name" => "Book Title",
            "name_de" => "Buchtitel",
            'label' => 'activities.book_title',
            "description" => "A field for the book title, where the publication is part of.",
            "description_de" => "Ein Feld für den Buchtitel, zu dem die Publikation gehört.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "city" => [
            "fields" => ["city" => 'Helmstedt, Deutschland'],
            "name" => "City",
            "name_de" => "Stadt",
            'label' => 'forms.city',
            "description" => "A field for a city, e.g for the publisher of a book or for a conference location.",
            "description_de" => "Ein Feld für eine Stadt, z.B. für den Verlag eines Buches oder für einen Konferenzort.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['general', 'location'],
            "section" => "bibliography",
            "entities" => ['activities', 'initiatives']
        ],
        "conference" => [
            "fields" => ["conference" => '1st CRIS Conference'],
            "name" => "Conference",
            "name_de" => "Konferenz",
            'label' => 'common.event',
            "description" => "A field for the name of a conference/event.",
            "description_de" => "Ein Feld für den Namen einer Konferenz/Veranstaltung.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['event'],
            "section" => "events",
            "entities" => ['activities']
        ],
        "correction" => [
            "fields" => ["correction" => true],
            "name" => "Correction",
            "name_de" => "Correction",
            'label' => 'activities.correction',
            "description" => "Checkbox for a correction flag.",
            "description_de" => "Checkbox für eine Korrekturmarkierung.",
            "width" => 12,
            "portfolio" => false,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "date-range" => [
            "fields" => ["start" => ["year" => 2022, "month" => 9, "day" => 6], "end" => ["year" => 2022, "month" => 9, "day" => 8]],
            "name" => "Date Range",
            "name_de" => "Zeitspanne",
            'label' => 'projects.time_frame',
            "description" => "A field for a date range, e.g. for a event. <b>Important</b>: If the end date is not set, the date is assumed to be only one day! If you want an ongoing event, please use the 'date-range-ongoing' module.",
            "description_de" => "Ein Feld für einen Zeitraum, z.B. für eine Konferenz. <b>Wichtig</b>: Wenn das Enddatum nicht gesetzt ist, wird das Datum als nur ein Tag angenommen! Wenn Sie ein laufendes Ereignis möchten, verwenden Sie bitte das Modul 'date-range-ongoing'.",
            "width" => 6,
            "portfolio" => "always",
            "tags" => ['date', 'important'],
            "section" => "dates",
            "entities" => ['activities', 'events']
        ],
        "date-range-ongoing" => [
            "fields" => ["start" => ["year" => 2022, "month" => 9, "day" => 6], "end" => null],
            "name" => "Date Range Ongoing",
            "name_de" => "Zeitspanne laufend",
            'label' => 'projects.time_frame',
            "description" => "A field for a possibly ongoing date range, e.g. for a membership. <b>Important</b>: If the end date is not set, the date is assumed to be ongoing! If you want a fixed date range, please use the 'date-range' module.",
            "description_de" => "Ein Feld für einen möglicherweise laufenden Zeitraum, z.B. für eine Mitgliedschaft. <b>Wichtig</b>: Wenn das Enddatum nicht gesetzt ist, wird das Datum als laufend angenommen! Wenn Sie einen festen Zeitraum möchten, verwenden Sie bitte das Modul 'date-range'.",
            "width" => 6,
            "portfolio" => "always",
            "tags" => ['date', 'important'],
            "section" => "dates",
            "entities" => ['activities', 'initiatives', 'cooperations']
        ],
        "date" => [
            "fields" => ["year" => 2023, "month" => 5, "day" => 4],
            "name" => "Date",
            "name_de" => "Datum",
            'label' => 'common.date',
            "description" => "A field for a date, divided into year, month and day. A shortcut button for today's date is available.",
            "description_de" => "Ein Feld für ein Datum, aufgeteilt in Jahr, Monat und Tag. Ein Shortcut-Button für das heutige Datum ist verfügbar.",
            "width" => 12,
            "portfolio" => "always",
            "tags" => ['date', 'important'],
            "section" => "dates",
            "entities" => ['activities']
        ],
        "details" => [
            "fields" => ["details" => "Weitere Details"],
            "name" => "Details",
            "name_de" => "Details",
            'label' => 'common.details',
            "description" => "A field for additional details, e.g. for a grant.",
            "description_de" => "Ein Feld für weitere Details, z.B. für ein Stipendium.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['general'],
            "section" => "others",
            "entities" => ['activities', 'initiatives']
        ],
        "doctype" => [
            "fields" => ["doc_type" => 'White Paper'],
            "name" => "Document type",
            "name_de" => "Dokumententyp",
            'label' => 'documents.document_type',
            "description" => "A field for the document type, e.g. for a report.",
            "description_de" => "Ein Feld für den Dokumententyp, z.B. für einen Bericht.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "doi" => [
            "fields" => ["doi" => '10.1234/idk/invalid'],
            "name" => "DOI",
            "name_de" => "DOI",
            'label' => 'activities.doi',
            "description" => "A field for the Digital Object Identifier (DOI) of a publication. This field is used to uniquely identify a publication.",
            "description_de" => "Ein Feld für den Digital Object Identifier (DOI) einer Publikation. Dieses Feld wird verwendet, um eine Publikation eindeutig zu identifizieren.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['important', 'publication'],
            "section" => "key",
            "entities" => ['activities']
        ],
        "edition" => [
            "fields" => ["edition" => 2],
            "name" => "Edition",
            "name_de" => "Edition",
            'label' => 'activities.edition',
            "description" => "A field for the edition of a publication, e.g. for a book.",
            "description_de" => "Ein Feld für die Auflage einer Publikation, z.B. für ein Buch.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "editor" => [
            "fields" => ["editors" => [
                [
                    "last" => "Koblitz",
                    "first" => "Julia",
                    "aoi" => true,
                    "position" => "first",
                    "user" => "jkoblitz",
                    "approved" => true,
                    "sws" => 2
                ],
                [
                    "last" => "Koblitz",
                    "first" => "Dominic",
                    "aoi" => true,
                    "position" => "last",
                    "user" => "dkoblitz",
                    "approved" => true,
                    "sws" => 0.3
                ]
            ]],
            "name" => "Editors",
            "name_de" => "Herausgeber",
            'label' => 'activities.editors',
            "description" => "A compressed module for editors, with 'tag-like' input fields for editors. Supports multiple editors, drag-and-drop, auto-suggest and affiliation-flagging via double click.",
            "description_de" => "Ein komprimiertes Modul für Herausgeber, mit 'tag-ähnlichen' Eingabefeldern für Herausgeber. Unterstützt mehrere Herausgeber, Drag-and-Drop, Auto-Suggest und Affiliation-Flagging per Doppelklick.",
            "width" => 12,
            "portfolio" => "impossible",
            "tags" => ['authors', 'publication'],
            "section" => "authors",
            "entities" => ['activities']
        ],
        "editorial" => [
            "fields" => ["editor_type" => 'Guest Editor'],
            "name" => "Editor Type",
            "name_de" => "Art der Herausgabe",
            'label' => 'forms.editorial_type',
            "description" => "A field for the editorial type, e.g. for a special issue.",
            "description_de" => "Ein Feld für den Herausgebertyp, z.B. für eine Sonderausgabe.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "event-select" => [
            "fields" => [],
            "name" => "Event Selector",
            "name_de" => "Veranstaltungsauswahl",
            'label' => 'forms.event_autofill',
            "description" => "A field for selecting an event that has been entered in the system. If the user clicks on an event, date, loation and event name are automatically filled in.",
            "description_de" => "Ein Feld zum Auswählen einer Veranstaltung, die bereits im System erfasst wurde. Wenn ein:e Benutzer:in auf eine Veranstaltung klickt, werden Datum, Ort und Veranstaltungsname automatisch ausgefüllt.",
            "width" => 0,
            "portfolio" => "impossible",
            "tags" => ['event', 'modificator'],
            "section" => "",
            "entities" => ['activities']
        ],
        "funding_type" => [
            "fields" => ["funding_type" => 'Third-Party Funded'],
            "name" => "Funding Type",
            "name_de" => "Art der Finanzierung",
            'label' => 'projects.funding_type_project_fields',
            "description" => "A field for the type of financing, e.g., for a scholarship. The values are managed via the vocabulary and are identical to the values from the data field in projects.",
            "description_de" => "Ein Feld für die Art der Finanzierung, z.B. für ein Stipendium. Die Werte werden über das Vokabular verwaltet und sind identisch zu den Werten aus dem Datenfeld in Projekten.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['general'],
            "section" => "others",
            "entities" => ['activities', 'initiatives', 'projects']
        ],
        "guest" => [
            "fields" => ["category" => 'guest scientist'],
            "name" => "Guest Category",
            "name_de" => "Gäste-Kategorie",
            'label' => 'forms.guest_category',
            "description" => "A field for the category of a guest, can be one of the following: guest scientist, lecture internship, student internship, other.",
            "description_de" => "Ein Feld für die Kategorie eines Gastes, kann eine der folgenden sein: Gastwissenschaftler:in, Pflichtpraktikum im Rahmen des Studium, Schülerpraktikum, Sonstiges.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['people'],
            "show" => false,
            "section" => "people",
            "entities" => ['activities']
        ],
        "guest-category" => [
            "fields" => ["category" => 'guest scientist'],
            "name" => "Guest Category",
            "name_de" => "Gäste-Kategorie",
            'label' => 'forms.guest_category',
            "description" => "A field for the category of a guest, can be one of the following: guest scientist, lecture internship, student internship, other.",
            "description_de" => "Ein Feld für die Kategorie eines Gastes, kann eine der folgenden sein: Gastwissenschaftler:in, Pflichtpraktikum im Rahmen des Studium, Schülerpraktikum, Sonstiges.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['people'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "gender" => [
            "fields" => ["gender" => 'f'],
            "name" => "Gender",
            "name_de" => "Geschlecht",
            'label' => 'common.gender',
            "description" => "A field to select the gender of a person. Can be one of the following: male, female, non-binary, not specified.",
            "description_de" => "Ein Feld zur Auswahl des Geschlechts einer Person. Kann eines der folgenden sein: männlich, weiblich, divers, nicht spezifiziert.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['people'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "nationality" => [
            "fields" => ["country" => 'DE'],
            "name" => "Nationality",
            "name_de" => "Nationalität",
            'label' => 'forms.nationality',
            "description" => "A synonym for the 'country' field, used for persons.",
            "description_de" => "Ein Synonym für das Feld 'Land', das für Personen verwendet wird.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['people', 'location'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "country" => [
            "fields" => ["country" => 'DE'],
            "name" => "Country",
            "name_de" => "Land",
            'label' => 'common.country',
            "description" => "A field for a country, that can be selected from a list and is saved as a two-letter ISO country code.",
            "description_de" => "Ein Feld für ein Land, das aus einer Liste ausgewählt werden kann und als zweistelliger ISO-Ländercode gespeichert wird.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['location'],
            "section" => "locations",
            "entities" => ['activities', 'initiatives', 'events']
        ],
        "countries" => [
            "fields" => ["countries" => ['DE', 'AT', 'CH']],
            "name" => "Countries",
            "name_de" => "Länder",
            'label' => 'common.countries',
            "description" => "A field for a list of countries, that can be selected from a list and is saved as a two-letter ISO country code.",
            "description_de" => "Ein Feld für eine Liste von Ländern, die aus einer Liste ausgewählt werden können und als zweistelliger ISO-Ländercode gespeichert werden.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['location'],
            "section" => "locations",
            "entities" => ['activities', 'initiatives', 'projects']
        ],
        "abstract" => [
            "fields" => ["abstract" => 'OSIRIS ist einzigartig in seinen Konfigurationsmöglichkeiten. Während sich viele andere CRIS nur auf Publikationen beschränken, kann in OSIRIS eine Vielzahl an Aktivitäten hinzugefügt werden.'],
            "name" => "Abstract",
            "name_de" => "Zusammenfassung",
            'label' => 'projects.abstract',
            "description" => "A field for the abstract, summarizing an activity.",
            "description_de" => "Ein Feld für die Zusammenfassung, die eine Aktivität zusammenfasst.",
            "width" => 0,
            "portfolio" => true,
            "tags" => ['publication', 'important'],
            "section" => "summary",
            "entities" => ['activities', 'projects']
        ],
        "isbn" => [
            "fields" => ["isbn" => '979-8716615502'],
            "name" => "ISBN",
            "name_de" => "ISBN",
            'label' => 'activities.isbn',
            "description" => "A field for the International Standard Book Number (ISBN) of a publication. This field is used to uniquely identify a book.",
            "description_de" => "Ein Feld für die Internationale Standardbuchnummer (ISBN) einer Publikation. Dieses Feld wird verwendet, um ein Buch eindeutig zu identifizieren.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "key",
            "entities" => ['activities']
        ],
        "issn" => [
            "fields" => ["issn" => ["1362-4962", "0305-1048"]],
            "name" => "ISSN",
            "name_de" => "ISSN",
            'label' => 'journals.issn',
            "description" => "A field for the International Standard Serial Number (ISSN) of a publication. This field is used to uniquely identify a journal. May contain multiple ISSNs, separated by comma.",
            "description_de" => "Ein Feld für die Internationale Standardnummer für fortlaufende Sammelwerke (ISSN) einer Publikation. Dieses Feld wird verwendet, um eine Zeitschrift eindeutig zu identifizieren. Kann mehrere ISSNs enthalten, die durch Komma getrennt sind.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "issue" => [
            "fields" => ["issue" => "D1"],
            "name" => "Issue",
            "name_de" => "Issue",
            'label' => 'activities.issue',
            "description" => "A field for the issue of a publication, e.g. for a journal.",
            "description_de" => "Ein Feld für das Heft einer Publikation, z.B. für eine Zeitschrift.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "iteration" => [
            "fields" => ["iteration" => "annual"],
            "name" => "Iteration",
            "name_de" => "Häufigkeit",
            'label' => 'forms.iteration',
            "description" => "A field for the iteration of an event, e.g. for a conference. Possible values are: continously or once.",
            "description_de" => "Ein Feld für die Häufigkeit einer Veranstaltung, z.B. für eine Konferenz. Mögliche Werte sind: kontinuierlich oder einmalig.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['event'],
            "section" => "events",
            "entities" => ['activities']
        ],
        "journal" => [
            "fields" => ["journal" => 'Information Systems Research', "journal_id" => null],
            "name" => "Journal",
            "name_de" => "Journal",
            'label' => 'forms.journal',
            "description" => "A field for selecting a journal from the database. If the journal does not exist yet, the user will be prompted to select one from an online catalogue that will be then saved into the database.",
            "description_de" => "Ein Feld zum Auswählen eines Journals (Zeitschrift) aus der Datenbank. Wenn das Journal noch nicht existiert, wird der Benutzer aufgefordert, eines aus einem Online-Katalog auszuwählen, das dann in die Datenbank gespeichert wird.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "lecture-invited" => [
            "fields" => ["invited_lecture" => true],
            "name" => "Invited lecture",
            "name_de" => "Eingeladener Vortrag",
            'label' => 'activities.invited_lecture',
            "description" => "Checkbox for an invited lecture flag.",
            "description_de" => "Checkbox für eine eingeladene Vortragsmarkierung.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['event'],
            "section" => "events",
            "entities" => ['activities']
        ],
        "lecture-type" => [
            "fields" => ["lecture_type" => 'short'],
            "name" => "Lecture Length",
            "name_de" => "Vortragslänge",
            'label' => 'forms.lecture_length',
            "description" => "A field for the length of a lecture, e.g. for a conference. Possible values are: short, medium, long.",
            "description_de" => "Ein Feld für die Länge eines Vortrags, z.B. für eine Konferenz. Mögliche Werte sind: kurz, mittel, lang.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['event'],
            "section" => "events",
            "entities" => ['activities']
        ],
        "license" => [
            "fields" => ["license" => 'MIT'],
            "name" => "License",
            "name_de" => "Lizenz",
            'label' => 'common.license',
            "description" => "A field for the license, e.g. for software.",
            "description_de" => "Ein Feld für die Lizenz, z.B. für Software.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['software', 'publication'],
            "section" => "key",
            "entities" => ['activities', 'initiatives']
        ],
        "link" => [
            "fields" => ["link" => 'https://osiris-app.de'],
            "name" => "Link",
            "name_de" => "Link",
            'label' => 'common.link',
            "description" => "A field for a link, e.g. for an event.",
            "description_de" => "Ein Feld für einen Link, z.B. für eine Veranstaltung.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['general', 'important'],
            "section" => "key",
            "entities" => ['activities', 'initiatives']
        ],
        "location" => [
            "fields" => ["location" => 'Braunschweig, Germany'],
            "name" => "Location",
            "name_de" => "Ort",
            'label' => 'common.location',
            "description" => "A field for the more general location, e.g. for an event. If you want to specify a city an country, please use the 'city' and 'country' modules.",
            "description_de" => "Ein Feld für den allgemeineren Ort, z.B. für eine Veranstaltung. Wenn Sie eine Stadt und ein Land angeben möchten, verwenden Sie bitte die Module 'city' und 'country'.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['location'],
            "section" => "locations",
            "entities" => ['activities', 'initiatives', 'events']
        ],
        "magazine" => [
            "fields" => ["magazine" => 'Apothekenumschau'],
            "name" => "Magazine",
            "name_de" => "Magazin",
            'label' => 'forms.magazine_venue',
            "description" => "A field for the magazine or publication venue, where the publication is part of. Not standardized and typically used if no journal is given.",
            "description_de" => "Ein Feld für das Magazin oder den Veröffentlichungsort, zu dem die Publikation gehört. Nicht standardisiert und typischerweise verwendet, wenn keine Zeitschrift angegeben ist.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "name" => [
            "fields" => ["name" => ''],
            "name" => "Name",
            "name_de" => "Name",
            'label' => 'common.name',
            "description" => "A field for the name.",
            "description_de" => "Ein Feld für den Namen.",
            "width" => 6,
            "portfolio" => "always",
            "tags" => ['general'],
            "section" => "key",
            "entities" => ['activities', 'initiatives', 'projects', 'events']
        ],
        "online-ahead-of-print" => [
            "fields" => ["epub" => true],
            "name" => "Online Ahead Of Print",
            "name_de" => "Online Ahead Of Print",
            'label' => 'activities.online_ahead_of_print',
            "description" => "Checkbox for an online ahead of print flag. This flag is used to indicate that a publication is available online before it is published in a journal. Checking will lead to a frequent reminder to update the publication status.",
            "description_de" => "Checkbox für eine Online Ahead Of Print-Markierung. Dieses Flag wird verwendet, um anzuzeigen, dass eine Publikation online verfügbar ist, bevor sie in einer Zeitschrift veröffentlicht wird. Das Ankreuzen führt zu einer gelegentlichen Erinnerung, den Publikationsstatus zu überprüfen.",
            "width" => 12,
            "portfolio" => false,
            "tags" => ['publication', 'important'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "openaccess" => [
            "fields" => ["open_access" => true],
            "name" => "Open Access",
            "name_de" => "Open Access",
            'label' => 'journals.open_access',
            "description" => "Checkbox for an open access flag. This flag is used to indicate that a publication is freely available online. Important: If the actual open access status is important, please use the 'openaccess-status' module.",
            "description_de" => "Checkbox für eine Open-Access-Markierung. Dieses Flag wird verwendet, um anzuzeigen, dass eine Publikation frei online verfügbar ist. Wichtig: Wenn der tatsächliche Open-Access-Status wichtig ist, verwenden Sie bitte das Modul 'openaccess-status'.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['publication', 'important'],
            "section" => "key",
            "entities" => ['activities']
        ],
        "openaccess-status" => [
            "fields" => ["open_access" => true, "oa_status" => 'gold'],
            "name" => "Open Access Status",
            "name_de" => "Open Access Status",
            'label' => 'activities.open_access_status',
            "description" => "A field for the open access status of a publication. Possible values are: gold, green, hybrid, bronze, closed.",
            "description_de" => "Ein Feld für den Open-Access-Status einer Publikation. Mögliche Werte sind: gold, green, hybrid, bronze, closed.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'important'],
            "section" => "key",
            "entities" => ['activities']
        ],
        "pages" => [
            "fields" => ["pages" => 'D1531-8'],
            "name" => "Pages",
            "name_de" => "Seiten",
            'label' => 'activities.pages',
            "description" => "A field for the pages of a publication, e.g. for a journal.",
            "description_de" => "Ein Feld für die Seiten einer Publikation, z.B. für eine Zeitschrift.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "patent-ipc" => [
            "fields" => ["ipc" => ["A01B", "C07D 13/01"]],
            "name" => "Patent IPC",
            "name_de" => "Patent IPC",
            "label" => "Patent IPC",
            "label_de" => "Patent IPC",
            "description" => "A field for the International Patent Classification (IPC) of a patent. This field is used to categorize patents according to their technical content. May contain multiple IPC codes, separated by comma.",
            "description_de" => "Ein Feld für die Internationale Patentklassifikation (IPC) eines Patents. Dieses Feld wird verwendet, um Patente nach ihrem technischen Inhalt zu kategorisieren. Kann mehrere IPC-Codes enthalten, die durch Komma getrennt sind.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['patent'],
            "section" => "patents",
            "entities" => ['activities']
        ],
        "patent-number" => [
            "fields" => ["patent-number" => ["DE102004001234B4"]],
            "name" => "Patent Number",
            "name_de" => "Patentnummer",
            "label" => "Patent Number",
            "label_de" => "Patentnummer",
            "description" => "A field for the patent number of a patent.",
            "description_de" => "Ein Feld für die Patentnummer eines Patents.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['patent'],
            "section" => "patents",
            "entities" => ['activities']
        ],
        "patent-status" => [
            "fields" => ["patent-status" => ["granted", "withdrawn"]],
            "name" => "Patent Status",
            "name_de" => "Patentstatus",
            "label" => "Patent Status",
            "label_de" => "Patentstatus",
            "description" => "A field for the status of a patent.",
            "description_de" => "Ein Feld für den Status eines Patents.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['patent'],
            "section" => "patents",
            "entities" => ['activities']
        ],
        "patent-published" => [
            "fields" => ["patent-publication" => "2024-01-01"],
            "name" => "Patent Publication Date",
            "name_de" => "Patentveröffentlichungsdatum",
            "label" => "Patent Publication Date",
            "label_de" => "Patentveröffentlichungsdatum",
            "description" => "Field for the publication date of a patent.",
            "description_de" => "Feld für das Veröffentlichungsdatum eines Patents.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['patent'],
            "section" => "patents",
            "entities" => ['activities']
        ],
        "peer-reviewed" => [
            "fields" => ["peer-reviewed" => true],
            "name" => "Peer-Reviewed",
            "name_de" => "Peer-Reviewed",
            'label' => 'activities.peer_reviewed_label',
            "description" => "Checkbox for a peer-reviewed flag. This flag is used to indicate that a publication has been peer-reviewed.",
            "description_de" => "Checkbox für eine Peer-Reviewed-Markierung. Dieses Flag wird verwendet, um anzuzeigen, dass eine Publikation peer-reviewed wurde.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'important'],
            "section" => "key",
            "entities" => ['activities']
        ],
        "person" => [
            "fields" => ["name" => "Koblitz, Julia", "affiliation" => "OSIRIS Solutions", "academic_title" => "Dr."],
            "name" => "Person",
            "name_de" => "Person",
            'label' => 'forms.person_details',
            "description" => "A fieldset for a person, including name, affiliation and academic title.",
            "description_de" => "Ein Feldset für eine Person, einschließlich Name, Affiliation und akademischem Titel.",
            "width" => 0,
            "portfolio" => true,
            "tags" => ['people'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "person-only" => [
            "fields" => ["name" => "Koblitz, Julia"],
            "name" => "Person",
            "name_de" => "Person",
            'label' => 'activities.name_last_name_given_name',
            "description" => "A field for a person with only the name.",
            "description_de" => "Ein Feld für eine Person nur mit dem Namen.",
            "width" => 0,
            "portfolio" => true,
            "tags" => ['people'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "person-organization" => [
            "fields" => ["name" => "Koblitz, Julia", "organization" => "OSIRIS Solutions"],
            "name" => "Person with organization (ROR)",
            "name_de" => "Person mit Organisation (ROR)",
            'label' => 'forms.person_details',
            "description" => "A fieldset for a person including an organization from the catalogue and a ROR search. Cannot be combined with the 'person' or the 'organization' module.",
            "description_de" => "Ein Feldser für eine Person inkl. der Affiliation mit einer Organisation aus dem Katalog inkl. ROR-Suche. Kann nicht mit den Feldern 'person' oder 'organization' verknüpft werden.",
            "width" => 0,
            "portfolio" => true,
            "tags" => ['people'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "title-loc" => [
            "fields" => ["title" => ['en' => '', 'de' => '']],
            "name" => "Title (localized)", "name_de" => "Titel (mehrsprachig)",
            'label' => 'common.title',
            "description" => "A multilingual title using the configured content languages.",
            "description_de" => "Mehrsprachiges Feld für Titel in den konfigurierten Inhaltssprachen.",
            "width" => 12, "portfolio" => "always",
            "tags" => ['general'], "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects'],
        ],
        "name-loc" => [
            "fields" => ["name" => ['en' => '', 'de' => '']],
            "name" => "Name (localized)", "name_de" => "Name (mehrsprachig)",
            'label' => 'common.name',
            "description" => "A multilingual name using the configured content languages.",
            "description_de" => "Mehrsprachiges Feld für Name in den konfigurierten Inhaltssprachen.",
            "width" => 12, "portfolio" => "always",
            "tags" => ['general'], "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects', 'infrastructures'],
        ],
        "subtitle-loc" => [
            "fields" => ["subtitle" => ['en' => '', 'de' => '']],
            "name" => "Subtitle (localized)", "name_de" => "Untertitel (mehrsprachig)",
            'label' => 'common.subtitle',
            "description" => "A multilingual subtitle using the configured content languages.",
            "description_de" => "Mehrsprachiges Feld für Untertitel in den konfigurierten Inhaltssprachen.",
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects', 'events', 'infrastructures'],
        ],
        "abstract-loc" => [
            "fields" => ["abstract" => ['en' => '', 'de' => '']],
            "name" => "Abstract (localized)", "name_de" => "Zusammenfassung (mehrsprachig)",
            'label' => 'projects.abstract',
            "description" => "A multilingual abstract using the configured content languages.",
            "description_de" => "Mehrsprachiges Feld für Zusammenfassung in den konfigurierten Inhaltssprachen.",
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => "summary",
            "entities" => ['activities', 'projects'],
        ],
        "description" => [
            "fields" => ["description" => ""],
            "name" => "Description", "name_de" => "Beschreibung",
            'label' => 'common.description',
            "description" => "A description for this record.",
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects', 'cooperations'],
        ],
        "description-loc" => [
            "fields" => ["description" => ['en' => '', 'de' => '']],
            "name" => "Description (localized)", "name_de" => "Beschreibung (mehrsprachig)",
            'label' => 'common.description',
            "description" => "A multilingual description using the configured content languages.",
            "description_de" => "Mehrsprachiges Feld für Beschreibung in den konfigurierten Inhaltssprachen.",
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects', 'infrastructures', 'cooperations'],
        ],
        'acronym' => [
            "fields" => ['acronym' => ''],
            "name" => 'Acronym', "name_de" => 'Akronym',
            'label' => 'projects.acronym',
            "description" => 'Project field: Acronym.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects'],
        ],
        'image' => [
            "fields" => ['image' => ''],
            "name" => 'Project image', "name_de" => 'Projekt-Bild',
            'label' => 'projects.project_image',
            "description" => 'Project field: Project image.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'summary',
            "entities" => ['projects'],
        ],
        'submission_date' => [
            "fields" => ['submission_date' => ''],
            "name" => 'Submission date', "name_de" => 'Einreichungsdatum',
            'label' => 'projects.submission_date',
            "description" => 'Project field: Submission date.',
            "width" => 6, "portfolio" => true,
            "tags" => ['date'], "section" => 'dates',
            "entities" => ['projects'],
        ],
        'approval_date' => [
            "fields" => ['approval_date' => ''],
            "name" => 'Approval date', "name_de" => 'Bewilligungsdatum',
            'label' => 'projects.approval_date',
            "description" => 'Project field: Approval date.',
            "width" => 6, "portfolio" => true,
            "tags" => ['date'], "section" => 'dates',
            "entities" => ['projects'],
        ],
        'rejection_date' => [
            "fields" => ['rejection_date' => ''],
            "name" => 'Rejection date', "name_de" => 'Ablehnungsdatum',
            'label' => 'projects.rejection_date',
            "description" => 'Project field: Rejection date.',
            "width" => 6, "portfolio" => true,
            "tags" => ['date'], "section" => 'dates',
            "entities" => ['projects'],
        ],
        "project-date-proposed" => [
            "fields" => ["start_proposed" => [], "end_proposed" => []],
            "name" => "Proposed project dates", "name_de" => "Beantragte Projektlaufzeit",
            'label' => 'projects.proposed_project_dates',
            "description" => "Proposed start and end dates with duration shortcuts.",
            "width" => 12, "portfolio" => true,
            "tags" => ['date'], "section" => "dates",
            "entities" => ['projects'],
        ],
        'funder' => [
            "fields" => ['funder' => ''],
            "name" => 'Funder (Category)', "name_de" => 'Förderer (Kategorie)',
            'label' => 'projects.funder_category',
            "description" => 'Project field: Funder (Category).',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'funding_organization' => [
            "fields" => ['funding_organization' => []],
            "name" => 'Funding organizations', "name_de" => 'Förderorganisationen',
            'label' => 'projects.funding_organization',
            "description" => 'Originally a project field. A list of funding organizations.',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects', 'activities', 'initiatives'],
        ],
        'funding_program' => [
            "fields" => ['funding_program' => ''],
            "name" => 'Funding program (free text)', "name_de" => 'Förderprogramm (Freitext)',
            'label' => 'projects.funding_program_free_text',
            "description" => 'Project field: Funding program (free text).',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects', 'activities'],
        ],
        'funding_program_select' => [
            "fields" => ['funding_program_select' => ''],
            "name" => 'Funding program (selection)', "name_de" => 'Förderprogramm (Auswahl)',
            'label' => 'projects.funding_program_selection',
            "description" => 'Project field: Funding program (selection).',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects', 'activities'],
        ],
        'joint_project' => [
            "fields" => ['joint_project' => false, 'joint_project_identifier' => '', 'joint_project_title' => '', 'joint_project_speaker' => false],
            "name" => 'Joint project', "name_de" => 'Verbundprojekt',
            'label' => 'projects.joint_project',
            "description" => 'Project field: Joint project.',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'funding_number' => [
            "fields" => ['funding_number' => []],
            "name" => 'Funding reference number', "name_de" => 'Förderkennzeichen',
            'label' => 'projects.funding_reference_number',
            "description" => 'Project field: Funding reference number.',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'project_type' => [
            "fields" => ['project_type' => ''],
            "name" => 'Project type', "name_de" => 'Art des Projekts',
            'label' => 'projects.project_type_project_fields',
            "description" => 'Project field: Project type.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects'],
        ],
        'grant_income' => [
            "fields" => ['grant_income' => 0],
            "name" => 'Grant sum (Institute)', "name_de" => 'Fördersumme (Institut)',
            'label' => 'projects.grant_sum_institute',
            "description" => 'Project field: Grant sum (Institute).',
            "width" => 6, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'grant_income_proposed' => [
            "fields" => ['grant_income_proposed' => 0],
            "name" => 'Proposed grant sum (Institute)', "name_de" => 'Beantragte Fördersumme (Institut)',
            'label' => 'projects.proposed_grant_sum_institute',
            "description" => 'Project field: Proposed grant sum (Institute).',
            "width" => 6, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'grant_sum' => [
            "fields" => ['grant_sum' => 0],
            "name" => 'Grant sum (total)', "name_de" => 'Fördersumme (gesamt)',
            'label' => 'projects.grant_sum_total',
            "description" => 'Project field: Grant sum (total).',
            "width" => 6, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'grant_sum_proposed' => [
            "fields" => ['grant_sum_proposed' => 0],
            "name" => 'Proposed grant sum (total)', "name_de" => 'Beantragte Fördersumme (gesamt)',
            'label' => 'projects.proposed_grant_sum_total',
            "description" => 'Project field: Proposed grant sum (total).',
            "width" => 6, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'grant_subproject' => [
            "fields" => ['grant_subproject' => 0],
            "name" => 'Grant sum (Subproject)', "name_de" => 'Fördersumme (Teilprojekt)',
            'label' => 'projects.grant_sum_subproject',
            "description" => 'Project field: Grant sum (Subproject).',
            "width" => 6, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'grant_subproject_proposed' => [
            "fields" => ['grant_subproject_proposed' => 0],
            "name" => 'Proposed grant sum (Subproject)', "name_de" => 'Beantragte Fördersumme (Teilprojekt)',
            'label' => 'projects.proposed_grant_sum_subproject',
            "description" => 'Project field: Proposed grant sum (Subproject).',
            "width" => 6, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'internal_number' => [
            "fields" => ['internal_number' => ''],
            "name" => 'Internal ID', "name_de" => 'Interne ID',
            'label' => 'common.internal_id',
            "description" => 'Project field: Internal ID.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects', 'cooperations'],
        ],
        'coordinator' => [
            "fields" => ['coordinator' => ''],
            "name" => 'Coordinator facility', "name_de" => 'Koordinator-Einrichtung',
            'label' => 'projects.coordinator_facility',
            "description" => 'Project field: Coordinator facility.',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'scholarship' => [
            "fields" => ['funding_organization' => []],
            "name" => 'Funding organizations (Scholarship)', "name_de" => 'Förderorganisationen (Stipendium)',
            'label' => 'projects.funding_organization_scholarship',
            "description" => 'Project field: Funding organization (Scholarship).',
            "width" => 12, "portfolio" => true,
            "tags" => ['funding'], "section" => 'funding',
            "entities" => ['projects'],
        ],
        'research-countries' => [
            "fields" => ['research-countries' => []],
            "name" => 'Research in/about countries', "name_de" => 'Forschung in/über Länder',
            'label' => 'projects.research_in_and_about_countries',
            "description" => 'Project field: Research in/about countries.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects'],
        ],
        'comment' => [
            "fields" => ['comment' => ''],
            "name" => 'Comment', "name_de" => 'Kommentar',
            'label' => 'common.comment',
            "description" => 'Project field: Comment.',
            "width" => 12, "portfolio" => false,
            "tags" => ['general'], "section" => 'summary',
            "entities" => ['projects', 'cooperations'],
        ],
        'nagoya' => [
            "fields" => ['nagoya' => ['enabled' => false, 'countries' => []], 'nagoya_countries' => []],
            "name" => 'Nagoya Protocol Compliance', "name_de" => 'Nagoya Protocol Compliance',
            'label' => 'projects.nagoya_protocol_compliance',
            "description" => 'Project field: Nagoya Protocol Compliance.',
            "width" => 12, "portfolio" => false,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects'],
        ],
        'kdsf-ffk' => [
            "fields" => ['kdsf-ffk' => []],
            "name" => 'Research fields (KDSF)', "name_de" => 'Forschungsfelder (KDSF)',
            'label' => 'projects.research_fields_kdsf',
            "description" => 'Project field: Research fields (KDSF).',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects'],
        ],
        'public' => [
            "fields" => ['public' => false],
            "name" => 'Public presentation consent <i class=\'ph ph-globe portfolio\'></i>', "name_de" => 'Zustimmung zur öffentlichen Präsentation <i class=\'ph ph-globe portfolio\'></i>',
            'label' => 'projects.public_presentation_consent',
            "description" => 'Project field: Public presentation consent <i class=\'ph ph-globe portfolio\'></i>.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'summary',
            "entities" => ['projects'],
        ],
        'purpose' => [
            "fields" => ['purpose' => ''],
            "name" => 'Purpose', "name_de" => 'Zweck',
            'label' => 'projects.purpose',
            "description" => 'Project field: Purpose.',
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects', 'cooperations'],
        ],
        'personnel' => [
            "fields" => ['personnel' => ''],
            "name" => 'Personnel measures planned', "name_de" => 'Geplante Personalmaßnahmen',
            'label' => 'projects.personnel_measures_planned',
            "description" => 'Project field: Personnel measures planned.',
            "width" => 12, "portfolio" => false,
            "tags" => ['general'], "section" => 'summary',
            "entities" => ['projects'],
        ],
        'in-kind' => [
            "fields" => ['in-kind' => ''],
            "name" => 'In-kind personnel', "name_de" => 'Umfang des geplanten eigenen Personaleinsatzes',
            'label' => 'projects.in_kind_personnel',
            "description" => 'Project field: In-kind personnel.',
            "width" => 12, "portfolio" => false,
            "tags" => ['general'], "section" => 'summary',
            "entities" => ['projects'],
        ],
        'ressources' => [
            "fields" => ['ressources' => ['material' => 'no', 'personnel' => 'no', 'room' => 'no', 'other' => 'no']],
            "name" => 'Additional resources', "name_de" => 'Zusätzliche Ressourcen',
            'label' => 'projects.additional_resources',
            "description" => 'Project field: Additional resources.',
            "width" => 12, "portfolio" => false,
            "tags" => ['general'], "section" => 'summary',
            "entities" => ['projects'],
        ],
        'departments' => [
            'fields' => ['units' => []],
            'name' => 'Departments', 'name_de' => 'Abteilungen',
            'label' => 'search.departments',
            'description' => 'Explicit selection of level 1 organisational units.',
            'width' => 12, 'portfolio' => false,
            'tags' => ['organization'],
            'entities' => ['initiatives', 'infrastructures', 'cooperations'],
        ],
        'units' => [
            'fields' => ['units' => []],
            'name' => 'Organisational units', 'name_de' => 'Organisationseinheiten',
            'label' => 'common.organisational_units',
            'description' => 'Explicit selection from the full organisational hierarchy.',
            'width' => 12, 'portfolio' => false,
            'tags' => ['organization'],
            'entities' => ['initiatives', 'infrastructures', 'cooperations'],
        ],
        'topics' => [
            "fields" => ['topics' => []],
            "name" => 'Research topics', "name_de" => 'Forschungsbereiche',
            'label' => 'common.research_topics',
            "description" => 'Project field: Research topics.',
            "width" => 12, "portfolio" => "always",
            "tags" => ['general'], "section" => 'general',
            "entities" => ['projects', 'events', 'infrastructures', 'initiatives', 'cooperations'],
        ],
        "persons-project" => [
            "fields" => ["persons" => []],
            "name" => "Project persons", "name_de" => "Projektpersonen",
            'label' => 'common.persons',
            "description" => "Project persons with roles, membership dates and organizational units.",
            "width" => 12, "portfolio" => "always",
            "tags" => ['people'], "section" => "people",
            "entities" => ['projects', 'proposals'],
        ],
        "institute-role" => [
            "fields" => ["role" => 'associated'],
            "name" => "Institute role", "name_de" => "Rolle des Instituts",
            'label' => 'projects.role_of_the_institute',
            "description" => "The institute's role in a project, using the project-institute-role vocabulary.",
            "width" => 6, "portfolio" => true,
            "tags" => ['general'], "section" => "general",
            "entities" => ['projects', 'proposals'],
        ],
        "project-date" => [
            "fields" => ["start" => [], "end" => []],
            "name" => "Project dates", "name_de" => "Projektlaufzeit",
            'label' => 'projects.project_dates',
            "description" => "Project start and end dates, with duration shortcuts.",
            "width" => 12, "portfolio" => "always",
            "tags" => ['date'], "section" => "dates",
            "entities" => ['projects', 'proposals'],
        ],
        "website" => [
            "fields" => ["website" => 'https://osiris-app.de'],
            "name" => "Website", "name_de" => "Webseite",
            'label' => 'common.website',
            "description" => "A website associated with this record.",
            "width" => 12, "portfolio" => true,
            "tags" => ['general'], "section" => "links",
            "entities" => ['activities', 'initiatives', 'projects', 'proposals', 'cooperations'],
        ],
        "persons" => [
            "fields" => ["persons" => []],
            "name" => "Persons", "name_de" => "Personen",
            'label' => 'common.persons',
            "description" => "Persons associated with this record.",
            "width" => 12, "portfolio" => true,
            "tags" => ['authors', 'people'], "section" => "people",
            "entities" => ['activities', 'initiatives', 'events', 'deadlines', 'cooperations'],
        ],
        "persons-role" => [
            "fields" => ["persons" => []],
            "name" => "Persons with roles", "name_de" => "Personen mit Rollen",
            'label' => 'common.persons',
            "description" => "Persons associated with this record, with configurable roles.",
            "width" => 12, "portfolio" => true,
            "tags" => ['authors', 'people'], "section" => "people",
            "entities" => ['activities', 'initiatives', 'events', 'deadlines', 'cooperations'],
        ],
        "infrastructure-id" => [
            "fields" => ['id' => ''],
            "name" => "Infrastructure ID", "name_de" => "Infrastruktur-ID", 'label' => 'common.id',
            "description" => "Infrastructure ID.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "infrastructure-date" => [
            "fields" => ['start_date' => '', 'end_date' => ''],
            "name" => "Infrastructure dates", "name_de" => "Infrastruktur-Laufzeit", 'label' => 'projects.time_frame',
            "description" => "Infrastructure dates.",
            "width" => 12, "portfolio" => "always", "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "infrastructure-category" => [
            "fields" => ['type' => ''],
            "name" => "Infrastructure category", "name_de" => "Infrastruktur-Kategorie", 'label' => 'common.category',
            "description" => "Infrastructure category.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "infrastructure-type" => [
            "fields" => ['infrastructure_type' => ''],
            "name" => "Infrastructure type", "name_de" => "Infrastruktur-Art", 'label' => 'infrastructures.type_of_infrastructure',
            "description" => "Infrastructure type.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "infrastructure-access" => [
            "fields" => ['access' => ''],
            "name" => "Infrastructure access", "name_de" => "Infrastruktur-Zugang", 'label' => 'common.user_access',
            "description" => "Infrastructure access.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "infrastructure-link" => [
            "fields" => ['link' => ''],
            "name" => "Infrastructure website", "name_de" => "Infrastruktur-Webseite", 'label' => 'infrastructures.website',
            "description" => "Infrastructure website.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "contact-email" => [
            "fields" => ['contact_email' => ''],
            "name" => "Contact email", "name_de" => "Kontakt-E-Mail", 'label' => 'common.contact_email',
            "description" => "Contact email.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures', 'cooperations'],
        ],
        "infrastructure-collaborative" => [
            "fields" => ['collaborative' => false, 'collaborators' => [], 'coordinator' => ''],
            "name" => "Collaborative infrastructure", "name_de" => "Verbundforschungsinfrastruktur", 'label' => 'common.collaborative_research_infrastructure',
            "description" => "Collaborative infrastructure.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "general", "entities" => ['infrastructures'],
        ],
        "deadline-title" => [
            "fields" => ["title" => ''],
            "name" => "Deadline title", "name_de" => "Termin-Titel", 'label' => 'common.title',
            "description" => "The deadline title as a plain text input.",
            "width" => 12, "portfolio" => true, "tags" => ['deadline'], "section" => "general", "entities" => ['deadlines'],
        ],
        "deadline-description" => [
            "fields" => ["description" => ''],
            "name" => "Deadline description", "name_de" => "Deadline-Beschreibung", 'label' => 'common.description',
            "description" => "The deadline description with full text formatting.",
            "width" => 12, "portfolio" => true, "tags" => ['deadline'], "section" => "general", "entities" => ['deadlines'],
        ],
        "deadline-type" => [
            "fields" => ["type" => ''],
            "name" => "Deadline type", "name_de" => "Termintyp", 'label' => 'common.type',
            "description" => "Deadline type from the deadline-type vocabulary.",
            "width" => 12, "portfolio" => true, "tags" => ['deadline'], "section" => "general", "entities" => ['deadlines'],
        ],
        "deadline-date" => [
            "fields" => ["date" => ''],
            "name" => "Deadline date", "name_de" => "Termin", 'label' => 'deadlines.deadline_date',
            "description" => "The deadline as a single calendar date.",
            "width" => 12, "portfolio" => "impossible", "tags" => ['deadline'], "section" => "general", "entities" => ['deadlines'],
        ],
        "event-title" => [
            "fields" => ["title" => ''],
            "name" => "Event short title", "name_de" => "Event-Kurztitel", 'label' => 'common.short_title',
            "description" => "The event short title as a plain text input.",
            "width" => 12, "portfolio" => "always", "tags" => ['event'], "section" => "general", "entities" => ['events'],
        ],
        "event-description" => [
            "fields" => ["description" => ''],
            "name" => "Event description", "name_de" => "Event-Beschreibung", 'label' => 'common.description',
            "description" => "The event description with full text formatting.",
            "width" => 12, "portfolio" => true, "tags" => ['event'], "section" => "general", "entities" => ['events'],
        ],
        "event-public" => [
            "fields" => ["public" => true],
            "name" => "Event portfolio visibility", "name_de" => "Event-Sichtbarkeit im Portfolio", 'label' => 'events.show_this_event_in_the_public_portfolio',
            "description" => "Whether the event appears in the public portfolio. Enabled by default for new events.",
            "width" => 12, "portfolio" => true, "tags" => ['event'], "section" => "general", "entities" => ['events'],
        ],
        "cooperation-type" => [
            "fields" => ["type" => 'cooperation'],
            "name" => "Cooperation type", "name_de" => "Kooperationstyp", 'label' => 'cooperations.type',
            "description" => "Cooperation type from the cooperation-type vocabulary.",
            "description_de" => "Kooperationstyp aus dem Vokabular für Kooperationstypen.",
            "width" => 12, "portfolio" => false, "tags" => ['general'], "section" => "general", "entities" => ['cooperations'],
        ],
        "event-type" => [
            "fields" => ["type" => 'conference'],
            "name" => "Event type", "name_de" => "Veranstaltungstyp", 'label' => 'common.type',
            "description" => "Event type from the event-type vocabulary.",
            "width" => 12, "portfolio" => true, "tags" => ['event'], "section" => "general", "entities" => ['events'],
        ],
        "title_full" => [
            "fields" => ["title_full" => ''],
            "name" => "Full title", "name_de" => "Vollständiger Titel", 'label' => 'common.full_title',
            "description" => "The full title of an event.",
            "width" => 12, "portfolio" => true, "tags" => ['event'], "section" => "general", "entities" => ['events'],
        ],
        "url" => [
            "fields" => ["url" => ''],
            "name" => "URL", "name_de" => "URL", 'label' => 'common.url',
            "description" => "A link to further information.",
            "width" => 12, "portfolio" => true, "tags" => ['general'], "section" => "links", "entities" => ['events', 'deadlines'],
        ],
        "initiatives" => [
            "fields" => ["initiatives" => []],
            "name" => "Initiatives", "name_de" => "Initiativen",
            'label' => 'common.initiatives',
            "description" => "initiatives.association_help",
            "width" => 12, "portfolio" => "impossible",
            "tags" => ['general'], "section" => "",
            "entities" => ['activities', 'projects', 'proposals', 'events', 'deadlines', 'infrastructures'],
        ],
        "objectives" => [
            "fields" => ["objectives" => []],
            "name" => "Objectives", "name_de" => "Objectives",
            'label' => 'initiatives.objectives',
            "description" => "initiatives.association_help",
            "width" => 12, "portfolio" => "impossible",
            "tags" => ['general'], "section" => "",
            "entities" => ['activities', 'projects', 'proposals', 'events', 'deadlines', 'infrastructures'],
        ],
        "initiatives-objectives" => [
            "fields" => ["initiatives" => [], "objectives" => []],
            "name" => "Initiative + Objectives", "name_de" => "Initiative + Objectives",
            'label' => 'initiatives.combined_label',
            "description" => "initiatives.combined_help",
            "width" => 12, "portfolio" => "impossible",
            "tags" => ['general'], "section" => "",
            "entities" => ['activities', 'projects', 'proposals', 'events', 'deadlines', 'infrastructures'],
        ],
        "projects" => [
            "fields" => ["projects" => ['OSIRIS', 'CRIS2023']],
            "name" => "Projects",
            "name_de" => "Projekte",
            'label' => 'common.projects',
            "description" => "A field for a list of projects, that can be selected from a list of existing projects in the database.",
            "description_de" => "Ein Feld für eine Liste von Projekten, die aus einer Liste von bestehenden Projekten in der Datenbank ausgewählt werden können.",
            "width" => 12,
            "portfolio" => "impossible",
            "tags" => ['general', 'important'],
            "section" => "",
            "entities" => ['activities']
        ],
        "pub-language" => [
            "fields" => ["pub_language" => 'de'],
            "name" => "Publication Language",
            "name_de" => "Publikationssprache",
            'label' => 'activities.publication_language',
            "description" => "A field for the language of a publication, values defined by vocabulary. Possible values are: de, en, fr, es, it, other.",
            "description_de" => "Ein Feld für die Sprache einer Publikation, Werte werden über das Vokabular definiert. Mögliche Werte sind: de, en, fr, es, it, other.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "publisher" => [
            "fields" => ["publisher" => 'Oxford'],
            "name" => "Publisher",
            "name_de" => "Verlag",
            'label' => 'journals.publisher',
            "description" => "A field for the publisher of a publication, e.g. for a book.",
            "description_de" => "Ein Feld für den Verlag einer Publikation, z.B. für ein Buch.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "pubmed" => [
            "fields" => ["pubmed" => 1234567],
            "name" => "Pubmed-ID",
            "name_de" => "Pubmed-ID",
            'label' => 'activities.pubmed_id',
            "description" => "A field for the PubMed ID of a publication. This field is used to uniquely identify a publication.",
            "description_de" => "Ein Feld für die PubMed-ID einer Publikation. Dieses Feld wird verwendet, um eine Publikation eindeutig zu identifizieren.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "pubtype" => [
            "fields" => ["pubtype" => "article"],
            "name" => "Publication Type",
            "name_de" => "Publikationstyp",
            'label' => 'activities.publication_type',
            "description" => "A field for the publication type, e.g. for a journal article. Only to be used if the publication type is not defined by the subtype.",
            "description_de" => "Ein Feld für den Publikationstyp, z.B. für einen Zeitschriftenartikel. Nur zu nutzen, wenn der Publikationstyp nicht durch den Subtyp festgelegt wird.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "review-type" => [
            "fields" => ["review-type" => "Begutachtung eines Forschungsantrages"],
            "name" => "Review Type",
            "name_de" => "Review-Art",
            'label' => 'forms.review_type',
            "description" => "A field for the type of review, e.g. for a grant.",
            "description_de" => "Ein Feld für die Art der Begutachtung, z.B. für ein Stipendium.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "role" => [
            "fields" => ["role" => "Organisator:in"],
            "name" => "Role/Function",
            "name_de" => "Rolle/Funktion",
            'label' => 'forms.role_function',
            "description" => "A field for the role or function of a person, e.g. for an event.",
            "description_de" => "Ein Feld für die Rolle oder Funktion einer Person, z.B. für eine Veranstaltung.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['people', 'event'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "scientist" => [
            "fields" => ["authors" =>
            [[
                "last" => "Koblitz",
                "first" => "Dominic",
                "aoi" => true,
                "position" => "last",
                "user" => "dkoblitz",
                "approved" => true,
                "sws" => 0.3

            ]],],
            "name" => "Scientist",
            "name_de" => "Wissenschaftler:in",
            'label' => 'search.scientist',
            "description" => "A selection field for an author from the institute. Limited to the persons in the database and supports only one author.",
            "description_de" => "Ein Auswahlfeld für einen Autor aus dem Institut. Beschränkt auf die Personen in der Datenbank und unterstützt nur einen Autor.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['authors', 'important'],
            "section" => "authors",
            "entities" => ['activities']
        ],
        "semester-select" => [
            "fields" => [],
            "name" => "Semester Selector",
            "name_de" => "Semesterauswahl",
            'label' => 'teaching.select_semester',
            "description" => "A field for preselecting a semester, e.g. the next Summer Semester. If the user clicks on a semester, the date range is automatically adjusted.",
            "description_de" => "Ein Feld zur Vorauswahl eines Semesters, z.B. des nächsten Sommersemesters. Wenn ein:e Benutzer:in auf ein Semester klickt, wird der Zeitraum automatisch angepasst.",
            "width" => 6,
            "portfolio" => "impossible",
            "tags" => ['teaching', 'modificator'],
            "section" => "",
            "entities" => ['activities']
        ],
        "scope" => [
            "fields" => ["scope" => "national"],
            "name" => "Scope",
            "name_de" => "Reichweite",
            'label' => 'projects.scope',
            "description" => "A field for the scope of an event, e.g. for a conference. Possible values are: local, regional, national, international.",
            "description_de" => "Ein Feld für den Geltungsbereich einer Veranstaltung, z.B. für eine Konferenz. Mögliche Werte sind: lokal, regional, national, international.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['event'],
            "section" => "events",
            "entities" => ['activities', 'initiatives', 'cooperations']
        ],
        "software-link" => [
            "fields" => ["link" => "https://osiris-app.de"],
            "name" => "Link (Software)",
            "name_de" => "Link (Software)",
            'label' => 'forms.software_link',
            "description" => "Synonym for a link used for software.",
            "description_de" => "Synonym für einen Link, der für Software verwendet wird.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['software'],
            "section" => "software",
            "entities" => ['activities']
        ],
        "software-type" => [
            "fields" => ["software_type" => "Database"],
            "name" => "Type of Software",
            "name_de" => "Software-Type",
            'label' => 'activities.type_of_software',
            "description" => "A field for the type of software, possible vales are software, database, dataset, webtool, report.",
            "description_de" => "Ein Feld für den Typ der Software, mögliche Werte sind Software, Datenbank, Datensatz, Webtool, Bericht.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['software'],
            "section" => "software",
            "entities" => ['activities']
        ],
        "software-venue" => [
            "fields" => ["software_venue" => "GitHub"],
            "name" => "Venue (Software)",
            "name_de" => "Veröffentlichungsort (Software)",
            'label' => 'activities.publication_venue_software',
            "description" => "A field for the venue of a software, e.g. for a repository.",
            "description_de" => "Ein Feld für den Veröffentlichungsort einer Software, z.B. für ein Repository.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['software'],
            "section" => "software",
            "entities" => ['activities']
        ],
        "status" => [
            "fields" => ["status" => 'completed'],
            "name" => "Status",
            "name_de" => "Status",
            'label' => 'common.status',
            "description" => "A field for the status of an activity, e.g. for a thesis supervision. Possible values are: in progress, completed, aborted.",
            "description_de" => "Ein Feld für den Status einer Aktivität, z.B. für eine Betreuung einer Abschlussarbeit. Mögliche Werte sind: in Bearbeitung, abgeschlossen, abgebrochen.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['general', 'important'],
            "section" => "key",
            "entities" => ['activities']
        ],
        "student-category" => [
            "fields" => ["category" => 'doctoral thesis'],
            "name" => "Student Category",
            "name_de" => "Studierenden-Kategorie",
            'label' => 'forms.student_category',
            "description" => "A field for the category of a student, can be one of the following: bachelor thesis, master thesis, doctoral thesis, internship, other.",
            "description_de" => "Ein Feld für die Kategorie eines Studierenden, kann eine der folgenden sein: Bachelorarbeit, Masterarbeit, Doktorarbeit, Praktikum, Sonstiges.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['people', 'publication'],
            "section" => "people",
            "entities" => ['activities']
        ],
        "tags" => [
            "fields" => ["tags" => ['OSIRIS', 'CRIS2023']],
            "name" => "Tags",
            "name_de" => "Schlagworte",
            'label' => 'common.tags',
            "description" => "A field for a list of tags, that can be selected from a list of existing tags in the database. These can be managed in the admin area.",
            "description_de" => "Ein Feld für eine Liste von Schlagworten, die aus einer Liste von bestehenden Schlagworten in der Datenbank ausgewählt werden können. Diese können im Admin-Bereich verwaltet werden.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['general'],
            "section" => "key",
            "entities" => ['activities', 'projects', 'events', 'cooperations']
        ],
        "thesis" => [
            "fields" => ["category" => 'doctor'],
            "name" => "Thesis Category",
            "name_de" => "Abschlussarbeit-Kategorie",
            'label' => 'activities.thesis_type',
            "description" => "A field for the category of a thesis, values defined by vocabulary. Standard values are: bachelor, master, diploma, doctor, habilitation.",
            "description_de" => "Ein Feld für die Kategorie einer Abschlussarbeit, Werte werden über das Vokabular definiert. Standardwerte sind: Bachelor, Master, Diplom, Doktor, Habilitation.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'people'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "supervisor" => [
            "fields" => ["authors" => [
                [
                    "last" => "Koblitz",
                    "first" => "Julia",
                    "aoi" => true,
                    "position" => "first",
                    "user" => "jkoblitz",
                    "approved" => true,
                    "sws" => 2
                ],
            ]],
            "name" => "Supervisor (with weekly hours)",
            "name_de" => "Betreuer:in (mit SWS)",
            'label' => 'projects.supervisor',
            "description" => "A comprehensive table for supervisors, with individual input fields for supervisors, including first an last name, position, username, an affiliation checkbox and semester week hours (sws). Supports multiple supervisors, drag-and-drop, and auto-suggest on username field. Similar to the 'author-table' module, but with SWS.",
            "description_de" => "Eine umfassende Tabelle für Betreuer:innen, mit individuellen Eingabefeldern für Betreuer:innen, einschließlich Vor- und Nachname, Position, Benutzername, einer Affiliation-Checkbox und Semesterwochenstunden (SWS). Unterstützt mehrere Betreuer:innen, Drag-and-Drop und Auto-Suggest im Benutzernamenfeld. Ähnlich dem Modul 'author-table', aber mit SWS.",
            "width" => 0,
            "portfolio" => "impossible",
            "tags" => ['authors', 'people'],
            "section" => "authors",
            "entities" => ['activities']
        ],
        "supervisor-thesis" => [
            "fields" => ["authors"],
            "name" => "Supervisor (Thesis)",
            "name_de" => "Betreuer:in (Abschlussarbeit)",
            'label' => 'forms.thesis_supervisor',
            "description" => "A comprehensive table for supervisors of a thesis, with individual input fields for supervisors, including first and last name, position, username, an affiliation checkbox and the role. Supports multiple supervisors, drag-and-drop, and auto-suggest on username field. Similar to the 'author-table' module, but for theses.",
            "description_de" => "Eine umfassende Tabelle für Betreuer:innen einer Abschlussarbeit, mit individuellen Eingabefeldern für Betreuer:innen, einschließlich Vor- und Nachname, Position, Benutzername, einer Affiliation-Checkbox und der Rolle. Unterstützt mehrere Betreuer:innen, Drag-and-Drop und Auto-Suggest im Benutzernamenfeld. Ähnlich dem Modul 'author-table', aber für Abschlussarbeiten.",
            "width" => 0,
            "portfolio" => "impossible",
            "tags" => ['authors', 'people', 'publication'],
            "section" => "authors",
            "entities" => ['activities']
        ],
        "supervisor-thesis-details" => [
            "fields" => ["authors"],
            "name" => "Supervisor (Thesis)",
            "name_de" => "Betreuer:in (mit Details)",
            "label" => "Supervisor of the thesis",
            "label_de" => "Betreuende der Abschlussarbeit",
            "description" => "A comprehensive table for supervisors of a thesis, with individual input fields for supervisors, including first and last name, position, username, an affiliation checkbox, the role, affiliation and academic title. Supports multiple supervisors, drag-and-drop, and auto-suggest on username field. Similar to the 'author-table' module, but for theses.",
            "description_de" => "Eine umfassende Tabelle für Betreuer:innen einer Abschlussarbeit, mit individuellen Eingabefeldern für Betreuer:innen, einschließlich Vor- und Nachname, Position, Benutzername, einer Affiliation-Checkbox, der Rolle, Einrichtung und akademischem Titel. Unterstützt mehrere Betreuer:innen, Drag-and-Drop und Auto-Suggest im Benutzernamenfeld. Ähnlich dem Modul 'author-table', aber für Abschlussarbeiten.",
            "width" => 0,
            "portfolio" => "impossible",
            "tags" => ['authors', 'people', 'publication'],
            "section" => "authors",
        ],
        "teaching-category" => [
            "fields" => ["category" => 'practical-lecture'],
            "name" => "Teaching Category",
            "name_de" => "Lehr-Kategorie",
            'label' => 'forms.teaching_category',
            "description" => "A field for the category of a teaching activity, e.g. for a lecture. Possible values are: lecture, practical-lecture, seminar, project, other.",
            "description_de" => "Ein Feld für die Kategorie einer Lehrveranstaltung, z.B. für eine Vorlesung. Mögliche Werte sind: Vorlesung, Praktikum, Seminar, Projekt, Sonstiges.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['teaching'],
            "section" => "others",
            "entities" => ['activities']
        ],
        "teaching-course" => [
            "fields" => ["title" => "Einführung in die Forschungsinformation", "module" => null, "module_id" => null],
            "name" => "Course",
            "name_de" => "Modul",
            'label' => 'forms.teaching_course_module',
            "description" => "A field for selecting a teaching course from the database. If the course does not exist yet, the user will be prompted to add a new one that will be then saved into the database.",
            "description_de" => "Ein Feld zum Auswählen einer Lehrveranstaltung aus der Datenbank. Wenn die Veranstaltung noch nicht existiert, wird der Benutzer aufgefordert, eine neue hinzuzufügen, die dann in die Datenbank gespeichert wird.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['teaching'],
            "section" => "others",
            "entities" => ['activities']
        ],
        "title" => [
            "fields" => ["title" => 'OSIRIS - Open Source Research Information System'],
            "name" => "Title",
            "name_de" => "Titel",
            'label' => 'guests.title_topic_description',
            "description" => "A field for the title of an activity, e.g. for a journal article. Always mandatory.",
            "description_de" => "Ein Feld für den Titel einer Aktivität, z.B. für einen Zeitschriftenartikel. Immer erforderlich.",
            "width" => 0,
            "portfolio" => "always",
            "tags" => ['general', 'important'],
            "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects']
        ],
        "subtitle" => [
            "fields" => ["subtitle" => 'A subtitle for the activity, e.g. for a journal article.'],
            "name" => "Subtitle",
            "name_de" => "Untertitel",
            'label' => 'common.subtitle',
            "description" => "A field for the subtitle of an activity.",
            "description_de" => "Ein Feld für den Untertitel einer Aktivität.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['general'],
            "section" => "summary",
            "entities" => ['activities', 'initiatives', 'projects', 'events']
        ],
        "university" => [
            "fields" => ["university" => null],
            "name" => "University", "name_de" => "Universität",
            'label' => 'organizations.university',
            "description" => "Select the project's university from the organization directory.",
            "width" => 12, "portfolio" => true,
            "tags" => ['organizations'], "section" => "people",
            "entities" => ['projects'],
        ],
        "version" => [
            "fields" => ["version" => OSIRIS_VERSION],
            "name" => "Version",
            "name_de" => "Version",
            'label' => 'common.version',
            "description" => "A field for the version of a software, e.g. for a release.",
            "description_de" => "Ein Feld für die Version einer Software, z.B. für ein Release.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['software'],
            "section" => "software",
            "entities" => ['activities', 'infrastructures']
        ],
        "venue" => [
            "fields" => ["venue"],
            "name" => 'Place of publication',
            "name_de" => 'Veröffentlichungsort',
            'label' => 'forms.publication_place',
            "description" => "A field for the publisher or place of publication, e.g. for a report.",
            "description_de" => "Ein Feld für den Herausgeber oder den Ort der Veröffentlichung, z.B. für einen Bericht.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "volume" => [
            "fields" => ["volume" => 51],
            "name" => "Volume",
            "name_de" => "Volume",
            'label' => 'activities.volume',
            "description" => "A field for the volume of a publication, e.g. for a journal.",
            "description_de" => "Ein Feld für den Band einer Publikation, z.B. für eine Zeitschrift.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['publication', 'journal'],
            "section" => "bibliography",
            "entities" => ['activities']
        ],
        "political_consultation" => [
            "fields" => ["political_consultation" => 'Gutachten'],
            "name" => "Political Consultation",
            "name_de" => "Politik- und Gesellschaftsberatung",
            'label' => 'activities.contribution_to_political_and_social_consulting',
            "description" => "A field for the type of contribution to political and social consulting, e.g. for a report. Possible values are based on the vocabulary.",
            "description_de" => "Ein Feld für die Art des Beitrags zur Politik- und Gesellschaftsberatung, z.B. für einen Bericht. Mögliche Werte basieren auf dem Vokabular.",
            "width" => 6,
            "portfolio" => true,
            "tags" => ['event', 'publication'],
            "section" => "events",
            "entities" => ['activities']
        ],
        "organization" => [
            "fields" => ["organization" => 'Technische Universität Braunschweig'],
            "name" => "Organisation",
            "name_de" => "Organisation",
            'label' => 'common.organization',
            "description" => "A field for an organisation that is connected to an activity, e.g. a university or a company. This field is used to identify the organisation that is responsible for the activity.",
            "description_de" => "Ein Feld für eine Organisation, die mit einer Aktivität verbunden ist, z.B. eine Universität oder ein Unternehmen. Dieses Feld wird verwendet, um die Organisation zu identifizieren, die für die Aktivität verantwortlich ist.",
            "width" => 12,
            "portfolio" => true,
            "tags" => ['organizations', 'people'],
            "section" => "people",
            "entities" => ['activities', 'initiatives', 'cooperations']
        ],
        "organizations" => [
            "fields" => ["organizations" => ['Technische Universität Braunschweig', 'Deutsche Forschungsgemeinschaft']],
            "name" => "Organisations",
            "name_de" => "Organisationen",
            'label' => 'common.organizations',
            "description" => "A field for a list of organisations that are connected to an activity, e.g. a university or a company. This field is used to identify the organisations that are responsible for the activity.",
            "description_de" => "Ein Feld für eine Liste von Organisationen, die mit einer Aktivität verbunden sind, z.B. eine Universität oder ein Unternehmen. Dieses Feld wird verwendet, um die Organisationen zu identifizieren, die für die Aktivität verantwortlich sind.",
            "width" => 0,
            "portfolio" => true,
            "tags" => ['organizations', 'people'],
            "section" => "people",
            "entities" => ['activities', 'initiatives']
        ],
    );

    private $DB;

    function __construct($form = array(), $copy = false, $conference = false, string $entity = 'activities')
    {
        global $USER;
        $this->form = DB::doc2Arr($form);
        $this->entity = $entity;

        $this->DB = new DB;


        $this->user = $_SESSION['username'] ?? '';

        $this->copy = $copy ?? false;
        $this->preset = $form['authors'] ?? array();
        if (empty($form) && (empty($this->preset) || count($this->preset) === 0) && isset($USER['username']))
            $this->preset = array(
                [
                    'last' => $USER['last'],
                    'first' => $USER['first'],
                    'aoi' => true,
                    'user' => $USER['username']
                ]
            );

        if (!empty($form) && !empty($form['authors'])) {

            $form['authors'] = DB::doc2Arr($form['authors']);
            if (is_array($form['authors'])) {
                $pos = array_count_values(array_column($form['authors'], 'position'));
                $this->first = $pos['first'] ?? 1;
                $this->last = $pos['last'] ?? 1;
            }
            $this->authorcount = count($form['authors']);
        }

        if (!empty($form) && !empty($form['type']) && !empty($form['subtype'])) {
            $typeArr = $this->DB->db->adminTypes->findOne(['id' => $form['subtype']]);
            if (!empty($typeArr) && !empty($typeArr['fields'])) {
                $fields = DB::doc2Arr($typeArr['fields']);
                $fields = array_filter($fields, function ($f) {
                    return ($f['type'] ?? 'field') === 'field' || ($f['type'] ?? 'field') === 'custom';
                });
                $this->fields = array_column($fields, 'props', 'id');
            }
        }

        foreach ($this->preset as $a) {
            $this->authors .= $this->authorForm($a, false);
        }

        $preset_editors = $form['editors'] ?? array();
        foreach ($preset_editors as $a) {
            $this->editors .= $this->authorForm($a, true);
        }

        $this->userlist = $this->DB->db->persons->find(['is_functional' => ['$ne' => true]], ['sort' => ['is_active' => -1, 'last' => 1]])->toArray();

        if (!empty($conference)) {
            $conf = $this->DB->db->conferences->findOne(['_id' => DB::to_ObjectID($conference)]);
            if (!empty($conf) && empty($this->form)) {
                $this->form['conference'] = $conf['title'] ?? null;
                // _id as string
                $this->form['conference_id'] = strval($conf['_id']);
                $this->form['location'] = $conf['location'] ?? null;
                $this->form['link'] = $conf['url'] ?? null;
                $this->form['start'] = $conf['start'] ?? null;
                $this->form['end'] = $conf['end'] ?? null;
            }
        }
    }

    public function set($vals)
    {
        $this->form = $vals;
        if (isset($vals['authors'])) {
            $this->authors = '';
            foreach ($vals['authors'] as $a) {
                $this->authors .= $this->authorForm($a, false);
            }
            $this->authorcount = count($vals['authors']);
            $this->preset = $vals['authors'];
        }

        if (isset($vals['editors'])) {
            $this->editors = '';
            foreach ($vals['editors'] as $a) {
                $this->editors .= $this->authorForm($a, true);
            }
        }
    }

    private function val($index, $default = '')
    {
        $val = $this->form[$index] ?? $default;
        if (in_array($index, ['title', 'name', 'subtitle', 'abstract', 'description'], true) && (is_array($val) || $val instanceof Traversable)) {
            $val = localized($val);
        }
        if (is_string($val)) {
            return e($val);
        }
        return $val;
    }

    public function getPortfolioFields()
    {
        $fields = [];
        if (empty($this->fields)) {
            return $fields;
        }
        foreach ($this->fields as $module => $props) {
            $default = self::isModuleAllowed($module, $this->entity) ? ($this->all_modules[$module]['portfolio'] ?? false) : false;
            if ($default === 'always') {
                $fields[] = $module;
                continue;
            }
            if ($default === 'impossible') continue;
            if (isset($props['portfolio']) && is_bool($props['portfolio'])) {
                if ($props['portfolio'] === true) {
                    $fields[] = $module;
                }
            } elseif ($default === true) {
                $fields[] = $module;
            }
        }

        return $fields;
    }

    function authorForm($a, $is_editor = false)
    {
        $name = $is_editor ? 'editors' : 'authors';
        $aoi = $a['aoi'] ?? false;
        return "<div class='author " . ($aoi ? 'author-aoi' : '') . "' ondblclick='toggleAffiliation(this);'>
            $a[last], $a[first]<input type='hidden' name='values[$name][]' value='$a[last];$a[first];$aoi'>
            <a onclick='removeAuthor(event, this);'>&times;</a>
            </div>";
    }

    public function setFields(array $fields): void
    {
        $this->fields = [];
        foreach ($fields as $field) {
            if (in_array($field['type'] ?? 'field', ['field', 'custom'], true)) {
                $this->fields[$field['id']] = $field['props'] ?? [];
            }
        }
    }

    function getFields()
    {
        if (!empty($this->fields)) {
            return $this->fields;
        } else {
            return array();
        }
    }

    function get_name($module)
    {
        if (self::isModuleAllowed($module, $this->entity) && isset($this->all_modules[$module]['label'])) {
            $label = t($this->all_modules[$module]['label']);
        } else {
            $field = $this->DB->db->adminFields->findOne(['id' => $module]);
            $label = !empty($field) ? lang($field['name'], $field['name_de'] ?? null) : ucfirst($module);
        }
        $props = $this->fields[$module] ?? [];
        return !empty($props['label']) || !empty($props['label_de'])
            ? lang(($props['label'] ?? '') ?: $label, $props['label_de'] ?? null)
            : $label;
    }

    function get_fields($modules)
    {
        $return = array();
        foreach ($modules as $module) {
            $fields = $this->all_modules[$module]['fields'] ?? array();
            foreach ($fields as $field => $default) {
                $val = $this->form[$field] ?? '';
                if (!is_array($val))
                    $return[ucfirst($field)] = $val;
            }
        }
        return $return;
    }

    function print_all_modules()
    {
        foreach ($this->all_modules as $module => $def) {
            $this->print_module($module, false);
        }
    }

    /** Consecutive visible language fields share a switcher, without changing the saved schema. */
    private function groupLocalizedFields(array $fields): array
    {
        require_once __DIR__ . '/LocalizedFields.php';
        require_once __DIR__ . '/CustomFields.php';
        static $render = 0;
        $prefix = 'form-builder-' . ++$render . '-';
        $custom = array_column($this->DB->db->adminFields->find()->toArray(), null, 'id');
        $groups = [];
        $group = 0;
        foreach ($fields as $index => $field) {
            $id = $field['id'] ?? '';
            $type = $field['type'] ?? 'field';
            if ($type === 'field' && isset($this->all_modules[$id]) && str_ends_with($id, '-loc')) {
                $groups[$group][$index] = substr($id, 0, -4);
            } elseif ($type === 'custom' && CustomFields::isLocalized($custom[$id] ?? [])) {
                $groups[$group][$index] = $id;
            } else {
                $group++;
            }
        }
        foreach ($groups as $number => $members) {
            if (count($members) < 2) continue;
            $languages = [];
            foreach ($members as $key) {
                $form = $this->form;
                if (!array_key_exists($key, $form)) $form[$key] = $custom[$key]['default'] ?? '';
                $languages = array_merge($languages, array_keys(localizedFieldValues($form, $key, OSIRIS_BASE_LANGUAGE)));
            }
            foreach ($members as $index => $key) {
                $fields[$index]['props'] = DB::doc2Arr($fields[$index]['props'] ?? []);
                $fields[$index]['props']['localized_group'] = $prefix . $number;
                $fields[$index]['props']['localized_languages'] = array_values(array_unique($languages));
            }
        }
        return $fields;
    }

    function render_form($fields)
    {
        $user = $this->DB->db->persons->findOne(['username' => $this->user]);
        $user_roles = DB::doc2Arr($user['roles'] ?? []);
        $fields = array_values(array_filter(DB::doc2Arr($fields), fn($field) =>
            empty($field['props']['roles']) || in_array($field['props']['roles'], $user_roles)
        ));
        foreach ($this->groupLocalizedFields($fields) as $f) {
            $props = $f['props'] ?? [];
            switch ($f['type'] ?? 'field') {
                case 'field':
                    $this->print_module($f['id'], $props['required'] ?? false, $props);
                    break;
                case 'custom':
                    $this->custom_field($f['id'], $props['required'] ?? false, $props);
                    break;
                case 'heading':
                    echo '<div class="data-module col-sm-12 pb-0" data-module="heading">';
                    echo '<h5 class="m-0">' . lang($props['text'] ?? null, $props['text_de'] ?? null) . '</h5>';
                    echo '</div>';
                    break;
                case 'paragraph':
                    echo '<div class="data-module col-sm-12 py-0" data-module="paragraph">';
                    echo '<p class="m-0">' . lang($props['text'] ?? null, $props['text_de'] ?? null) . '</p>';
                    echo '</div>';
                    break;
                case 'hr':
                    echo '<div class="data-module col-sm-12 py-0" data-module="hr">';
                    echo '<hr class="my-5" />';
                    echo '</div>';
                    break;
                default:
                    # code...
                    break;
            }
        }
    }

    function print_form($type)
    {
        $this->type = $type;
        $typeArr = $this->DB->db->adminTypes->findOne(['id' => $type]);
        if (!isset($typeArr)) {
            echo '<b data-form-unavailable>Type <code>' . $type . '</code> is not defined. </b>';
            return;
        }

        $fields = $typeArr['fields'] ?? [];
        if (!is_iterable($fields) || empty($fields)) {
            echo '<div class="alert signal" data-form-unavailable>' . e('This activity form is unavailable. Please contact your OSIRIS administrator to run the activity form migration.') . '</div>';
            return;
        }
        $this->render_form($fields);
    }


    function custom_field($module, $req = false, $props = [])
    {
        $field = $this->DB->db->adminFields->findOne(['id' => $module]);
        if (!isset($field)) {
            echo '<b>Module <code>' . $module . '</code> is not defined. </b>';
            return;
        }
        if (!empty($field['conditional']) && empty($props['_conditional_input'])) {
            ConditionalFields::render($field, $this->form, $req, $props, function () use ($module, $req, $props) {
                $props['_conditional_input'] = true;
                $props['width'] = 12;
                $this->custom_field($module, $req, $props);
            });
            return;
        }
        $width = $field['width'] ?? 12;
        // $width = 12 / $width;
        $labelClass = ($req ? "required" : "");
        $label = lang($field['name'] ?? $field['id'], $field['name_de'] ?? null);
        $help = '';

        if (!empty($props['label']) || !empty($props['label_de'])) {
            $label = lang(($props['label'] ?? '') ?: $label, $props['label_de'] ?? null);
        }
        if (isset($props['width']) && $props['width'] > 0 && $props['width'] <= 12) {
            $width = $props['width'];
        }
        if (isset($props['required']) && $props['required'] == true) {
            $labelClass = "required";
        }
        if (isset($props['help'])) {
            $help = lang($props['help'], $props['help_de'] ?? null);
            $labelClass .= " has-help";
        }

        require_once __DIR__ . '/CustomFields.php';
        if (CustomFields::isLocalized($field)) {
            $form = $this->form;
            if (!array_key_exists($module, $form)) $form[$module] = $field['default'] ?? '';
            echo '<div class="data-module col-sm-' . $width . '" data-module="' . e($module) . '">';
            localizedField($form, $module, e($label), [
                'type' => ['string' => 'text', 'text' => 'textarea', 'text-format' => 'richtext'][$field['format']],
                'required' => $req || !empty($props['required']),
                'group' => $props['localized_group'] ?? null,
                'languages' => $props['localized_languages'] ?? [],
            ]);
            echo $this->render_help($help);
            echo '</div>';
            return;
        }

        if ($field['format'] == 'bool') {
            echo '<div class="data-module col-sm-' . $width . '" data-module="' . $module . '">';
            echo '<label for="' . $module . '" class="' . $labelClass . ' floating-title">' . $label . '</label>';

            $val = boolval($this->val($module, $field['default'] ?? ''));
            echo '<br>
                <div class="custom-radio d-inline-block">
                    <input type="radio" id="' . $module . '-true" value="true" name="values[' . $module . ']" ' . ($val == true ? 'checked' : '') . '>
                    <label for="' . $module . '-true">' . t('common.yes') . '</label>
                </div>
                <div class="custom-radio d-inline-block ml-20">
                    <input type="radio" id="' . $module . '-false" value="false" name="values[' . $module . ']" ' . ($val == false ? 'checked' : '') . '>
                    <label for="' . $module . '-false">' . t('common.no') . '</label>
                </div>';
            echo $this->render_help($help);
            echo '</div>';
            return;
        } elseif ($field['format'] == 'bool-check') {
            echo '<div class="data-module col-sm-' . $width . '" data-module="' . $module . '">';
            echo '<input type="hidden" name="values[' . $module . ']" value="false">';
            echo '<div class="custom-checkbox">';
            echo '<input type="checkbox" id="' . $module . '" name="values[' . $module . ']" value="true" ' . ($this->val($module, $field['default'] ?? '') == 'true' ? 'checked' : '') . '>';
            echo '<label for="' . $module . '">' . $label . '</label>';
            echo '</div>';
            echo $this->render_help($help);
            echo '</div>';
            return;
        }
        $value = ($this->val($module, ''));
        if (!array_key_exists($module, $this->form) && isset($field['default']) && !empty($field['default'])) {
            $value = $field['default'];
        }

        if ($field['format'] == 'wikidata') {
?>
            <style>
                .wikidata-results {
                    margin-top: .5rem;
                    border: 1px solid var(--border-color, #ddd);
                    border-radius: .5rem;
                    overflow: hidden;
                }

                .wikidata-result {
                    display: block;
                    width: 100%;
                    padding: .75rem;
                    text-align: left;
                    background: white;
                    border: 0;
                    border-bottom: 1px solid #eee;
                    cursor: pointer;
                }

                .wikidata-result:hover {
                    background: #f6f8f8;
                }

                .wikidata-result span,
                .wikidata-selection span {
                    display: block;
                    color: #666;
                }

                .wikidata-result small,
                .wikidata-selection small {
                    color: #888;
                }

                .wikidata-selection {
                    margin-top: .75rem;
                    padding: .75rem;
                    border-radius: .5rem;
                    background: #f3fafa;
                    display: flex;
                    gap: 1rem;
                    align-items: center;
                    justify-content: space-between;
                }
            </style>
            <div class="data-module col-sm-<?= $width ?> wikidata-widget" id="wikidata-widget-<?= $module ?>" data-lang="<?= t('common.this_language') ?>" data-module="<?= $module ?>">
                <label for="wikidata-search-<?= $module ?>" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                <input type="text" class="wikidata-search form-control"
                    placeholder="<?= t('common.search_wikidata') ?>">

                <input type="hidden" name="values[<?= $module ?>][id]" class="wikidata-id" value="<?= $value['id'] ?? '' ?>">
                <input type="hidden" name="values[<?= $module ?>][label]" class="wikidata-label" value="<?= $value['label'] ?? '' ?>">
                <input type="hidden" name="values[<?= $module ?>][description]" class="wikidata-description" value="<?= $value['description'] ?? '' ?>">

                <div class="wikidata-results"></div>
                <div class="wikidata-selected">
                    <?php if (!empty($value) && isset($value['id'])): ?>
                        <div class="wikidata-selection" data-id="<?= $value['id'] ?>">
                            <div>
                                <strong><?= $value['label'] ?? $value['id'] ?></strong>
                                <span><?= $value['description'] ?? '' ?></span>
                            </div>
                            <button type="button" class="btn btn-sm btn-light" onclick="removeWikidataSelection(this);">&times;</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <script>
                initWikidataWidget($("#wikidata-widget-<?= $module ?>"));
            </script>
        <?php
            return;
        }

        if ($field['format'] == 'text-format') {
            $value = $this->form[$module] ?? '';
            if (empty($value)) $value = $field['default'] ?? '';
            $value = RichText::sanitize((string) $value);
            $id = rand(1000, 9999);
        ?>
            <div class="data-module col-sm-<?= $width ?> lang-<?= t('common.this_language') ?>" data-module="<?= $module ?>">
                <label for="description" class="floating-title <?= $labelClass ?>"><?= $label ?></label>
                <div class="form-group title-editor" id="<?= $module ?>-quill"><?= $value ?></div>
                <textarea name="values[<?= $module ?>]" id="<?= $module ?>" class="d-none" readonly><?= e($value) ?></textarea>

                <script>
                    quillEditor('<?= $module ?>');
                </script>
                <?= $this->render_help($help) ?>
            </div>
        <?php
            return;
        }
        if ($field['format'] == 'str-list') {
            $rand_id = bin2hex(random_bytes(4));
        ?>

            <div class="data-module col-sm-<?= $width ?>" data-module="<?= $module ?>">
                <label for="list-input-<?= $rand_id ?>" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                <div id="list-widget-<?= $rand_id ?>" class="list-widget" data-name="values[<?= $module ?>][]">
                    <input
                        id="list-input-<?= $rand_id ?>"
                        class="list-widget-input"
                        type="text"
                        autocomplete="off"
                        placeholder="<?= t('common.enter_value_and_press_enter') ?>" />
                </div>
                <?= $this->render_help($help) ?>
            </div>
            <script>
                initListWidget($("#list-widget-<?= $rand_id ?>"), <?= je($this->val($module, [])) ?>);
            </script>
        <?php
            return;
        }

        if ($field['format'] == 'list' && ($field['multiple'] ?? false)) {
        ?>
            <div class="data-module col-sm-<?= $width ?>" data-module="<?= $module ?>">
                <label for="<?= $module ?>" class="<?= $labelClass ?> floating-title"><?= $label ?>

                    <?= $this->render_help($help) ?>
                </label>
                <select class="form-control" name="values[<?= $module ?>][]" id="<?= $module ?>" <?= $labelClass ?> multiple <?= $labelClass ?>>
                    <?php
                    if ($value instanceof MongoDB\Model\BSONArray) {
                        $value = DB::doc2Arr($value);
                    }
                    foreach ($field['values'] as $opt) {
                        // if is type MongoDB\Model\BSONArray, convert to array
                        if ($opt instanceof MongoDB\Model\BSONArray) $opt = DB::doc2Arr($opt);
                        $val = $opt;
                        if (is_array($opt)) {
                            $val = $opt[0];
                            $opt = lang(...$opt);
                        }
                        $selected = false;
                        if (is_array($value)) {
                            $selected = in_array($val, $value);
                        } else {
                            $selected = ($value == $val);
                        }
                    ?>
                        <option <?= ($selected ? 'selected' : '') ?> value="<?= $val ?>"><?= $opt ?></option>
                    <?php
                    }
                    ?>
                </select>
            </div>
            <script>
                $('#<?= $module ?>').multiSelect({});
            </script>
            <?php
            return;
        }

        echo '<div class="data-module floating-form col-sm-' . $width . '" data-module="' . $module . '">';

        switch ($field['format']) {
            case 'string':
                // make sure that value is string
                if (!is_string($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    $value = e($value);
                }
                echo '<input type="text" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            case 'text':
                echo '<textarea name="values[' . $module . ']" id="' . $module . '" cols="30" rows="5" class="form-control" placeholder="custom-field" ' . $labelClass . '>' . $value . '</textarea>';
                break;
            case 'int':
                echo '<input type="number" step="1" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            case 'float':
                echo '<input type="number" step="any" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            case 'list':
                $multiple = $field['multiple'] ?? false;
                $name = 'values[' . $module . ']' . ($multiple ? '[]' : '');
                echo '<select class="form-control" name="' . $name . '" id="' . $module . '" ' . $labelClass . ' ' . ($multiple ? 'multiple' : '') . '>';
                if (!$req) {
                    echo '<option value="" ' . (empty($value) ? 'selected' : '') . '>-</option>';
                } elseif (!$multiple && empty($value)) {
                    // required single select without value: force an explicit choice instead of silently preselecting the first option
                    echo '<option value="" disabled selected hidden>' . t('forms.please_select') . '</option>';
                }
                if ($value instanceof MongoDB\Model\BSONArray) {
                    $value = DB::doc2Arr($value);
                }
                // keep track if any field was selected
                $any = empty($value) || $value == ($field['default'] ?? ''); // empty value is also a selection

                foreach ($field['values'] as $opt) {
                    // if is type MongoDB\Model\BSONArray, convert to array
                    if ($opt instanceof MongoDB\Model\BSONArray) $opt = DB::doc2Arr($opt);
                    $val = $opt;
                    if (is_array($opt)) {
                        $val = $opt[0];
                        $opt = lang(...$opt);
                    }
                    $selected = false;
                    if (is_array($value)) {
                        $selected = in_array($val, $value);
                    } else {
                        $selected = ($value == $val);
                    }
                    if ($selected) $any = true;
                    echo '<option ' . ($selected ? 'selected' : '') . ' value="' . $val . '">' . $opt . '</option>';
                }
                if ($field['others'] ?? false) {
                    // if nothing was selected but value is not empty, select others
                    echo '<option ' . (!$any ? 'selected' : '') . ' value="others">' . t('common.others_please_specify') . ':</option>';
                    // echo '</select>';
            ?>
            <?php
                }
                echo '</select>';
                break;
            case 'date':
                echo '<input type="date" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . valueFromDateArray($value) . '" placeholder="custom-field">';
                break;
            case 'url':
                echo '<input type="url" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '" placeholder="custom-field">';
                break;
            default:
                echo '<input type="text" class="form-control" name="values[' . $module . ']" id="' . $module . '" ' . $labelClass . ' value="' . $value . '">';
                break;
        }

        echo '<label for="' . $module . '" class="' . $labelClass . '">' . $label . '</label>';
        echo $this->render_help($help);

        if ($field['format'] == 'list' && ($field['others'] ?? false)) {
            $any = $any ?? true;
            echo '<input type="text" class="other-input ' . ($any ? 'hidden" disabled' : '"') . ' name="values[' . $module . ']" id="' . $module . '-others" ' . $labelClass . ' value="' . $value . '">';
            ?>
            <script>
                $('#<?= $module ?>').on('change', function() {
                    if ($(this).val() == 'others') {
                        $('#<?= $module ?>-others').removeClass('hidden').attr('disabled', false);
                    } else {
                        $('#<?= $module ?>-others').addClass('hidden').attr('disabled', true);
                    }
                });
            </script>
            <style>
                .other-input {
                    color: var(--text-color);
                    background-color: white;
                    border: var(--border-width) solid var(--border-color);
                    border-radius: var(--border-radius);
                }

                .other-input::before {
                    content: '<?= t('common.other_CustomFields') ?>';
                    display: inline-block;
                }
            </style>
            <?php
        }
        echo '</div>';
    }

    function render_help(?string $text): string
    {
        if (!$text) return '';
        // $hid = 'help-'.preg_replace('/[^a-z0-9_-]+/i','-',$inputId);
        return '<div class="form-help" role="note">' . $text . '</div>';
    }

    function getSuggestedOrgs(string $field = 'organization')
    {
        $match = [$field => ['$exists' => true, '$ne' => null]];
        if ($this->entity === 'activities' && !empty($this->type)) {
            $match['subtype'] = $this->type;
        }
        return $this->DB->db->{$this->entity}->aggregate([
            ['$match' => $match],
            // Single and multiple fields use the same counting and lookup.
            ['$project' => ['organizations' => ['$setUnion' => [
                ['$cond' => [['$isArray' => '$' . $field], '$' . $field, ['$' . $field]]], []
            ]]]],
            ['$unwind' => '$organizations'],
            ['$addFields' => ['organizationId' => ['$convert' => [
                'input' => '$organizations', 'to' => 'objectId', 'onError' => null, 'onNull' => null
            ]]]],
            ['$match' => ['organizationId' => ['$ne' => null]]],
            ['$group' => ['_id' => '$organizationId', 'count' => ['$sum' => 1]]],
            ['$lookup' => [
                'from' => 'organizations', 'localField' => '_id', 'foreignField' => '_id', 'as' => 'org'
            ]],
            ['$unwind' => '$org'],
            // Only existing organizations count towards the five suggestions.
            ['$sort' => ['count' => -1, 'org.name' => 1, '_id' => 1]],
            ['$limit' => 5],
            ['$project' => [
                'id' => ['$toString' => '$_id'], 'name' => '$org.name',
                'location' => '$org.location', 'count' => 1
            ]]
        ])->toArray();
    }

    function dateVal(string $type)
    {
        if ($type == 'start') {
            $date = $this->val('start_date', '');
        } elseif ($type == 'end') {
            // check if end is null first
            if ($this->val('end', null) === null) {
                return '';
            }
            $date = $this->val('end_date', '');
        } else {
            return '';
        }
        if (!empty($date)) {
            return $date;
        }
        return valueFromDateArray($this->val($type, ''));
    }

    /** Match the module catalogue, while proposals share project form modules. */
    public static function isModuleAllowed(string $module, string $entity): bool
    {
        if ($entity === 'proposals') $entity = 'projects';
        return in_array($entity, get_class_vars(self::class)['all_modules'][$module]['entities'] ?? [], true);
    }

    function print_module($module, $req = false, $props = [])
    {
        if (!self::isModuleAllowed($module, $this->entity)) {
            return $this->custom_field($module, $req, $props);
        }
        global $Settings;
        $Vocabulary = new Vocabulary();

        $labelClass = ($req ? "required" : "");

        $m = $this->all_modules[$module] ?? [];
        $label = t($m['label']);

        $width = 12;
        if ($m['width'] ?? 6 > 0) {
            $width = $m['width'] ?? 2;
        }

        $help = '';

        if (isset($props['width']) && $props['width'] > 0 && $props['width'] <= 12) {
            $width = $props['width'];
        }
        if (isset($props['required']) && $props['required'] == true) {
            $labelClass = "required";
        }
        if (!empty($props['label']) || !empty($props['label_de'])) {
            $label = lang(($props['label'] ?? '') ?: $label, $props['label_de'] ?? null);
        }
        if (isset($props['help'])) {
            $help = lang($props['help'], $props['help_de'] ?? null);
            $labelClass .= ' has-help';
        }

        switch ($module) {
            case 'infrastructure-id':
            case 'infrastructure-date':
            case 'infrastructure-category':
            case 'infrastructure-type':
            case 'infrastructure-access':
            case 'infrastructure-link':
            case 'contact-email':
            case 'infrastructure-collaborative':
                include BASEPATH . '/components/modules/infrastructure-fields.php';
                break;

            case 'cooperation-type':
                include BASEPATH . '/components/modules/cooperation-type.php';
                break;

            case 'deadline-title':
            case 'deadline-description':
            case 'deadline-type':
            case 'deadline-date':
            case 'event-title':
            case 'event-description':
            case 'event-public':
            case 'event-type':
            case 'title_full':
            case 'url':
                include BASEPATH . '/components/modules/event-fields.php';
                break;

            case 'title-loc':
            case 'name-loc':
            case 'subtitle-loc':
            case 'abstract-loc':
            case 'description-loc':
                require_once __DIR__ . '/LocalizedFields.php';
                $field = substr($module, 0, -4);
                $type = in_array($field, ['name', 'subtitle'], true) ? 'text' : 'richtext';
                echo '<div class="data-module col-sm-' . $width . '" data-module="' . e($module) . '">';
                localizedField($this->form, $field, e($label), [
                    'type' => $type, 'required' => $req || !empty($props['required']),
                    'group' => $props['localized_group'] ?? null,
                    'languages' => $props['localized_languages'] ?? [],
                ]);
                echo $this->render_help($help);
                echo '</div>';
                // Also initialize editors when this module is loaded via AJAX or in a preview.
                ?>
                <script>
                    document.querySelectorAll('[data-module="<?= $module ?>"] .localized-quill').forEach(editor => {
                        if (!editor.closest('[hidden]')) initLocalizedQuill(editor);
                    });
                </script>
                <?php
                break;

            case 'departments':
            case 'units':
                include BASEPATH . '/components/modules/units.php';
                break;

            case 'initiatives':
                include BASEPATH . '/components/modules/initiatives.php';
                break;

            case 'objectives':
                include BASEPATH . '/components/modules/objectives.php';
                break;

            case 'initiatives-objectives':
                include BASEPATH . '/components/modules/initiatives-objectives.php';
                break;

            case 'acronym':
            case 'image':
            case 'submission_date':
            case 'approval_date':
            case 'rejection_date':
            case 'funder':
            case 'funding_organization':
            case 'funding_program':
            case 'funding_program_select':
            case 'joint_project':
            case 'funding_number':
            case 'project_type':
            case 'grant_income':
            case 'grant_income_proposed':
            case 'grant_sum':
            case 'grant_sum_proposed':
            case 'grant_subproject':
            case 'grant_subproject_proposed':
            case 'internal_number':
            case 'coordinator':
            case 'scholarship':
            case 'research-countries':
            case 'comment':
            case 'nagoya':
            case 'kdsf-ffk':
            case 'public':
            case 'purpose':
            case 'personnel':
            case 'in-kind':
            case 'ressources':
            case 'topics':
            case 'institute-role':
            case 'university':
                include BASEPATH . '/components/modules/project-fields.php';
                break;

            case 'persons-project':
                include BASEPATH . '/components/modules/persons-project.php';
                break;

            case 'project-date':
            case 'project-date-proposed':
                include BASEPATH . '/components/modules/project-date.php';
                break;

            case 'website':
                ?>
                <div class="data-module form-group floating-form col-sm-<?= $width ?>" data-module="website">
                    <input type="url" class="form-control" id="website" name="values[website]" value="<?= $this->val('website') ?>" <?= $labelClass ?> placeholder="https://">
                    <label for="website" class="<?= $labelClass ?>"><?= e($label) ?></label>
                    <?= $this->render_help($help) ?>
                </div>
                <?php
                break;

            case 'persons':
            case 'persons-role':
                include BASEPATH . '/components/modules/persons.php';
                break;


            case 'name':
                $val = $this->val('name');
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="name">
                    <input type="text" name="values[name]" id="name" class="form-control" value="<?= $val ?>" <?= $labelClass ?> placeholder="Name">
                    <label for="name" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case 'gender':
                $val = $this->val('gender');
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="teaching-gender">
                    <select name="values[gender]" id="gender" class="form-control" <?= $labelClass ?>>
                        <option value="" <?= empty($val) ? 'selected' : '' ?>><?= t('common.unknown') ?></option>
                        <option value="f" <?= $val == 'f' ? 'selected' : '' ?>><?= t('common.gender_female') ?></option>
                        <option value="m" <?= $val == 'm' ? 'selected' : '' ?>><?= t('common.gender_male') ?></option>
                        <option value="d" <?= $val == 'd' ? 'selected' : '' ?>><?= t('common.gender_non_binary') ?></option>
                        <option value="-" <?= $val == '-' ? 'selected' : '' ?>><?= t('common.gender_not_specified') ?></option>
                    </select>
                    <label for="gender" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case 'nationality':
            case 'country':
                $val = $this->val('country');
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="country">
                    <select name="values[country]" id="country" class="form-control" <?= $labelClass ?>>
                        <option value="" <?= empty($val) ? 'selected' : '' ?>><?= t('common.unknown') ?></option>
                        <?php foreach ($this->DB->getCountries(t('common.field_name_language')) as $code => $country) { ?>
                            <option value="<?= $code ?>" <?= $val == $code ? 'selected' : '' ?>><?= $country ?></option>
                        <?php } ?>
                    </select>
                    <label for="country" class="<?= $labelClass ?> ">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case 'countries':
                $countries = DB::doc2Arr($this->form['countries'] ?? []);
            ?>
                <div class="data-module col-sm-<?= $width ?> <?= $req ? 'required' : '' ?>" data-module="countries">
                    <input type="hidden" name="values[countries]" value="">
                    <label for="country-select" class="<?= $labelClass ?> floating-title">
                        <?= $label ?>
                    </label>
                    <div class="author-widget">
                        <div class="author-list p-10" id="country-list">
                            <?php
                            foreach ($countries as $k) { ?>
                                <div class='author'>
                                    <?= $this->DB->getCountry($k, t('common.field_name_language')) ?>
                                    <input type='hidden' name='values[countries][]' value='<?= $k ?>'>
                                    <a onclick='$(this).parent().remove()'>&times;</a>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="footer">
                            <div class="input-group small d-inline-flex w-auto">
                                <select class="form-control" id="country-select">
                                    <option value="" disabled selected><?= t('activities.add_country') ?></option>
                                    <?php foreach ($this->DB->getCountries(t('common.field_name_language')) as $iso => $name) { ?>
                                        <option value="<?= $iso ?>"><?= $name ?></option>
                                    <?php } ?>
                                </select>
                                <div class="input-group-append">
                                    <button class="btn secondary h-full" type="button" onclick="addCountry(event);">
                                        <i class="ph ph-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                        function addCountry(event) {
                            var el = $('#country-select')
                            var iso = el.val()
                            var name = el.find('option:selected').text()
                            if ((event.type == 'keypress' && event.keyCode == '13') || event.type == 'click') {
                                event.preventDefault();
                                if (iso) {
                                    var html = `<div class='author'>${name} <input type='hidden' name='values[countries][]' value='${iso}'> <a onclick='$(this).parent().remove()'>&times;</a></div>`;
                                    $('#country-list').append(html)
                                }
                                $(el).val('')
                                return false;
                            }
                        }
                    </script>

                </div>

            <?php
                break;
            case 'abstract':
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="abstract">
                    <textarea name="values[abstract]" id="abstract" cols="30" rows="5" class="form-control" placeholder="abstract"><?= $this->val('abstract') ?></textarea>
                    <label for="abstract" class="<?= $labelClass ?> "><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case "description":
                $id = rand(1000, 9999);
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="description">
                    <div class="lang-<?= t('common.this_language') ?>">
                        <label for="description" class="<?= $labelClass ?> floating-description">
                            <?= $label ?>
                        </label>
                        <div class="form-group description-editor" id="description-editor-<?= $id ?>"><?= RichText::sanitize(localized($this->form['description'] ?? '')) ?></div>
                        <input type="text" class="form-control hidden" name="values[description]" id="description" <?= $labelClass ?> value="<?= $this->val('description') ?>">
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
                <script>
                    initQuill(document.getElementById('description-editor-<?= $id ?>'), 'full');
                </script>
            <?php
                break;

            case "title":
                $id = rand(1000, 9999);
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="title">
                    <div class="lang-<?= t('common.this_language') ?>">
                        <label for="title" class="<?= $labelClass ?> floating-title">
                            <?= $label ?>
                        </label>

                        <div class="form-group title-editor" id="title-editor-<?= $id ?>"><?= RichText::sanitize(localized($this->form['title'] ?? '')) ?></div>
                        <input type="text" class="form-control hidden" name="values[title]" id="title" <?= $labelClass ?> value="<?= $this->val('title') ?>">
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
                <script>
                    initQuill(document.getElementById('title-editor-<?= $id ?>'));
                </script>
            <?php
                break;

            case "subtitle":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="subtitle">
                    <input type="text" class="form-control" name="values[subtitle]" id="subtitle" <?= $labelClass ?> value="<?= $this->val('subtitle') ?>" placeholder="subtitle">
                    <label for="subtitle" class="<?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "pubtype":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="pubtype">
                    <select class="form-control" name="values[pubtype]" id="pubtype" <?= $labelClass ?>>
                        <option value="article">Journal article (refereed)</option>
                        <option value="book"><?= t('activities.book') ?></option>
                        <option value="chapter"><?= t('activities.book_chapter') ?></option>
                        <option value="preprint">Preprint (non refereed)</option>
                        <option value="conference"><?= t('activities.conference_preceedings') ?></option>
                        <option value="magazine"><?= t('activities.magazine_article_non_refereed') ?></option>
                        <option value="dissertation"><?= t('activities.thesis') ?></option>
                        <option value="others"><?= t('activities.others') ?></option>
                    </select>
                    <label for="pubtype" class="<?= $labelClass ?> floating-title">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "teaching-course":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="teaching-course">
                    <label for="teaching" class="floating-title <?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <a href="#teaching-select" id="teaching-field" class="module">
                        <span class="float-right text-secondary"><i class="ph ph-edit"></i></span>

                        <div id="selected-teaching">
                            <?php if (!empty($this->form) && isset($this->form['module_id'])) :
                                $module = $this->DB->getConnected('teaching', $this->form['module_id']);
                                if (isset($module['organization'])) {
                                    $org_id = DB::to_ObjectID($module['organization']);
                                    $org = $this->DB->db->organizations->findOne(['_id' => $org_id]);
                                    $affiliation = $org['name'] ?? '';
                                } else {
                                    $affiliation = $module['affiliation'] ?? null;
                                }
                            ?>
                                <h5 class="m-0"><span class="highlight-text"><?= $module['module'] ?></span> <?= $module['title'] ?></h5>
                                <span class="text-muted"><?= $affiliation ?></span>
                            <?php else : ?>
                                <span class="title"><?= t('activities.no_module_selected') ?></span>

                            <?php endif; ?>
                        </div>

                        <input type="hidden" class="form-control hidden" name="values[module]" value="<?= $this->val('module') ?>" id="module" <?= $labelClass ?> readonly>
                        <input type="hidden" class="form-control hidden" name="values[module_id]" value="<?= $this->val('module_id') ?>" id="module_id" <?= $labelClass ?> readonly>
                    </a>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case "author-table":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="author-table">
                    <label for="authors" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                    <div class="module p-0">
                        <table class="table simple small">
                            <thead>
                                <tr>
                                    <th><label for="user">Username</label></th>
                                    <th><label for="last" class="required"><?= t('common.name_last') ?></label></th>
                                    <th><label for="first" class="required"><?= t('common.name_first') ?></label></th>
                                    <th><label for="position"><?= t('common.position') ?></label></th>
                                    <th><label for="aoi"><?= t('common.affiliated') ?></label></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="authors">
                                <?php foreach ($this->preset ?? [] as $i => $author) {
                                    if (!isset($author['position'])) $author['position'] = 'middle';
                                ?>
                                    <tr>
                                        <td>
                                            <input data-type="user" name="values[authors][<?= $i ?>][user]" type="text" class="form-control" list="user-list" value="<?= $author['user'] ?>" onchange="selectUsername(this)">
                                        </td>
                                        <td>
                                            <input data-type="last" name="values[authors][<?= $i ?>][last]" type="text" class="form-control" value="<?= $author['last'] ?>" required>
                                        </td>
                                        <td>
                                            <input data-type="first" name="values[authors][<?= $i ?>][first]" type="text" class="form-control" value="<?= $author['first'] ?>">
                                        </td>
                                        <td>
                                            <select name="values[authors][<?= $i ?>][position]" class="form-control">
                                                <option value="first" <?= ($author['position'] == 'first' ? 'selected' : '') ?>>first</option>
                                                <option value="middle" <?= ($author['position'] == 'middle' ? 'selected' : '') ?>>middle</option>
                                                <option value="corresponding" <?= ($author['position'] == 'corresponding' ? 'selected' : '') ?>>corresponding</option>
                                                <option value="last" <?= ($author['position'] == 'last' ? 'selected' : '') ?>>last</option>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="custom-checkbox">
                                                <input data-type="aoi" type="checkbox" id="checkbox-<?= $i ?>" name="values[authors][<?= $i ?>][aoi]" value="1" <?= (($author['aoi'] ?? 0) == '1' ? 'checked' : '') ?>>
                                                <label for="checkbox-<?= $i ?>" class="blank"></label>
                                            </div>
                                        </td>
                                        <td>
                                            <button class="btn text-danger" type="button" onclick="removeAuthorRow(this)"><i class="ph ph-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6">
                                        <button class="btn text-secondary" type="button" onclick="addAuthorRow()"><i class="ph ph-plus"></i></button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                        <?= $this->render_help($help) ?>
                    </div>
                    <script>
                        function removeAuthorRow(el) {
                            // check if row is the only one left
                            if ($(el).closest('tbody').find('tr').length > 1) {
                                $(el).closest('tr').remove()
                            } else {
                                toastError(<?= je(t('activities.at_least_one_author_is_needed')) ?>)
                            }
                        }

                        function selectUsername(el) {
                            let username = el.value
                            let user = $('#user-list option[value=' + username + ']')
                            if (!user || user === undefined || user.length === 0) return;

                            console.log(user);
                            let name = user.html()
                            name = name.replace(/\(.+\)/, '');
                            name = name.split(', ')
                            if (name.length !== 2) return;

                            let tr = $(el).closest('tr')
                            console.log(tr);
                            tr.find('[data-type=last]').val(name[0])
                            tr.find('[data-type=first]').val(name[1])
                            tr.find('[data-type=aoi]').prop('checked', true)
                        }

                        var counter = <?= $i ?>;

                        function addAuthorRow(data = {}) {
                            if (data.last !== undefined && data.first !== undefined) {
                                // data.first = data.first.replace(/\s/g, ' ') 
                                let firstname = data.first.replace(/\s.*$/, '')
                                let name = data.last + ', ' + firstname
                                let user = $('#user-list option:contains(' + name + ')')
                                if (user && user !== undefined && user.length !== 0) {
                                    data.user = user.val()
                                }
                                console.log(data);
                            }
                            counter++;
                            const POSITIONS = ['first', 'middle', 'corresponding', 'last']
                            var pos = data.position ?? 'middle';
                            if (!POSITIONS.includes(pos)) pos = 'middle';

                            var tr = $('<tr>')
                            tr.append('<td><input data-type="user" name="values[authors][' + counter + '][user]" type="text" class="form-control" list="user-list" value="' + (data.user ?? '') + '" onchange="selectUsername(this)"></td>')
                            tr.append('<td><input data-type="last" name="values[authors][' + counter + '][last]" type="text" class="form-control" required value="' + (data.last ?? '') + '"></td>')
                            tr.append('<td><input data-type="first" name="values[authors][' + counter + '][first]" type="text" class="form-control" value="' + (data.first ?? '') + '"></td>')

                            var select = $('<select data-type="position" name="values[authors][' + counter + '][position]" class="form-control">');
                            POSITIONS.forEach(p => {
                                select.append('<option value="' + p + '" ' + (pos == p ? 'selected' : '') + '>' + p + '</option>')
                            });
                            tr.append($('<td>').append(select))
                            tr.append('<td><div class="custom-checkbox"><input data-type="aoi" type="checkbox" id="checkbox-' + counter + '" name="values[authors][' + counter + '][aoi]" value="1" ' + (data.aoi == true ? 'checked' : '') + '><label for="checkbox-' + counter + '" class="blank"></label></div></td>')
                            var btn = $('<button class="btn text-danger" type="button">').html('<i class="ph ph-trash"></i>').on('click', function() {
                                $(this).closest('tr').remove();
                            });
                            tr.append($('<td>').append(btn))
                            $('#authors').append(tr)
                        }
                    </script>

                    <datalist id="user-list">
                        <?php
                        foreach ($this->userlist as $s) { ?>
                            <option value="<?= $s['username'] ?>"><?= "$s[last], $s[first] ($s[username])" ?></option>
                        <?php } ?>
                    </datalist>

                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "supervisor":
                $supervisors = $this->val('supervisors', []);
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="supervisor">
                    <label for="supervisor" class="<?= $labelClass ?> floating-title"><?= $label ?></label>

                    <?php if (!$req) { ?>
                        <input type="hidden" name="values[supervisors]" value="">
                    <?php } ?>

                    <div class="module p-0">
                        <table class="table simple small">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th><?= t('common.name_last') ?></th>
                                    <th><?= t('common.name_first') ?></th>
                                    <th><?= t('common.affiliated') ?></th>
                                    <th><?= t('activities.sws') ?> <span class="text-danger">*</span></th>
                                    <th>
                                        <a href="#sws-calc" class="btn link"><i class="ph ph-calculator"></i></a>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="supervisors">
                                <?php
                                $i = 0;
                                foreach ($supervisors as $i => $author) { ?>
                                    <tr>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][user]" type="text" class="form-control" list="user-list" value="<?= $author['user'] ?>" onchange="selectUsernameSupervisor(this)">
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][last]" type="text" class="form-control" value="<?= $author['last'] ?>" required>
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][first]" type="text" class="form-control" value="<?= $author['first'] ?>">
                                        </td>
                                        <td>
                                            <div class="custom-checkbox">
                                                <input type="checkbox" id="checkbox-<?= $i ?>" name="values[supervisors][<?= $i ?>][aoi]" value="1" <?= (($author['aoi'] ?? 0) == '1' ? 'checked' : '') ?>>
                                                <label for="checkbox-<?= $i ?>" class="blank"></label>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" class="form-control" name="values[supervisors][<?= $i ?>][sws]" id="teaching-sws" value="<?= $author['sws'] ?? '' ?>" required>
                                        </td>
                                        <td>
                                            <button class="btn text-danger" type="button" onclick="removeSupervisorRow(this)"><i class="ph ph-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6">
                                        <div class="d-flex justify-content-between">
                                            <button class="btn text-secondary" type="button" onclick="addSupervisorRow()"><i class="ph ph-plus"></i></button>
                                            <small class="text-muted float-left align-items-center">
                                                <?= t('activities.selecting_a_user_name_will_fill_in_the_first_and_last_name_fields_automatic') ?>
                                            </small>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                        <?= $this->render_help($help) ?>
                    </div>
                    <script>
                        function removeSupervisorRow(el) {
                            // check if row is the only one left
                            if ($(el).closest('tbody').find('tr').length > 1) {
                                $(el).closest('tr').remove()
                            } else {
                                toastError(<?= je(t('activities.at_least_one_supervisor_is_needed')) ?>)
                            }
                        }

                        function selectUsernameSupervisor(el) {
                            let username = el.value
                            let user = $('#user-list option[value=' + username + ']')
                            if (!user || user === undefined || user.length === 0) return;

                            console.log(user);
                            let name = user.html()
                            name = name.replace(/\(.+\)/, ''); // remove username in brackets
                            name = name.split(', ')
                            if (name.length !== 2) return;

                            let tr = $(el).closest('tr')
                            console.log(tr);
                            tr.find('td:nth-child(2) input').val(name[0])
                            tr.find('td:nth-child(3) input').val(name[1])
                            tr.find('td:nth-child(4) input').prop('checked', true)
                        }

                        var counter = <?= $i ?>;

                        function addSupervisorRow() {
                            counter++;
                            var tr = $('<tr>')
                            tr.append('<td> <input name="values[supervisors][' + counter + '][user]" type="text" class="form-control" list="user-list" onchange="selectUsernameSupervisor(this)"> </td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][last]" type="text" class="form-control" required></td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][first]" type="text" class="form-control"></td>')
                            tr.append('<td><div class="custom-checkbox"><input type="checkbox" id="checkbox-' + counter + '" name="values[supervisors][' + counter + '][aoi]" value="1"><label for="checkbox-' + counter + '" class="blank"></label></div></td>')
                            tr.append('<td><input type="number" step="0.01" class="form-control" name="values[supervisors][' + counter + '][sws]" id="teaching-sws" value="" required></td>')
                            var btn = $('<button class="btn text-danger" type="button">').html('<i class="ph ph-trash"></i>').on('click', function() {
                                $(this).closest('tr').remove();
                            });
                            tr.append($('<td>').append(btn))
                            $('#supervisors').append(tr)
                        }
                    </script>

                </div>
            <?php
                break;


            case "supervisor-thesis":
                $supervisors = $this->val('supervisors', []);
                $supervisorRoles = $Vocabulary->getValues('supervisor-role', true);
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="supervisor-thesis">
                    <label for="supervisor" class="<?= $labelClass ?> floating-title"><?= $label ?></label>

                    <?php if (!$req) { ?>
                        <input type="hidden" name="values[supervisors]" value="">
                    <?php } ?>

                    <div class="module p-0">
                        <table class="table simple small">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th><?= t('common.name_last') ?></th>
                                    <th><?= t('common.name_first') ?></th>
                                    <th><?= t('common.affiliated') ?></th>
                                    <th><?= t('common.role') ?> <span class="text-danger">*</span></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="supervisors">
                                <?php
                                $i = 0;
                                foreach ($supervisors as $i => $author) {
                                    $role = $author['role'] ?? 'supervisor';
                                ?>
                                    <tr>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][user]" type="text" class="form-control" list="user-list-thesis" value="<?= $author['user'] ?>" onchange="selectUsernameSupervisor(this)">
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][last]" type="text" class="form-control" value="<?= $author['last'] ?>" required>
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][first]" type="text" class="form-control" value="<?= $author['first'] ?>">
                                        </td>
                                        <td>
                                            <div class="custom-checkbox">
                                                <input type="checkbox" id="checkbox-<?= $i ?>" name="values[supervisors][<?= $i ?>][aoi]" value="1" <?= (($author['aoi'] ?? 0) == '1' ? 'checked' : '') ?>>
                                                <label for="checkbox-<?= $i ?>" class="blank"></label>
                                            </div>
                                        </td>
                                        <td>
                                            <select name="values[supervisors][<?= $i ?>][role]" class="form-control">
                                                <?php foreach ($supervisorRoles as $option):
                                                    if (!empty($option['inactive']) && $option['id'] !== $role) continue;
                                                ?>
                                                    <option value="<?= e($option['id']) ?>" <?= $option['id'] === $role ? 'selected' : '' ?>><?= e(lang($option['en'], $option['de'] ?? null)) ?></option>
                                                <?php endforeach; ?>
                                                <?php if (!in_array($role, array_column($supervisorRoles, 'id'), true)): ?>
                                                    <option value="<?= e($role) ?>" selected><?= e($role) ?></option>
                                                <?php endif; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <button class="btn text-danger" type="button" onclick="removeSupervisorRow(this)"><i class="ph ph-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <button class="btn text-secondary" type="button" onclick="addSupervisorRow()"><i class="ph ph-plus"></i></button>
                                            <small class="text-muted">
                                                <?= t('activities.selecting_a_user_name_will_fill_in_the_first_and_last_name_fields_automatic') ?>
                                            </small>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?= $this->render_help($help) ?>
                    <script>
                        function removeSupervisorRow(el) {
                            // check if row is the only one left
                            if ($(el).closest('tbody').find('tr').length > 1) {
                                $(el).closest('tr').remove()
                            } else {
                                toastError(<?= je(t('activities.at_least_one_supervisor_is_needed')) ?>)
                            }
                        }

                        function selectUsernameSupervisor(el) {
                            let username = el.value
                            let user = $('#user-list-thesis option[value="' + username + '"]')
                            if (!user || user === undefined || user.length === 0) return;

                            console.log(user);
                            let name = user.html()
                            name = name.replace(/\(.+\)/, ''); // remove username in brackets
                            name = name.split(', ')
                            if (name.length !== 2) return;

                            let tr = $(el).closest('tr')
                            console.log(tr);
                            tr.find('td:nth-child(2) input').val(name[0])
                            tr.find('td:nth-child(3) input').val(name[1])
                            tr.find('td:nth-child(4) input').prop('checked', true)
                        }

                        var counter = <?= $i ?>;

                        function addSupervisorRow() {
                            counter++;
                            var tr = $('<tr>')
                            tr.append('<td> <input name="values[supervisors][' + counter + '][user]" type="text" class="form-control" list="user-list-thesis" onchange="selectUsernameSupervisor(this)"> </td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][last]" type="text" class="form-control" required></td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][first]" type="text" class="form-control"></td>')
                            tr.append('<td><div class="custom-checkbox"><input type="checkbox" id="checkbox-' + counter + '" name="values[supervisors][' + counter + '][aoi]" value="1"><label for="checkbox-' + counter + '" class="blank"></label></div></td>')
                            var select = $('<select name="values[supervisors][' + counter + '][role]" class="form-control">');
                            var roles = <?= je(array_values(array_filter($supervisorRoles, fn($option) => empty($option['inactive'])))) ?>;
                            roles.forEach(role => select.append($('<option>').val(role.id).text(role[<?= je(t('common.this_language')) ?>] || role.en || role.id)));
                            tr.append($('<td>').append(select))
                            var btn = $('<button class="btn text-danger" type="button">').html('<i class="ph ph-trash"></i>').on('click', function() {
                                $(this).closest('tr').remove();
                            });
                            tr.append($('<td>').append(btn))
                            $('#supervisors').append(tr)
                        }
                    </script>

                    <datalist id="user-list-thesis">
                        <?php
                        foreach ($this->userlist as $s) { ?>
                            <option value="<?= $s['username'] ?>"><?= "$s[last], $s[first] ($s[username])" ?></option>
                        <?php } ?>
                    </datalist>

                </div>
            <?php
                break;

            case "supervisor-thesis-details":
                $supervisors = $this->val('supervisors', []);
                $supervisorRoles = $Vocabulary->getValues('supervisor-role', true);
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="supervisor-thesis-details">
                    <label for="supervisor" class="<?= $labelClass ?> floating-title"><?= $label ?></label>

                    <?php if (!$req) { ?>
                        <input type="hidden" name="values[supervisors]" value="">
                    <?php } ?>

                    <div class="module p-0">
                        <table class="table simple small">
                            <thead>
                                <tr>
                                    <th><?= lang('Username', 'Benutzername') ?></th>
                                    <th><?= lang('Last name', 'Nachname') ?></th>
                                    <th><?= lang('First name', 'Vorname') ?></th>
                                    <th><?= lang('Title', 'Titel') ?></th>
                                    <th><?= lang('Affiliation', 'Affiliation ') ?></th>
                                    <th><?= lang('Affiliated', 'Affiliiert') ?></th>
                                    <th><?= lang('Role', 'Rolle') ?> <span class="text-danger">*</span></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="supervisors">
                                <?php
                                $i = 0;
                                foreach ($supervisors as $i => $author) {
                                    $role = $author['role'] ?? 'supervisor';
                                ?>
                                    <tr>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][user]" type="text" class="form-control" list="user-list-thesis" value="<?= $author['user'] ?>" onchange="selectUsernameSupervisor(this)">
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][last]" type="text" class="form-control" value="<?= $author['last'] ?>" required>
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][first]" type="text" class="form-control" value="<?= $author['first'] ?>">
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][academic_title]" type="text" class="form-control" value="<?= $author['academic_title'] ?? '' ?>">
                                        </td>
                                        <td>
                                            <input name="values[supervisors][<?= $i ?>][affiliation]" type="text" class="form-control" value="<?= $author['affiliation'] ?? '' ?>">
                                        </td>
                                        <td>
                                            <div class="custom-checkbox">
                                                <input type="checkbox" id="checkbox-<?= $i ?>" name="values[supervisors][<?= $i ?>][aoi]" value="1" <?= (($author['aoi'] ?? 0) == '1' ? 'checked' : '') ?>>
                                                <label for="checkbox-<?= $i ?>" class="blank"></label>
                                            </div>
                                        </td>
                                        <td>
                                            <select name="values[supervisors][<?= $i ?>][role]" class="form-control">
                                                <?php foreach ($supervisorRoles as $option):
                                                    if (!empty($option['inactive']) && $option['id'] !== $role) continue;
                                                ?>
                                                    <option value="<?= e($option['id']) ?>" <?= $option['id'] === $role ? 'selected' : '' ?>><?= e(lang($option['en'], $option['de'] ?? null)) ?></option>
                                                <?php endforeach; ?>
                                                <?php if (!in_array($role, array_column($supervisorRoles, 'id'), true)): ?>
                                                    <option value="<?= e($role) ?>" selected><?= e($role) ?></option>
                                                <?php endif; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <button class="btn text-danger" type="button" onclick="removeSupervisorRow(this)"><i class="ph ph-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="8">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <button class="btn text-secondary" type="button" onclick="addSupervisorRow()"><i class="ph ph-plus"></i></button>
                                            <small class="text-muted">
                                                <?= lang('Selecting a user name will fill in the first and last name fields automatically.', 'Die Auswahl eines Benutzernamens füllt die Felder für Vor- und Nachname automatisch aus.') ?>
                                            </small>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?= $this->render_help($help) ?>
                    <script>
                        function removeSupervisorRow(el) {
                            // check if row is the only one left
                            if ($(el).closest('tbody').find('tr').length > 1) {
                                $(el).closest('tr').remove()
                            } else {
                                toastError(lang('At least one supervisor is needed.', 'Mindestens ein Betreuer muss angegeben werden.'))
                            }
                        }

                        function selectUsernameSupervisor(el) {
                            let username = el.value
                            let user = $('#user-list-thesis option[value="' + username + '"]')
                            if (!user || user === undefined || user.length === 0) return;

                            console.log(user);
                            let name = user.html()
                            name = name.replace(/\(.+\)/, ''); // remove username in brackets
                            name = name.split(', ')
                            if (name.length !== 2) return;

                            let tr = $(el).closest('tr')
                            console.log(tr);
                            tr.find('td:nth-child(2) input').val(name[0])
                            tr.find('td:nth-child(3) input').val(name[1])
                            tr.find('td:nth-child(4) input').prop('checked', true)
                        }

                        var counter = <?= $i ?>;

                        function addSupervisorRow() {
                            counter++;
                            var tr = $('<tr>')
                            tr.append('<td> <input name="values[supervisors][' + counter + '][user]" type="text" class="form-control" list="user-list-thesis" onchange="selectUsernameSupervisor(this)"> </td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][last]" type="text" class="form-control" required></td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][first]" type="text" class="form-control"></td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][academic_title]" type="text" class="form-control"></td>')
                            tr.append('<td><input name="values[supervisors][' + counter + '][affiliation]" type="text" class="form-control" ></td>')
                            tr.append('<td><div class="custom-checkbox"><input type="checkbox" id="checkbox-' + counter + '" name="values[supervisors][' + counter + '][aoi]" value="1"><label for="checkbox-' + counter + '" class="blank"></label></div></td>')
                            var select = $('<select name="values[supervisors][' + counter + '][role]" class="form-control">');
                            var roles = <?= je(array_values(array_filter($supervisorRoles, fn($option) => empty($option['inactive'])))) ?>;
                            roles.forEach(role => select.append($('<option>').val(role.id).text(role[<?= je(t('common.this_language')) ?>] || role.en || role.id)));
                            tr.append($('<td>').append(select))
                            var btn = $('<button class="btn text-danger" type="button">').html('<i class="ph ph-trash"></i>').on('click', function() {
                                $(this).closest('tr').remove();
                            });
                            tr.append($('<td>').append(btn))
                            $('#supervisors').append(tr)
                        }
                    </script>

                    <datalist id="user-list-thesis">
                        <?php
                        foreach ($this->userlist as $s) { ?>
                            <option value="<?= $s['username'] ?>"><?= "$s[last], $s[first] ($s[username])" ?></option>
                        <?php } ?>
                    </datalist>

                </div>
            <?php
                break;

            case "teaching-category":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="teaching-category">
                    <select name="values[category]" id="teaching-cat" class="form-control" <?= $labelClass ?>>
                        <option value="lecture" <?= $this->val('category') == 'lecture' ? 'selected' : '' ?>><?= t('activities.lecture') ?></option>
                        <option value="practical" <?= $this->val('category') == 'practical' ? 'selected' : '' ?>><?= t('activities.practical_course') ?></option>
                        <option value="practical-lecture" <?= $this->val('category') == 'practical-lecture' ? 'selected' : '' ?>><?= t('activities.lecture_and_practical_course') ?></option>
                        <option value="practical-seminar" <?= $this->val('category') == 'practical-seminar' ? 'selected' : '' ?>><?= t('activities.practical_course_and_seminar') ?></option>
                        <option value="lecture-seminar" <?= $this->val('category') == 'lecture-seminar' ? 'selected' : '' ?>><?= t('activities.lecture_and_seminar') ?></option>
                        <option value="lecture-practical-seminar" <?= $this->val('category') == 'lecture-practical-seminar' ? 'selected' : '' ?>><?= t('activities.lecture_seminar_practical_course') ?></option>
                        <option value="seminar" <?= $this->val('category') == 'seminar' ? 'selected' : '' ?>><?= t('activities.seminar') ?></option>
                        <option value="other" <?= $this->val('category') == 'other' ? 'selected' : '' ?>><?= t('common.other') ?></option>
                    </select>
                    <label for="teaching-cat" class="<?= $labelClass ?> "><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "semester-select":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="semester-select">
                    <label for="teaching-cat" class="floating-title"><?= t('activities.fast_select_time') ?></label>

                    <div class="btn-group d-flex">
                        <button class="btn" type="button" onclick="selectSemester('SS', '<?= CURRENTYEAR - 1 ?>')">SS <?= CURRENTYEAR - 1 ?></button>
                        <button class="btn" type="button" onclick="selectSemester('WS', '<?= CURRENTYEAR - 1 ?>')">WS <?= CURRENTYEAR - 1 ?></button>
                        <button class="btn" type="button" onclick="selectSemester('SS', '<?= CURRENTYEAR ?>')">SS <?= CURRENTYEAR ?></button>
                        <button class="btn" type="button" onclick="selectSemester('WS', '<?= CURRENTYEAR ?>')">WS <?= CURRENTYEAR ?></button>
                    </div>
                    <script>
                        function selectSemester(sem, year) {
                            year = parseInt(year)
                            var start = year + '-'
                            start += (sem == 'WS' ? '10-01' : '04-01')
                            $('#date_start').val(start)

                            var end = (sem == 'WS' ? year + 1 : year) + '-'
                            end += (sem == 'WS' ? '03-31' : '09-30')
                            $('#date_end').val(end)
                        }
                    </script>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "event-select":
                $events = $this->DB->db->conferences->find(
                    [
                        // 'end' => ['$lte' => date('Y-m-d', strtotime('+5 days'))]
                    ],
                    ['sort' => ['start' => -1], 'projection' => ['title' => 1, 'start' => 1, 'end' => 1, 'location' => 1, 'country' => 1]]
                    // ['sort' => ['start' => -1], 'limit' => 10]
                );
            ?>

                <div class="data-module col-sm-12 d-flex" data-module="event-select">
                    <!-- <label class="floating-title"></label> -->

                    <!-- dropdown with scroll and search, onclick -->
                    <div class="dropdown" id="event-select-dropdown">
                        <button id="event-select-button" class="btn primary" data-toggle="dropdown" type="button" id="dropdown-1" aria-haspopup="true" aria-expanded="false">
                            <i class="ph ph-calendar-dots ph-2x mr-10"></i>
                            <span>
                                <b><?= t('activities.select_event') ?></b>
                                <br>
                                <small><?= t('activities.to_fill_date_event_name_and_location_fields_automatically') ?></small>
                            </span>
                            <i class="ph ph-caret-down ml-auto" aria-hidden="true"></i>
                        </button>
                        <div class="dropdown-menu" aria-labelledby="dropdown-1">
                            <small class="text-muted">
                                <i class="ph ph-info text-signal"></i>
                                <?= $help ?>
                            </small>
                            <input type="text" placeholder="<?= t('activities.search_event') ?>" id="event-select-search" onkeyup="filterEvents();" class="form-control">

                            <div class="events-content">
                                <?php foreach ($events as $ev) { ?>
                                    <a onclick="selectEvent('<?= $ev['_id'] ?>', '<?= e(addslashes($ev['title'])) ?>', '<?= $ev['start'] ?>', '<?= $ev['end'] ?>', '<?= e(addslashes($ev['location'] ?? '')) ?>', '<?= $ev['country'] ?? '' ?>'); return false;">
                                        <strong><?= e($ev['title']) ?></strong><br>
                                        <small class="text-muted">
                                            <?= date('d.m.Y', strtotime($ev['start'])) ?> - <?= date('d.m.Y', strtotime($ev['end'])) ?>
                                            <?php if (!empty($ev['location'])) { ?>
                                                | <?= e($ev['location']) ?>
                                            <?php } ?>
                                        </small>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <a href="#add-event" class="btn" id="add-event-button" data-toggle="tooltip" data-title="<?= t('activities.add_new_event') ?>">
                        <i class="ph ph-calendar-plus ph-2x"></i>
                    </a>
                    <style>
                        #add-event-button {
                            margin-left: 10px;
                            height: auto;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                        }


                        #event-select-button {
                            width: 100%;
                            text-align: left;
                            height: auto;
                            line-height: 1.4;
                            padding: .5rem 1rem;
                            display: flex;
                            justify-content: flex-start;
                            align-items: center;
                        }

                        #event-select-dropdown {
                            position: relative;
                            display: inline-block;
                            width: 100%;
                        }

                        #event-select-dropdown .dropdown-menu {
                            width: 100%;
                            max-height: 300px;
                            overflow-y: auto;
                            padding: 0.5rem;
                        }

                        #event-select-dropdown .dropdown-menu a {
                            display: block;
                            padding: 0.5rem;
                            text-decoration: none;
                            color: var(--text-color);
                            border-bottom: var(--border-width) solid var(--border-color);
                        }

                        #event-select-dropdown .dropdown-menu a:hover {
                            background-color: var(--hover-bg-color);
                        }

                        #event-select-dropdown .dropdown-menu .events-content {
                            max-height: 250px;
                            overflow-y: auto;
                        }
                    </style>
                    <script>
                        function filterEvents() {
                            var input, filter, div, a, i, txtValue;
                            input = document.getElementById("event-select-search");
                            filter = input.value.toUpperCase();
                            div = document.querySelector("#event-select-dropdown .events-content");
                            a = div.getElementsByTagName("a");
                            for (i = 0; i < a.length; i++) {
                                txtValue = a[i].textContent || a[i].innerText;
                                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                                    a[i].style.display = "";
                                } else {
                                    a[i].style.display = "none";
                                }
                            }
                        }
                    </script>
                </div>
            <?php
                break;

            case "authors":
            case "authors-first-last":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="authors">
                    <a class="float-right" href="#author-help"><i class="ph ph-question" style="line-height:0;"></i> <?= t('reports.help') ?></a>
                    <label for="author" class="floating-title <?= $labelClass ?>">
                        <?= $label ?>
                        <small class="text-muted"><?= t('activities.in_correct_order_format_last_name_first_name') ?></small>
                    </label>

                    <?php if (!$req) { ?>
                        <input type="hidden" name="values[authors]" value="">
                    <?php } ?>

                    <div class="author-widget" id="author-widget">
                        <div class="author-list p-10" id="author-list">
                            <?= $this->authors ?>
                        </div>
                        <div class="footer">

                            <div class="input-group d-inline-flex w-auto">
                                <input type="text" class="form-control" placeholder="<?= t('activities.add_person') ?>" onkeypress="addAuthor(event);" id="add-author" list="scientist-list">
                                <div class="input-group-append">
                                    <button class="btn secondary" type="button" onclick="addAuthor(event);">
                                        <i class="ph ph-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <?php if ($module == 'authors-first-last') : ?>
                                <div class="ml-auto" id="author-numbers">
                                    <label for="first-authors"><?= t('activities.number_of_first_authors') ?></label>
                                    <input type="number" name="values[first_authors]" id="first-authors" value="<?= $this->first ?>" class="form-control sm w-50 d-inline-block mr-10" autocomplete="off">
                                    <label for="last-authors"><?= t('activities.last_authors') ?></label>
                                    <input type="number" name="values[last_authors]" id="last-authors" value="<?= $this->last ?>" class="form-control sm w-50 d-inline-block" autocomplete="off">
                                </div>
                            <?php endif; ?>
                        </div>

                        <?= $this->render_help($help) ?>
                    </div>
                    <small class="text-muted">
                        <?= t('activities.note_a_detailed_person_editor_is_available_after_adding_the_activity') ?>
                    </small>
                    <div class="alert signal my-20 affiliation-warning" style="display: none;">
                        <h5 class="title">
                            <?= t('activities.attention_no_affiliated_persons_added') ?>
                        </h5>
                        <?= t('activities.please_double_click_on_every_affiliated_person_in_the_list_above_to_mark_th') ?>
                    </div>
                </div>
            <?php
                break;

            case "person":
            ?>
                <h6 class="col-12 m-0 floating-title <?= $labelClass ?>">
                    <?= $label ?>
                </h6>
                <div class="data-module col-sm-<?= $width ?> row" data-module="person">
                    <div class="col-sm-5 floating-form">
                        <input type="text" class="form-control" name="values[name]" id="guest-name" <?= $labelClass ?> value="<?= $this->val('name') ?>" placeholder="name" autocomplete="off">
                        <label for="guest-name" class="<?= $labelClass ?> element-other">
                            <?= t('activities.name_last_name_given_name') ?>
                        </label>
                    </div>
                    <div class="col-sm-5 floating-form">
                        <input type="text" class="form-control" name="values[affiliation]" id="guest-affiliation" <?= $labelClass ?> value="<?= $this->val('affiliation') ?>" placeholder="affiliation">
                        <label for="guest-affiliation" class="<?= $labelClass ?> element-other"><?= t('activities.affiliation_name_city_country') ?></label>
                    </div>
                    <div class="col-sm-2 floating-form">
                        <input type="text" class="form-control" name="values[academic_title]" id="guest-academic_title" value="<?= $this->val('academic_title') ?>" placeholder="academic_title">
                        <label for="guest-academic_title"><?= t('activities.academ_title') ?></label>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "person-only":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="person-only">
                    <input type="text" class="form-control" name="values[name]" id="guest-name-only" <?= $labelClass ?> value="<?= $this->val('name') ?>" placeholder="name" autocomplete="off">
                    <label for="guest-name-only" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "person-organization":
            ?>
                <h6 class="col-12 m-0 floating-title <?= $labelClass ?>">
                    <?= $label ?>
                </h6>
                <div class="data-module col-sm-12 row" data-module="person-organization">
                    <div class="col-sm-6 floating-form">
                        <input type="text" class="form-control" name="values[name]" id="guest-name" <?= $labelClass ?> value="<?= $this->val('name') ?>" placeholder="name" autocomplete="off">
                        <label for="guest-name" class="<?= $labelClass ?> element-other">
                            <?= t('activities.name_last_name_given_name') ?>
                        </label>
                    </div>
                    <div class="col-sm-6">
                        <?php
                        $orgField = [
                            'field' => 'organization', 'value' => $this->form['organization'] ?? null,
                            'label' => t('activities.affiliated_organization'), 'required' => $req || !empty($props['required']),
                            'database' => $this->DB->db, 'suggestions' => $this->getSuggestedOrgs(),
                        ];
                        include BASEPATH . '/components/organization-field.php';
                        ?>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case "student-category":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="student-category">
                    <select name="values[category]" id="category-students" class="form-control" <?= $labelClass ?>>
                        <option value="doctoral student" <?= $this->val('category') == 'doctoral thesis' ? 'selected' : '' ?>><?= t('activities.doctoral_student') ?></option>
                        <option value="master student" <?= $this->val('category') == 'master thesis' ? 'selected' : '' ?>><?= t('activities.master_student') ?></option>
                        <option value="bachelor student" <?= $this->val('category') == 'bachelor thesis' ? 'selected' : '' ?>><?= t('activities.bachelor_student') ?></option>
                        <option value="intern" <?= $this->val('category') == 'internship' ? 'selected' : '' ?>><?= t('activities.intern') ?></option>
                        <option value="other" <?= $this->val('category') == 'other' ? 'selected' : '' ?>><?= t('common.other') ?></option>
                    </select>
                    <label for="category-students" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "thesis":
                $val = $this->val('thesis') ?? '';
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="thesis">
                    <select name="values[thesis]" id="thesis" class="form-control" <?= $labelClass ?>>
                        <?php
                        $vocab = $Vocabulary->getValues('thesis');
                        foreach ($vocab as $v) { ?>
                            <option value="<?= $v['id'] ?>" <?= $v['id'] == $val ? 'selected' : '' ?>><?= lang($v['en'], $v['de'] ?? null) ?></option>
                        <?php } ?>
                    </select>
                    <label for="thesis" class="<?= $labelClass ?> "><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case "pub-language":
                $val = $this->val('pub-language') ?? '';
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="pub-language">
                    <select name="values[pub-language]" id="pub-language" class="form-control" <?= $labelClass ?>>
                        <?php if (!$req) { ?>
                            <option value="" <?= $val == '' ? 'selected' : '' ?>><?= t('activities.select_language') ?></option>
                        <?php } ?>

                        <?php
                        $vocab = $Vocabulary->getValues('pub-language');
                        foreach ($vocab as $v) { ?>
                            <option value="<?= $v['id'] ?>" <?= $v['id'] == $val ? 'selected' : '' ?>><?= lang($v['en'], $v['de'] ?? null) ?></option>
                        <?php } ?>
                    </select>
                    <label for="pub-language" class="<?= $labelClass ?> "><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "status":
                $status = $this->val('status') ?? 'preparation';
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="status" style="align-self: center;">
                    <label for="status" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                    <div id="end-question">
                        <div class="custom-radio d-inline-block">
                            <input type="radio" name="values[status]" id="status-preparation" value="preparation" value="1" <?= $status == 'preparation' ? 'checked' : '' ?>>
                            <label for="status-preparation"><?= t('error.in_preparation') ?></label>
                        </div>

                        <div class="custom-radio d-inline-block">
                            <input type="radio" name="values[status]" id="status-in-progress" value="in progress" value="1" <?= $status == 'in progress' ? 'checked' : '' ?>>
                            <label for="status-in-progress"><?= t('activities.in_progress') ?></label>
                        </div>

                        <div class="custom-radio d-inline-block">
                            <input type="radio" name="values[status]" id="status-completed" value="completed" value="1" <?= $status == 'completed' ? 'checked' : '' ?>>
                            <label for="status-completed"><?= t('common.completed') ?></label>
                        </div>

                        <div class="custom-radio d-inline-block">
                            <input type="radio" name="values[status]" id="status-aborted" value="aborted" value="1" <?= $status == 'aborted' ? 'checked' : '' ?>>
                            <label for="status-aborted"><?= t('error.aborted') ?></label>
                        </div>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "guest":
            case "guest-category":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="guest">
                    <select name="values[category]" id="category-guest" class="form-control" <?= $labelClass ?>>
                        <option value="guest scientist" <?= $this->val('category') == 'guest scientist' ? 'selected' : '' ?>><?= t('common.guest_scientist') ?></option>
                        <option value="lecture internship" <?= $this->val('category') == 'lecture internship' ? 'selected' : '' ?>><?= t('common.lecture_internship') ?></option>
                        <option value="student internship" <?= $this->val('category') == 'student internship' ? 'selected' : '' ?>><?= t('common.student_internship') ?></option>
                        <option value="other" <?= $this->val('category') == 'other' ? 'selected' : '' ?>><?= t('common.other') ?></option>
                    </select>
                    <label for="category-guest" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "details":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="details">
                    <input type="text" class="form-control" name="values[details]" id="details" <?= $labelClass ?> value="<?= $this->val('details') ?>" placeholder="details">
                    <label for="details" class="<?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "date":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?> row" data-module="date">
                    <div class="col-sm floating-form">
                        <input type="number" min="1901" max="2155" step="1" class="form-control" name="values[year]" id="year" <?= $labelClass ?> value="<?= $this->val('year') ?>" placeholder="2024">
                        <label for="year" class="<?= $labelClass ?> element-time"><?= t('common.year') ?></label>
                    </div>
                    <div class="col-sm floating-form">
                        <input type="number" min="1" max="12" step="1" class="form-control" name="values[month]" id="month" <?= $labelClass ?> value="<?= $this->val('month') ?>" placeholder="12">
                        <label for="month" class="<?= $labelClass ?> element-time"><?= t('common.month') ?></label>
                    </div>
                    <div class="col-sm floating-form">
                        <input type="number" min="1" max="31" step="1" class="form-control" name="values[day]" id="day" value="<?= $this->val('day') ?>" placeholder="24">
                        <label for="day" class="element-time"><?= t('activities.day') ?></label>
                        <?= $this->render_help($help) ?>
                    </div>
                    <div class="col flex-grow-0">
                        <button class="btn primary" type="button" onclick="dateToday()" style="height: calc(4rem + 1px); font-size:small; line-height:0">
                            <i class="ph ph-calendar-dot"></i>
                            <?= t('dashboard.today') ?>
                        </button>
                    </div>
                </div>
                <script>
                    function dateToday() {
                        var today = new Date();
                        $('#year').val(today.getFullYear());
                        $('#month').val(today.getMonth() + 1);
                        $('#day').val(today.getDate());
                        document.getElementById('day').dispatchEvent(new Event('change', { bubbles: true }));
                    }
                </script>
            <?php
                break;

            case "lecture-type":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="lecture-type">
                    <select name="values[lecture_type]" id="lecture_type" class="form-control" autocomplete="off">
                        <option value="short" <?= $this->val('lecture_type') == 'short' ? 'selected' : '' ?>><?= t('activities.short') ?> (5-15 min.)</option>
                        <option value="medium" <?= $this->val('lecture_type') == 'medium' ? 'selected' : '' ?>><?= t('activities.medium') ?> (15-30 min.)</option>
                        <option value="long" <?= $this->val('lecture_type') == 'long' ? 'selected' : '' ?>><?= t('activities.long') ?> (> 30 min.)</option>
                        <option value="repetition" <?= $this->val('lecture_type') == 'repetition' || $this->copy === true ? 'selected' : '' ?>><?= t('activities.repetition') ?></option>
                    </select>
                    <label class="<?= $labelClass ?> " for="lecture_type"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "lecture-invited":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="lecture-invited">
                    <select name="values[invited_lecture]" id="invited_lecture" class="form-control" autocomplete="off" <?= $labelClass ?>>
                        <option value="0" <?= $this->val('invited_lecture', false) ? '' : 'selected' ?>><?= t('common.no') ?></option>
                        <option value="1" <?= $this->val('invited_lecture', false) ? 'selected' : '' ?>><?= t('common.yes') ?></option>
                    </select>
                    <label class="<?= $labelClass ?>" for="lecture_type"><?= t('activities.invited_lecture') ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "date-range":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="date-range">
                    <label class="<?= $labelClass ?> floating-title" for="date_start">
                        <?= $label ?>
                        <span data-toggle="tooltip" data-title="<?= t('activities.leave_end_date_empty_if_only_one_day') ?>"><i class="ph ph-question" style="line-height:0;"></i></span>
                        <!-- <button class="btn small" id="daterange-toggle-btn" type="button" onclick="rebuild_datepicker(this);"><?= t('activities.multiple_days') ?></button> -->
                    </label>
                    <div class="input-group">
                        <input type="date" class="form-control" name="values[start]" id="date_start" <?= $labelClass ?> value="<?= $this->dateVal('start') ?>">
                        <input type="date" class="form-control" name="values[end]" id="date_end" value="<?= $this->dateVal('end') ?>">
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
                <script>
                    // make sure the end date is always after the start date
                    document.getElementById('date_start').addEventListener('blur', function() {
                        var startDate = new Date(this.value);
                        var endDate = new Date(document.getElementById('date_end').value);
                        if (endDate < startDate) {
                            document.getElementById('date_end').value = this.value;
                            toastWarning(<?= je(t('activities.end_date_cannot_be_before_start_date_setting_end_date_to_start_date')) ?>);
                        }
                    });
                    document.getElementById('date_end').addEventListener('blur', function() {
                        var startDate = new Date(document.getElementById('date_start').value);
                        var endDate = new Date(this.value);
                        if (endDate < startDate) {
                            this.value = document.getElementById('date_start').value;
                            toastWarning(<?= je(t('activities.end_date_cannot_be_before_start_date_setting_end_date_to_start_date')) ?>);
                        }
                    });
                </script>
            <?php
                break;

            case "date-range-ongoing":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="date-range-ongoing">
                    <label class="<?= $labelClass ?> element-time floating-title" for="date_start">
                        <?= $label ?>
                        <span data-toggle="tooltip" data-title="<?= t('activities.leave_end_date_empty_ongoing_activity') ?>"><i class="ph ph-question"></i></span>
                    </label>
                    <div class="input-group">
                        <input type="date" class="form-control" name="values[start]" id="date_start" <?= $labelClass ?> value="<?= $this->dateVal('start') ?>">
                        <input type="date" class="form-control" name="values[end]" id="date_end" value="<?= $this->dateVal('end') ?>">
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case "software-venue":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="software-venue">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[software_venue]" id="software_venue" value="<?= $this->val('software_venue') ?>" placeholder="software_venue">
                    <label class="<?= $labelClass ?>" for="software_venue"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "venue":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="software-venue">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[venue]" id="venue" value="<?= $this->val('venue') ?>" placeholder="venue">
                    <label class="<?= $labelClass ?>" for="venue"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;
            case "software-link":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="software-link">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[link]" id="software_link" value="<?= $this->val('link') ?>" placeholder="link">
                    <label class="element-link <?= $labelClass ?>" for="software_link"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "version":
            ?>
                <div class="data-module floating-form col-sm-2" data-module="version">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[version]" id="software_version" value="<?= $this->val('version') ?>" placeholder="version">
                    <label class="<?= $labelClass ?>" for="software_version"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "software-type":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="software-type">
                    <select name="values[software_type]" id="software_type" class="form-control" <?= $labelClass ?>>
                        <option value="" <?= empty($this->val('software_type')) ? 'selected' : '' ?>>Not specified</option>
                        <option value="software" <?= $this->val('software_type') == 'software' ? 'selected' : '' ?>>Computer Software</option>
                        <option value="database" <?= $this->val('software_type') == 'database' ? 'selected' : '' ?>>Database</option>
                        <option value="dataset" <?= $this->val('software_type') == 'dataset' ? 'selected' : '' ?>>Dataset</option>
                        <option value="webtool" <?= $this->val('software_type') == 'webtool' ? 'selected' : '' ?>>Website</option>
                        <option value="report" <?= $this->val('software_type') == 'report' ? 'selected' : '' ?>>Report</option>
                    </select>
                    <label class="<?= $labelClass ?>" for="software_type"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "iteration":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="misc">
                    <select name="values[iteration]" id="iteration" class="form-control" <?= $labelClass ?> value="<?= $this->val('iteration') ?>">
                        <option value="once"><?= t('activities.once') ?></option>
                        <option value="annual"><?= t('activities.continously') ?></option>
                    </select>
                    <label class="<?= $labelClass ?>" for="iteration"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "conference":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="conference">
                    <input type="hidden" class="hidden" name="values[conference_id]" id="conference_id" value="<?= $this->val('conference_id', null) ?>">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[conference]" id="conference" list="conference-list" placeholder="VAAM 2022" value="<?= $this->val('conference') ?>" oninput="resetConference()">
                    <label for="conference" class="<?= $labelClass ?>"><?= $label ?></label>
                    <p class="m-0 font-size-12 position-absolute text-primary" id="connected-conference">
                        <?php
                        if (!empty($this->form) && isset($this->form['conference_id'])) {
                            $conference = $this->DB->getConnected('conference', $this->form['conference_id']);
                            echo t('activities.connected_to') . $conference['title'];
                        } else {
                            echo t('activities.no_event_connected');
                        }
                        ?>
                    </p>
                    <script>
                        function resetConference() {
                            // check if conference from datalist is selected
                            var input = $('#conference').val()
                            var option = $('#conference-list option').filter(function() {
                                return $(this).val() === input;
                            })
                            if (option.length) {
                                var id = option.data('id')
                                $('#conference_id').val(id)
                                $('#connected-conference').html(<?= je(t('activities.connected_to')) ?> + input)
                                return
                            }
                            $('#conference_id').val('')
                            $('#connected-conference').html(<?= je(t('activities.no_event_connected')) ?>)
                        }

                        function selectConference(el) {
                            var id = $(el).data('id')
                            $('#conference').val(el.innerHTML)
                            $('#conference_id').val(id)
                            $('#connected-conference').html(<?= je(t('activities.connected_to')) ?> + el.innerHTML)
                        }
                    </script>
                    <?= $this->render_help($help) ?>
                </div>

                <datalist id="conference-list">
                    <?php
                    foreach ($this->DB->db->conferences->find([]) as $c) { ?>
                        <option data-id="<?= $c['_id'] ?>"><?= $c['title'] ?></option>
                    <?php } ?>
                </datalist>
            <?php
                break;

            case "location":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="location">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[location]" id="location" placeholder="Berlin, Germany" value="<?= $this->val('location') ?>" placeholder="location">
                    <label for="location" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "issn":
                $issn = $this->val('issn');
                if (is_array($issn)) {
                    $issn = implode(', ', DB::doc2Arr($issn));
                }
                if ($issn instanceof MongoDB\BSON\BSONArray || is_object($issn)) {
                    $issn = implode(', ', DB::doc2Arr($issn));
                }
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="issn">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[issn]" id="issn" value="<?= $issn ?>" placeholder="issn">
                    <label for="issn" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "journal":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="journal">
                    <a href="<?= e(wikiUrl('users/content/create_content/')) ?>" target="_blank" rel="noopener noreferrer" class="<?= $labelClass ?> float-right">
                        <i class="ph ph-question"></i> <?= t('reports.help') ?>
                    </a>
                    <label for="journal" class="floating-title <?= $labelClass ?>"><?= $label ?></label>
                    <a href="#journal-select" id="journal-field" class="module">
                        <span class="float-right text-secondary"><i class="ph ph-edit"></i></span>
                        <?php if (!$req) { ?>
                            <span class="text-danger mr-10 float-right" data-toggle="tooltip" data-title="<?= t('activities.remove_connected_journal') ?>">
                                <i class="ph ph-trash" onclick="$('#journal_id').val('');$('#journal').val(''); $('#selected-journal').html('<?= t('activities.no_journal_connected') ?>'); return false;"></i>
                            </span>
                        <?php } ?>

                        <div id="selected-journal">
                            <?php if (!empty($this->form) && isset($this->form['journal_id'])) :
                                $journal = $this->DB->getConnected('journal', $this->form['journal_id']);
                            ?>
                                <h5 class="m-0"><?= $journal['journal'] ?? $this->form['journal'] ?? '' ?></h5>
                                <span class="float-right text-muted"><?= $journal['publisher'] ?? '' ?></span>
                                <span class="text-muted">ISSN: <?= print_list($journal['issn'] ?? []) ?></span>
                            <?php else : ?>
                                <span class="font-weight-bold"><?= t('activities.not_selected') ?></span>
                            <?php endif; ?>
                        </div>

                        <input type="hidden" class="form-control hidden" name="values[journal]" value="<?= $this->val('journal') ?>" id="journal" list="journal-list" <?= $labelClass ?> readonly>
                        <input type="hidden" class="form-control hidden" name="values[journal_id]" value="<?= $this->val('journal_id') ?>" id="journal_id" <?= $labelClass ?> readonly>

                    </a>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "magazine":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="magazine">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[magazine]" value="<?= $this->val('magazine') ?>" id="magazine" placeholder="magazine" list="magazine-list">
                    <label for="magazine" class=" <?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
                <datalist id="magazine-list">
                    <?php
                    foreach ($this->DB->db->activities->distinct('magazine') as $m) { ?>
                        <option><?= $m ?></option>
                    <?php } ?>
                </datalist>
            <?php
                break;

            case "link":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="link">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[link]" value="<?= $this->val('link') ?>" id="link" placeholder="link" oninput="validateLink(this)">
                    <label for="link" class="element-link <?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "book-title":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="book-title">
                    <input type="text" class="form-control" name="values[book]" value="<?= $this->val('book') ?>" id="book" <?= $labelClass ?> placeholder="book-title">
                    <label for="book" class="<?= $labelClass ?> "><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "book-series":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="book-series">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[series]" value="<?= $this->val('series') ?>" id="series" placeholder="series">
                    <label for="series" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "edition":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="edition">
                    <input type="number" class="form-control" <?= $labelClass ?> name="values[edition]" value="<?= $this->val('edition') ?>" id="edition" placeholder="edition">
                    <label for="edition" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "issue":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="issue">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[issue]" value="<?= $this->val('issue') ?>" id="issue" placeholder="issue">
                    <label for="issue" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "volume":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="volume">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[volume]" value="<?= $this->val('volume') ?>" id="volume" placeholder="volume">
                    <label for="volume" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "pages":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="pages">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[pages]" value="<?= $this->val('pages') ?>" id="pages" placeholder="pages">
                    <label for="pages" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "patent-ipc":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="patent-ipc">
                    <label for="patent-ipc-input" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                    <div id="patent-ipc" class="list-widget" data-name="values[patent-ipc][]">
                        <input
                            id="patent-ipc-input"
                            class="list-widget-input"
                            type="text"
                            autocomplete="off"
                            placeholder="<?= lang('Enter value and press Enter', 'Wert eingeben und Enter drücken') ?>" />
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
                <script>
                    // needed to remove this because it deleted existing values that were positively validated before
                    // function validate_ipc(patentipc){
                    //     const regex = /^[A-H]\d{2}[A-Z]\s*\d{1,3}\/\d{2,4}$/i;
                    //     var valid = regex.test(event.target.value);
                    //     if (!valid) {
                    //         toastError(lang('Invalid IPC format, expected format is A00A&nbsp;0/0000', 'Ungültiges IPC-Format, erwartetes Format ist A00A&nbsp;0/0000'));
                    //     }
                    //     return valid;
                    // }
                    initListWidget($("#patent-ipc"), <?= json_encode($this->val('patent-ipc', [])) ?>);
                </script>
            <?php
                break;
            

            case "patent-number":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="patent-number">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[patent-number]" value="<?= $this->val('patent-number') ?>" id="patent-number" placeholder="<?= lang('Enter patent number', 'Patentnummer eingeben') ?>">
                    <label for="patent-number" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "patent-published":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="date">
                    <input type="date" class="form-control" name="values[patent-published]" id="patent-published" <?= $labelClass ?> value="<?= $this->dateVal('start') ?>" placeholder="2026-12-15">
                    <label class="<?= $labelClass ?>" for="patent-published"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "patent-status":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="patent-status">
                    <select name="values[patent-status]" class="form-control" <?= $labelClass ?> id="patent-status" placeholder="patent-status">
                        <option value="preparation" <?= $this->val('patent-status') == 'preparation' ? 'selected' : '' ?>><?= lang('Preparation', 'Vorbereitung') ?></option>
                        <option value="filed" <?= $this->val('patent-status') == 'filed' ? 'selected' : '' ?>><?= lang('Filed', 'Eingereicht') ?></option>
                        <option value="granted" <?= $this->val('patent-status') == 'granted' ? 'selected' : '' ?>><?= lang('Granted', 'Erteilt') ?></option>
                        <option value="expired" <?= $this->val('patent-status') == 'expired' ? 'selected' : '' ?>><?= lang('Expired', 'Abgelaufen') ?></option>
                    </select>
                    <label for="patent-status" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;


            case "peer-reviewed":
            ?>
                <div class="data-module col-sm-<?= $width ?> d-flex" data-module="pages" style="gap: 2rem;">
                    <label for="peer_reviewed" class="<?= $labelClass ?> floating-title"><?= $label ?></label>
                    <div class="custom-radio" id="peer_reviewed-div">
                        <input type="radio" id="peer_reviewed" value="true" name="values[peer_reviewed]" <?= $this->val('peer_reviewed', true) ? 'checked' : '' ?>>
                        <label for="peer_reviewed"><i class="ph ph-user-circle-check text-success"></i> <?= t('common.yes') ?></label>
                    </div>
                    <div class="custom-radio" id="peer_reviewed-div">
                        <input type="radio" id="peer_reviewed-0" value="false" name="values[peer_reviewed]" <?= $this->val('peer_reviewed', true) ? '' : 'checked' ?>>
                        <label for="peer_reviewed-0"><i class="ph ph-user-circle-dashed text-danger"></i> <?= t('common.no') ?></label>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "publisher":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="publisher">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[publisher]" value="<?= $this->val('publisher') ?>" id="publisher" placeholder="publisher">
                    <label for="publisher" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "city":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="city">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[city]" value="<?= $this->val('city') ?>" id="city" placeholder="city">
                    <label for="city" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "editor":
            case "editors":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="editor">
                    <label for="editor" class="<?= $labelClass ?> floating-title">
                        <?= $label ?>
                        <small class="text-muted"><?= t('activities.in_correct_order_format_last_name_first_name') ?></small>
                    </label>

                    <?php if (!$req) { ?>
                        <input type="hidden" name="values[editors]" value="">
                    <?php } ?>

                    <div class="author-widget" id="editor-widget">
                        <div class="author-list p-10" id="editor-list">
                            <?= $this->editors ?>
                        </div>
                        <div class="footer">
                            <div class="input-group small d-inline-flex w-auto">
                                <input type="text" placeholder="<?= t('activities.add_person') ?>" onkeypress="addAuthor(event, true);" id="add-editor" list="scientist-list">
                                <div class="input-group-append">
                                    <button class="btn secondary h-full" type="button" onclick="addAuthor(event, true);">
                                        <i class="ph ph-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "doi":
            ?>
                <?php if (empty($this->form)) { ?>
                    <div class="data-module floating-form col-sm-<?= $width ?>" data-module="doi">
                        <input type="text" class="form-control" <?= $labelClass ?> name="values[doi]" value="<?= $this->val('doi') ?>" id="doi" placeholder="doi" oninput="validateDoi(this)">
                        <label for="doi" class="element-link <?= $labelClass ?>"><?= $label ?></label>
                        <?= $this->render_help($help) ?>
                    </div>
                <?php } else { ?>
                    <div class="data-module col-sm-<?= $width ?>" data-module="doi">
                        <label for="doi" class="floating-title <?= $labelClass ?>"><?= $label ?></label>

                        <div class="input-group ">
                            <input type="text" class="form-control" <?= $labelClass ?> name="values[doi]" value="<?= $this->val('doi') ?>" id="doi" placeholder="doi" oninput="validateDoi(this)">
                            <div class="input-group-append" data-toggle="tooltip" data-title="<?= t('activities.retreive_updated_information_via_doi_Modules') ?>">
                                <button class="btn" type="button" onclick="getPubData(event, this)"><i class="ph ph-arrows-clockwise"></i></button>
                                <span class="sr-only">
                                    <?= t('activities.retreive_updated_information_via_doi_8fb1e0bd') ?>
                                </span>
                            </div>
                        </div>
                        <?= $this->render_help($help) ?>
                    </div>
                <?php } ?>
            <?php
                break;

            case "pubmed":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="pubmed">
                    <input type="number" class="form-control" <?= $labelClass ?> name="values[pubmed]" value="<?= $this->val('pubmed') ?>" id="pubmed" placeholder="pubmed">
                    <label for="pubmed" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "isbn":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="isbn">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[isbn]" value="<?= $this->val('isbn') ?>" id="isbn" placeholder="isbn">
                    <label for="isbn" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "doctype":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="doctype">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[doc_type]" value="<?= $this->val('doc_type') ?>" id="doctype" placeholder="Report" placeholder="doc_type">
                    <label for="doc_type" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "openaccess":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="openaccess">
                    <div class="custom-radio d-inline-block" id="open_access-div">
                        <input type="radio" id="open_access-0" value="false" name="values[open_access]" <?= $this->val('open_access', false) ? '' : 'checked' ?>>
                        <label for="open_access-0"><i class="icon-closed-access"></i> Closed access</label>
                    </div>
                    <div class="custom-radio d-inline-block ml-20" id="open_access-div">
                        <input type="radio" id="open_access" value="true" name="values[open_access]" <?= $this->val('open_access', false) ? 'checked' : '' ?>>
                        <label for="open_access"><i class="icon-open-access"></i> Open access</label>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "openaccess-status":
                $status = $this->val('oa_status', false);
                if (!$status) $status = $this->val('open_access', false) ? 'open' : 'closed';
            ?>
                <!-- oa_status -->
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="openaccess-status">
                    <select class="form-control" id="oa_status" name="values[oa_status]" <?= $labelClass ?> autocomplete="off">
                        <option value="closed" <?= $status == 'closed' ? 'selected' : '' ?>>Closed Access</option>
                        <option value="open" <?= $status == 'open' ? 'selected' : '' ?>>Open Access (<?= t('activities.unknown_status') ?>)</option>
                        <option value="diamond" <?= $status == 'diamond' ? 'selected' : '' ?>>Open Access (Diamond)</option>
                        <option value="gold" <?= $status == 'gold' ? 'selected' : '' ?>>Open Access (Gold)</option>
                        <option value="green" <?= $status == 'green' ? 'selected' : '' ?>>Open Access (Green)</option>
                        <option value="hybrid" <?= $status == 'hybrid' ? 'selected' : '' ?>>Open Access (Hybrid)</option>
                        <option value="bronze" <?= $status == 'bronze' ? 'selected' : '' ?>>Open Access (Bronze)</option>
                    </select>
                    <label for="oa_status" class="<?= $labelClass ?>"><?= $label ?></label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "online-ahead-of-print":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="online-ahead-of-print">
                    <input type="hidden" name="values[epub]" value="0">
                    <div class="custom-checkbox <?= isset($_GET['epub']) ? 'text-danger' : '' ?>" id="epub-div">
                        <input type="checkbox" id="epub" value="1" name="values[epub]" <?= (!isset($_GET['epub']) && $this->val('epub', false)) ? 'checked' : '' ?>>
                        <label for="epub"><?= $label ?></label>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "correction":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="correction">
                    <input type="hidden" name="values[correction]" value="false">
                    <div class="custom-checkbox" id="correction-div">
                        <input type="checkbox" id="correction" value="true" name="values[correction]" <?= $this->val('correction', false) ? 'checked' : '' ?>>
                        <label for="correction"><?= $label ?></label>
                    </div>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "scientist":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="scientist">
                    <select class="form-control" id="username" name="values[user]" <?= $labelClass ?> autocomplete="off">
                        <?php
                        foreach ($this->userlist as $j) { ?>
                            <option value="<?= $j['username'] ?>" <?= $j['username'] == ($this->form['user'] ?? $this->user) ? 'selected' : '' ?>><?= $j['last'] ?>, <?= $j['first'] ?></option>
                        <?php } ?>
                    </select>
                    <label class="<?= $labelClass ?> element-author" for="username">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "scope":
                $scope = $this->val('scope', false);
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="scope">
                    <select class="form-control" id="scope" name="values[scope]" <?= $labelClass ?> autocomplete="off">
                        <option value="local" <?= $scope == 'local' ? 'selected' : '' ?>><?= t('activities.local') ?></option>
                        <option value="regional" <?= $scope == 'regional' ? 'selected' : '' ?>><?= t('activities.regional') ?></option>
                        <option value="national" <?= $scope == 'national' ? 'selected' : '' ?>><?= t('activities.national') ?></option>
                        <option value="international" <?= $scope == 'international' ? 'selected' : '' ?>><?= t('activities.international') ?></option>
                    </select>
                    <label class="<?= $labelClass ?>" for="scope">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "role":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="role">
                    <input type="text" class="form-control" id="role" value="<?= $this->val('role') ?>" name="values[role]" <?= $labelClass ?> placeholder="role">
                    <label class="<?= $labelClass ?>" for="role">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "license":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="license">
                    <input type="text" class="form-control" id="license" value="<?= $this->val('license') ?>" name="values[license]" <?= $labelClass ?> placeholder="license">
                    <label class="<?= $labelClass ?>" for="license">
                        <?= $label ?>
                    </label>

                    <small class="help-text">
                        <?= t('activities.if_applicable_enter') ?>
                        <a href="https://opensource.org/licenses/" target="_blank" rel="noopener noreferrer"><?= t('activities.spdx_id_from') ?> OSI</a>
                        <?= t('activities.or_cc_license_from') ?>
                        <a href="https://creativecommons.org/share-your-work/cclicenses/" target="_blank" rel="noopener noreferrer">Creative Commons</a>.
                        <?= t('activities.text_d75d1ca8cc') ?>.
                    </small>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "review-type":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="review-type">
                    <input type="text" class="form-control" id="review-type" value="<?= $this->val('review-type', 'Begutachtung eines Forschungsantrages') ?>" name="values[review-type]" <?= $labelClass ?> placeholder="review-type">
                    <label class=" <?= $labelClass ?>" for="review-type">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "editorial":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="editorial">
                    <input type="text" class="form-control" <?= $labelClass ?> name="values[editor_type]" id="editor_type" value="<?= $this->val('editor_type') ?>" placeholder="Guest Editor for Research Topic 'XY'" placeholder="editor_type">
                    <label for="editor_type" class=" <?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "political_consultation":
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="political_consultation">
                    <select type="text" class="form-control" <?= $labelClass ?> name="values[political_consultation]" id="political_consultation">
                        <?php if (!$req) { ?>
                            <option value="" <?= empty($this->val('political_consultation')) ? 'selected' : '' ?>><?= t('activities.no_political_consultation') ?></option>
                        <?php }
                        $val = $this->val('political_consultation', null);
                        $vocab = $Vocabulary->getValues('political_consultation');
                        foreach ($vocab as $v) { ?>
                            <option value="<?= $v['id'] ?>" <?= $v['id'] == $val ? 'selected' : '' ?>><?= lang($v['en'], $v['de'] ?? null) ?></option>
                        <?php } ?>
                    </select>

                    <label for="political_consultation" class="<?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "organization":
            case "organizations":
            ?>
                <div class="data-module col-sm-<?= $width ?>" data-module="<?= e($module) ?>">
                    <?php
                    $orgField = [
                        'field' => $module, 'multiple' => $module === 'organizations',
                        'value' => $this->form[$module] ?? null, 'label' => $label,
                        'required' => $req || !empty($props['required']), 'database' => $this->DB->db,
                        'suggestions' => $this->entity === 'cooperations' ? [] : $this->getSuggestedOrgs($module),
                    ];
                    include BASEPATH . '/components/organization-field.php';
                    ?>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case "projects":
                $projects = $this->val('projects', []);
                $projects = DB::doc2Arr($projects);
            ?>
                <div class="data-module col-sm-<?= $width ?> <?= $req ? 'required' : '' ?>" data-module="projects">
                    <label for="project" class="floating-title <?= $labelClass ?>"><?= $label ?></label>
                    <?php
                    $full_permission = $Settings->hasPermission('projects.edit') || $Settings->hasPermission('projects.connect');
                    $filter = [];
                    if (!$full_permission) {
                        // make sure to include currently selected projects
                        $filter = ['$or' => [['persons.user' => $_SESSION['username']], ['_id' => ['$in' => $projects ?? []]]]];
                    }
                    $project_list = $this->DB->db->projects->find($filter, [
                        'projection' => ['_id' => 1, 'name' => 1, 'title' => 1, 'title_de' => 1, 'internal_number' => 1],
                        'sort' => ['name.en' => 1]
                    ])->toArray();
                    ?>

                    <!-- make sure that empty projects are saved as well -->
                    <input type="hidden" name="values[projects]" value="">
                    <table class="table">
                        <tbody id="project-list"><?php
                                                    foreach ($projects ?? [] as $i => $con) {
                                                        if (empty($con)) continue;
                                                        if (is_string($con))
                                                            $con = DB::to_ObjectID($con);
                                                        $p = $this->DB->db->projects->findOne(['_id' => $con]);
                                                        if (empty($p)) continue;
                                                    ?>
                                <tr id="project-<?= $con ?>">
                                    <td class="w-full">
                                        <input type="hidden" name="values[projects][]" value="<?= $p['_id'] ?>">
                                        <b><?= localized($p['name'] ?? '') ?></b>
                                        <br>
                                        <span class="text-muted">
                                            <?= localized($p['title'] ?? '') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">
                                    <b>
                                        <?= t('activities.connect_a_project') ?>:
                                    </b>
                                    <div class="input-group">
                                        <select id="project-select" class="form-control" placeholder="<?= t('forms.project_select') ?>">
                                            <option value=""><?= t('forms.project_select') ?></option>
                                            <?php
                                            foreach ($project_list as $s) { ?>
                                                <option value="<?= $s['_id'] ?>"><?= e(localized($s['name'] ?? '')) ?>: <?= e(strip_tags(localized($s['title'] ?? ''))) ?> <?= isset($s['internal_number']) ? ('(ID ' . e($s['internal_number']) . ')') : '' ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <?php if ($full_permission) { ?>
                                        <small class="text-muted">
                                            <i class="ph ph-info"></i>
                                            <?= t('common.note_only_projects_are_shown_here_you_cannot_connect_proposals') ?>
                                        </small>
                                    <?php } else { ?>
                                        <small class="text-muted">
                                            <i class="ph ph-info"></i>
                                            <?= t('projects.note_only_your_own_projects_are_shown_here_you_cannot_connect_proposals') ?>
                                        </small>
                                    <?php } ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>


                    <script>
                        function addProjectRow(projectId = null, projectName = null) {
                            const row = $('<tr>')
                            console.log(projectId);
                            if (!projectId) projectId = $('#project-select').val();
                            if (!projectName) projectName = $('#project-select option:selected').text();

                            if (!projectId) {
                                alert('<?= t('forms.project_select') ?>');
                                return;
                            }
                            // check if project already exists
                            if ($('#project-list').find(`#project-${projectId}`).length > 0) {
                                // toastError('<?= t('common.this_project_is_already_connected') ?>');
                                return;
                            }
                            row.append(`<td class="w-full">
                                <input type="hidden" name="values[projects][]" value="${projectId}">
                                <b>${projectName}</b>
                                </td>
                                `);
                            row.append(`<td>
                                <button class="btn danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                            </td>`);
                            row.attr('id', `project-${projectId}`);
                            $('#project-list').append(row)

                            // reset selectize
                            var control = $('#project-select')[0].selectize;
                            control.clear();
                        }

                        $("#project-select").selectize({
                            onChange: function(value) {
                                if (!value.length) return;
                                addProjectRow(value, $("#project-select option[value='" + value + "']").text());
                            }
                        });
                    </script>

                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;

            case 'tags':
                if (!$Settings->featureEnabled('tags')) break;
                $all_tags = $Settings->get('tags') ?? [];
                $tags = DB::doc2Arr($this->form['tags'] ?? []);
                $all_tags = array_values(array_unique(array_merge(DB::doc2Arr($all_tags), $tags)));
            ?>
                <div class="data-module col-sm-<?= $width ?> <?= $req ? 'required' : '' ?>" data-module="tags">
                    <input type="hidden" name="values[tags]" value="">
                    <label for="tag-select" class="floating-title <?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <select class="form-control" name="values[tags][]" id="tag-select" multiple <?= $labelClass ?> autocomplete="off">
                        <?php
                        foreach ($all_tags as $val) {
                            $selected = in_array($val, $tags);
                        ?>
                            <option <?= ($selected ? 'selected' : '') ?> value="<?= e($val) ?>"><?= e($val) ?></option>
                        <?php
                        }
                        ?>
                    </select>
                </div>
                <script>
                    $('#tag-select').multiSelect({
                        noneText: '<?= t('activities.no_tags_selected') ?>',
                        allText: '<?= t('activities.all_tags') ?>',
                    });
                </script>
            <?php
                break;

            case 'funding_type': // funding_type
                $val = $this->val('funding_type', null);
            ?>
                <div class="data-module floating-form col-sm-<?= $width ?>" data-module="funding_type">
                    <select class="form-control" name="values[funding_type]" id="funding_type" <?= $labelClass ?> autocomplete="off">
                        <?php
                        $vocab = $Vocabulary->getValues('funding-type');
                        foreach ($vocab as $v) { ?>
                            <option value="<?= $v['id'] ?>" <?= $v['id'] == $val ? 'selected' : '' ?>><?= lang($v['en'], $v['de'] ?? null) ?></option>
                        <?php } ?>
                    </select>
                    <label for="funding_type" class=" <?= $labelClass ?>">
                        <?= $label ?>
                    </label>
                    <?= $this->render_help($help) ?>
                </div>
            <?php
                break;


            default:
            ?>
                <div class="data-module alert danger col-sm-<?= $width ?>">
                    <?= t('activities.module_module_is_not_defined', replace: ['module' => $module]) ?>
                </div>
<?php
                break;
        }
    }
}
