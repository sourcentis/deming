# Measurements

## List of measurements {#list}

This screen is used to display the list of measurements and to filter them by:

* domain,

* clause,

* scope,

* planning period,

* measurement status: all, done and to do.

The "Column visibility" button lets you choose the displayed columns, and the "Copy" and "Export"
buttons copy the displayed list or export it to a spreadsheet.

[![Screenshot](images/c1.png)](images/c1.png)

When you click:

* The domain, you arrive at the [security domain display](config.md#domains) screen

* Clause, you arrive at the [security measure display](measures.md#show) screen.

* The date of completion, planning or the date of the next check, you arrive at the [security check display](#show) screen.

## Show a measurement {#show}

This screen contains the information of a measurement:

* The name of a measurement;

* The objective of the measurement;

* Attributes ;

* Data;

* The model ;

* The dates of planning, completion and the date of the next inspection;

* The evidence: a thumbnail for each image and an icon matching the type of the other documents,
  with their size and date. A click on an image or a PDF opens it in a preview window,
  where you can go to the previous or next document and download it.
  A red badge marks an evidence whose file is missing or was altered since it was sent;

* The note assigned to the measurement; and

* The score attributed to the measurement (green, orange or red).

The "Make" and "Plan" buttons are present if this measurement has not yet been carried out.

The "Edit", "Copy", "Delete" and "History" buttons are available if the user is an administrator.

[![Screenshot](images/c2.png)](images/c2.png)

When you click:

* "Make", you are sent to the [measurement completion screen](#make)

* "Plan", you are sent to the [measurement planning screen](#plan)

* "Edit", you are sent to the [measurement edit screen](#edit)

* "Copy", you are sent to the [measurement creation screen](#create), pre-filled with the data of this measurement

* "Delete", the measurement is deleted and you are sent to the [list of measurements](#list).

* "History", you are sent to the [change history](config.md#logs) of this measurement

* "Cancel", you are sent to the [list of measurements](#list)

When the [AI agent](ai.md) is enabled, the robot "AI analysis" icon, at the top right of the screen below the help
button, opens a panel with an AI analysis of the measurement. See [Use the analysis](ai.md#use).

## Create a measurement {#create}

A measurement can be created in three ways:

* From a control: the "Plan" button of the [control display screen](measures.md#plan) creates a new measurement
  pre-filled with the data of the control.

* By copying a measurement: the "Copy" button of the [measurement display screen](#show) opens the creation form
  pre-filled with the data of this measurement.

* Manually: from the [list of measurements](#list), the "New" button opens the creation form.

[![Screenshot](images/c4.png)](images/c4.png)

This screen contains the following fields:

* The associated clause(s);

* The name of the measurement;

* The scope;

* The objective of the measurement;

* The attributes;

* The data to collect;

* The score calculation model;

* The action plan to apply if the measurement fails;

* The planning date and the periodicity; and

* Those responsible for carrying out the measurement.

When you click:

* "Save", the measurement is saved and you are returned to the [list of measurements](#list).

* "Cancel", you are returned to the [list of measurements](#list).

## Edit a measurement {#edit}

This screen allows you to modify the information of an existing measurement.

It is accessible only to users with the **Administrator** role.

In addition to the fields of the [creation](#create) screen, it contains the result of the measurement:
completion date, observations, evidence, note, score and indicator.

When you click:

* "Save", the changes are saved and you are returned to the [measurement display](#show) screen.

* "Cancel", you are returned to the [measurement display](#show) screen.

## Schedule a measurement {#plan}

This screen is used to schedule a measurement.

This screen contains the information of a measurement:

* The name of a measurement;

* The objective of the measurement;

* The date of planification;

* Periodicity ; and

* Those responsible for carrying out the measurements.

[![Screenshot](images/c5.png)](images/c5.png)

When you click:

* "Plan", the planning date, the recurrence and the persons in charge are updated and you are returned to the [display screen of measurements](#show)

* "Unplan", remove the measurement and you are returned to the [List of measurements](#list)

* "Cancel", You are returned to the [measurement display screen](#show)


### Spread the planned dates {#schedule}

The command

    php artisan deming:schedule-controls

spreads the planned dates of the measurements to do evenly over the next 12 months, from today.

By default, it only displays the current and new dates: nothing is saved. With `--force`, the new dates
are saved in a single transaction, and each modified measurement is recorded in the
[logs](config.md#logs) under the user with identifier 1.

#### Options

| Option | Effect |
|--------|--------|
| `--order=interleaved` | Mixes the domains throughout the year (default) |
| `--order=sequential` | Plans the domains one after another |
| `--domain="…"` | Only the measurements linked to this domain (exact title); can be repeated |
| `--scope="…"` | Only the measurements of this scope; can be repeated |
| `--extra-days=N` | Adds N days (0 to 365) to the maximum shift of each measurement (default: 0) |
| `--force` | Saves the new dates |

With `--domain` or `--scope`, only the selected measurements are spread, over the whole 12 months.

#### Choosing the order {#schedule-order}

The dates are spread evenly in both cases. `--order` only decides **which measurement takes which date**.

In both orders, the measurements of a domain follow the clauses of the security measures (`A.5.2` before
`A.5.10`). A measurement linked to several security measures is placed with the first domain and clause.

Example with a domain A of four measurements and a domain B of two, from the first date to the last:

| Order | 1 | 2 | 3 | 4 | 5 | 6 |
|-------|---|---|---|---|---|---|
| `interleaved` | A.1 | B.1 | A.2 | A.3 | B.2 | A.4 |
| `sequential` | A.1 | A.2 | A.3 | A.4 | B.1 | B.2 |

* **`interleaved`**: each domain is spread over the whole year, in proportion to its number of
  measurements. Choose it to cover every domain regularly and to share the work between the teams
  throughout the year.
* **`sequential`**: a domain is finished before the next one starts, in the order of the titles:
  `27001:2022`, then `27001:2022-5`, then `27001:2022-6`. Measurements without a security measure come
  last. Choose it to work on one subject at a time, or when one domain must come before another.

The order is a preference: each measurement must also stay close to its current date (see below). A
measurement may therefore come before or after its place in the order. `--extra-days` gives more room to
follow it.

#### Rules

* Each measurement moves by at most half its periodicity around its current date: ±6 months for an annual
  measurement, ±3 months for a half-yearly one. For an odd number of months, the half is rounded down and
  15 days are added: ±15 days for a monthly measurement.
* `--extra-days=N` adds N days to this limit, before and after, whatever the periodicity. With
  `--extra-days=60`, an annual measurement moves by up to 6 months and 60 days, and a monthly one by up to
  75 days: combine it with `--domain` or `--scope` to limit its effect. The dates stay within the 12 months.
* A date falling on a weekend moves to the next Monday, or to the previous Friday when the Monday is
  outside the allowed range.
* Late measurements, weekly and one-time measurements, those without periodicity or with a periodicity of
  more than 12 months, those planned after the 12 months and those for which no date could be found are not
  moved: they are listed apart.

#### Examples

Display the plan with the domains one after another:

    php artisan deming:schedule-controls --order=sequential

Save this plan:

    php artisan deming:schedule-controls --order=sequential --force

Follow the order more closely, by allowing 60 more days of shift:

    php artisan deming:schedule-controls --order=sequential --extra-days=60

Spread only the measurements of two domains:

    php artisan deming:schedule-controls --domain="27001:2022" --domain="27001:2022-5"

## Making a measurement {#make}

This screen allows you to perform a measurement.

This screen contains:

* The clauses,

* The name of the measurement,

* The objective,

* The input data,

* Completion date, planning date,

* A text area for observations

* A file area for saving evidence (**CTRL+V** can be used to paste a file or screenshot)

* A link to download the measurement sheet,

* The computation model applied,

* The note,

* The score,

* The action plan,

* The date of the next check,

[![Screenshot](images/c3.png)](images/c3.png)

When you click:

* "Make", the measurement is saved and a new measurement is created at the scheduled date

* "Save", the measurement is saved


and you return to the [list of measurements](#list).

## Measurement sheet {#sheet}

The measurement sheet is a word document generated by the application based on the measurement data.

This form allows you to describe the observations made, to add screenshots or tables and to __electronically sign__ the observations.

[![Screenshot](images/report3.png)](images/report3.png)

The measurement sheet can be [adapted](config.md#templates) to match your organization's document model.
