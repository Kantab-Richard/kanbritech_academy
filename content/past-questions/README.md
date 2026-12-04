# Past-question papers

Edit `catalogue.json` to manage the BECE and WAEC archives independently of
school classes. The included subject lists are editable starters. No exam
papers or published years are included initially.

The BECE catalogue has the 21 user-supplied subject and language options.
The WAEC catalogue has 58 user-supplied subject options across eight groups.
A subject's optional `group` field controls its programme heading on the
exam's subject directory. Groups organise browsing; they do not enforce
registration requirements or programme combinations.

Inside an exam's `subjects`, each subject defines `title`, `icon`, `color`, and
`years`. Papers are grouped by year and version, so School and Private papers
can coexist for the same subject, year, and paper type:

```json
"2023": {
  "school": {
    "objectives": {"file": "waec/mathematics/2023/school/objectives.txt"},
    "theory": {"file": "waec/mathematics/2023/school/theory.txt"}
  },
  "private": {
    "objectives": {"file": "waec/mathematics/2023/private/objectives.txt"},
    "theory": {"file": "waec/mathematics/2023/private/theory.txt"}
  }
}
```

The learner page labels each version as, for example, “2026 School” or
“2026 Private.” Existing papers without a separate version entry are treated
as School papers. The admin paper editor requires a School or Private choice
and allows both versions to use the same year and Objectives/Theory type.
When editing an existing paper, changing the version reclassifies it while
retaining its questions and file.

Create the referenced text files underneath this folder and put the actual
questions, options, and instructions in them. Paths are relative to this
folder. Only `.txt` files inside it are read; PHP and HTML are not executed.
Alternatively, use `{"content": "Paper text here"}` for a paper. Line breaks
are preserved and text is escaped when displayed.

A paper appears when it has nonempty text, a structured question file, or a valid source link. Set `"is_active": false`
inside a paper to hide it while preparing it. An exam year appears only when
at least one paper is available. The top BECE and WAEC menus show direct
subject links, grouped by subject category or programme. The exam-year
selector shows available years, and the subject sidebar shows its years in
descending order, with Objectives and Theory underneath. A missing half of
an available year shows an explicit not-added message.

Subject links keep the selected year if that subject has it, otherwise they
open the subject's latest available year. All paper URLs keep the exam,
subject, year, and paper type so they can be bookmarked.

Example URL after adding a paper:
`/past-questions?exam=bece&subject=mathematics&year=2023&paper=theory`.

The top menu, year selector, sidebar, and reader update from this catalogue
without editing PHP or creating database records. Add WAEC electives by
adding more subjects under `exams.waec.subjects`.

## Source links

A paper can link to an external source instead of copying its questions:

```json
"objectives": {
  "source_url": "https://example.com/paper/",
  "source_name": "Source website"
}
```

Use HTTPS links without embedded credentials. A source-only entry makes the
year selectable and opens a clearly labelled source link in the reader; it
does not import or cache the external question text. Source details can also
accompany an existing text paper for attribution.

## Structured imported questions

WAEC Mathematics 2025 now uses `waec/mathematics/2025/objectives.json` and
`waec/mathematics/2025/theory.json`, transcribed from the supplied PDF. Its
catalogue entries use `questions_file` instead of external website links.
The supplied document contains 23 objective questions and 8 theory questions;
its missing Section B questions are not invented.

A question file has a `questions` array with numbered `prompt` strings,
optional `options` keyed A–D, `parts` (including nested subparts), a `section`,
and a local `diagram` containing `src` and `alt`. Optional `source_note` and
per-question `note` fields describe issues in a source. The original source
question numbering and answer-choice order are preserved. Imported source
content does not automatically generate answer keys. For objective practice,
an independently checked `answer` (A–D) and original worked `solution` can be
added to each question. `marking_unavailable` explains why a question cannot
be marked automatically. The June 2025 questions have worked explanations;
Question 17 is excluded from automatic marking because its source wording
refers to an unlabelled point. These explanations are not an official marking
scheme.

Text is escaped. The supported inline tokens are `\frac{numerator}{denominator}`,
`\sup{exponent}`, and `\sub{subscript}`; fractions render as native MathML.
Diagrams are stored under `public/assets/images/past-questions/` and served
locally. No external maths scripts or third-party page embeds are needed.

## Scanned 2026 booklets

The October 22 batch includes:

| Subject | Objectives available | Theory questions |
| --- | ---: | ---: |
| Mathematics (SC402102) | 50 | Not supplied |
| Physics | 50 | 12 |
| Chemistry | 50 | 5 |
| Social Studies | 50 | Not supplied |
| English Language | 110, including alternatives | Not supplied |

English candidates answer 50 Language questions and 30 Literature questions,
choosing one 10-question set in each of Prose, Drama and Poetry. Both African
and Non-African alternatives are retained. Internal number values are unique;
display_number retains printed alternative numbers 51–80. Named contexts
preserve shared extracts and the cloze passage; section titles and instructions
keep the alternative sets distinct. The \u{underlined words} token preserves
tested words without accepting raw HTML. Tables use headers and rows.

The scanned Mathematics booklet has a different question and option order
from the earlier website export. It is now the active 2026 paper; the earlier
version remains in waec/mathematics/2026/objectives-previous-import.json.
The scan supplies the missing geometry and resolves the pie-chart wording.
Only supplied theory papers are added; none are inferred for the other subjects.
Candidate cover-sheet details are excluded. The repeated Physics objective
page is imported once. Handwritten ticks are not an answer key.

Rebuild typed objectives with .tools/build-batch-2026.py, then append the
English Literature alternatives with .tools/build-english-literature-2026.py.
The Mathematics scan and essay papers have separate repeatable builders:
.tools/build-scanned-math-2026.py and .tools/build-theory-2026.py.
Run .tools/crop-batch-2026.py to extract the supplied Physics figures.
If temporary scans have been cleaned up, regenerate them first with
.tools/inspect-oct22-scans.py. Source hashes and the per-question review list
are recorded in imports/2026-oct22.json.
Do not run the older website importer over the scanned Mathematics paper.

Answers and worked explanations are study aids, not an official WAEC scheme.
Unverified Literature answers and ambiguous scientific questions retain their
choices with a specific review explanation and disabled automatic marking.
Run php tests/Integration/batch-2026-papers.php for batch integrity checks.
