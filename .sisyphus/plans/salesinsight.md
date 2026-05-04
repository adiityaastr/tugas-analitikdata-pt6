# SalesInsight — Data Visualization Platform

## TL;DR

> **Quick Summary**: Build a Laravel 13 data visualization app that imports Indonesian sales/rainfall Excel data into MySQL and presents it via interactive charts (line chart for sales trends, bar charts for event and rainfall impact), with server-side AJAX filtering and per-chart PNG/PDF/CSV export.
>
> **Deliverables**:
> - MySQL database with `sales_data` table and Excel import pipeline
> - Dashboard with 3 interactive Chart.js charts (Blade + Alpine.js)
> - Filterable data table with pagination
> - Server-side date/event/rainfall filtering via AJAX
> - Per-chart export (PNG via Chart.js, CSV via backend streaming, PDF via html2canvas+jsPDF)
> - All UI labels in Bahasa Indonesia
>
> **Estimated Effort**: Medium
> **Parallel Execution**: YES - 4 waves
> **Critical Path**: Task 1 → Task 2 → Task 3 → Task 4 → Task 6 → Task 10 → Task 11 → F1-F4

---

## Context

### Original Request
Build SalesInsight, a Laravel-based data visualization platform for Business Analysts to import sales datasets (CSV/Excel) into MySQL, visualize trends via interactive charts, filter data by date/event/rainfall, and export visualizations to PDF/PNG/CSV.

### Interview Summary
**Key Discussions**:
- **Frontend**: Blade + Alpine.js + Chart.js (confirmed over Inertia/Vue)
- **Auth**: No auth — single-user app (confirmed)
- **Filtering**: Server-side AJAX (confirmed, necessary for future scale)
- **Export**: Per-chart export buttons (confirmed over dashboard export)
- **UI Language**: Bahasa Indonesia (confirmed, matching dataset)
- **Tests**: No automated tests — agent-executed QA only (confirmed)
- **Dataset**: 121 rows × 5 columns (Hari, Tanggal, Kegiatan, Curah Hujan mm, Penjualan pcs)
- **Import**: maatwebsite/excel with WithCustomValueBinder for mixed-type rainfall column

**Research Findings**:
- maatwebsite/excel ^3.1.68 required for Laravel 13 compatibility
- Chart.js instance MUST be kept outside Alpine reactive scope (use `let chart;`)
- Dataset has mixed types in rainfall column (59 int + 62 string cells)
- No year/month column — must synthesize `date` during import
- Month 4 has data gap (days 9-16 missing) — handle with Chart.js spanGaps: false

### Metis Review
**Identified Gaps** (all addressed):
- Mixed-type rainfall column → WithCustomValueBinder for float coercion
- No year/month in dataset → synthesize `date` from row order (starting 2024-01-01)
- maatwebsite header normalization → map columns by INDEX, not heading name
- Month 4 data gap → spanGaps: false (show gap honestly, don't interpolate)
- 81.8% event days → imbalanced but acceptable; show mean+median
- APP_KEY not generated → must run key:generate in setup
- SQLite→MySQL switch → update .env before migrations

---

## Work Objectives

### Core Objective
Build a complete Laravel 13 data visualization application that imports Indonesian sales/rainfall Excel data, displays it in an interactive dashboard with 3 chart types, supports server-side filtering, and provides per-chart export.

### Concrete Deliverables
- `database/migrations/*_create_sales_data_table.php` — sales_data table migration
- `app/Models/SalesData.php` — Eloquent model
- `app/Imports/SalesDataImport.php` — Excel import with type coercion
- `app/Filters/SalesDataFilter.php` — Filter class with __invoke pattern
- `app/Http/Controllers/SalesDataController.php` — Main controller (dashboard + API)
- `app/Http/Controllers/ExportController.php` — Export controller (PNG/CSV/PDF)
- `routes/web.php` — Updated routes
- `resources/views/dashboard.blade.php` — Main dashboard layout
- `resources/views/components/chart-card.blade.php` — Reusable chart card component
- `resources/views/components/data-table.blade.php` — Paginated data table component
- `resources/js/app.js` — Alpine.js + Chart.js initialization
- All UI labels in Bahasa Indonesia

### Definition of Done
- [ ] `php artisan migrate` succeeds with MySQL connection
- [ ] Importing `Dataset.xlsx` creates 121 rows in `sales_data` table
- [ ] Dashboard loads with 3 Chart.js charts (line + 2 bar) and data table
- [ ] Filtering by date/event/rainfall updates charts via AJAX without page reload
- [ ] Each chart has PNG, CSV, and PDF export buttons that work
- [ ] Re-importing replaces data (count stays 121, not 242)
- [ ] All UI labels in Bahasa Indonesia

### Must Have
- Excel/CSV import with type coercion for mixed-type rainfall column
- Date synthesis during import (row order → sequential dates starting 2024-01-01)
- 3 interactive Chart.js charts: sales trends line, event impact bar, rainfall impact bar
- Server-side AJAX filtering (date range, event presence, rainfall threshold)
- Paginated data table (25 rows/page)
- Per-chart export (PNG, CSV, PDF)
- All UI in Bahasa Indonesia
- Configurable rainfall threshold for high/low comparison
- Truncate+insert on re-import with confirmation dialog

### Must NOT Have (Guardrails)
- No authentication or user management system
- No star schema or dimension tables — single `sales_data` table is sufficient
- No WithChunkReading or ShouldQueue for import (121 rows is trivially fast)
- No wkhtmltopdf or dompdf — client-side html2canvas + jsPDF for PDF export
- No real-time updates, WebSocket, or polling features
- No `this.chart` in Alpine.js (causes reactive proxy issues with Chart.js)
- No mapping import columns by maatwebsite-normalized heading names (fragile)
- No interpolation of missing data points in Month 4 gap
- No hardcoded rainfall threshold — make it configurable in filter UI
- No AI-slop patterns: no excessive comments, no generic names, no over-abstraction

---

## Verification Strategy (MANDATORY)

> **ZERO HUMAN INTERVENTION** — ALL verification is agent-executed. No exceptions.

### Test Decision
- **Infrastructure exists**: YES (PHPUnit configured in composer.json)
- **Automated tests**: None — no unit/integration tests per user decision
- **Framework**: PHPUnit (available but unused per user choice)
- **Agent-Executed QA**: ALWAYS (primary verification method for all tasks)

### QA Policy
Every task includes agent-executed QA scenarios.
Evidence saved to `.sisyphus/evidence/task-{N}-{scenario-slug}.{ext}`.

- **Frontend/UI**: Use Playwright (playwright skill) — Navigate, interact, assert DOM, screenshot
- **API/Backend**: Use Bash (curl / php artisan tinker) — Send requests, assert status + response
- **Database**: Use Bash (php artisan tinker) — Query counts, verify data integrity
- **Import**: Use Bash — Upload file via curl, verify row counts and type coercion

---

## Execution Strategy

### Parallel Execution Waves

```
Wave 1 (Start Immediately - foundation):
├── Task 1: Environment setup + package installation [quick]
├── Task 2: Database migration + SalesData model [quick]
└── Task 3: SalesData filter class [quick]

Wave 2 (After Wave 1 - core logic):
├── Task 4: Excel import with type coercion (depends: 1, 2) [deep]
├── Task 5: Controllers + API routes (depends: 2, 3) [unspecified-high]
└── Task 6: Dashboard layout + Blade scaffold (depends: 1) [visual-engineering]

Wave 3 (After Wave 2 - charts + table):
├── Task 7: Line chart — sales trends (depends: 5, 6) [visual-engineering]
├── Task 8: Bar chart — event impact (depends: 5, 6) [visual-engineering]
├── Task 9: Bar chart — rainfall impact (depends: 5, 6) [visual-engineering]
└── Task 10: Data table + AJAX filtering (depends: 5, 6) [unspecified-high]

Wave 4 (After Wave 3 - export + polish):
├── Task 11: Export — PNG, CSV, PDF (depends: 7, 8, 9) [unspecified-high]
└── Task 12: Indonesian localization + UI polish (depends: 6-10) [visual-engineering]

Wave FINAL (After ALL tasks — 4 parallel reviews):
├── Task F1: Plan compliance audit (oracle)
├── Task F2: Code quality review (unspecified-high)
├── Task F3: Real manual QA (unspecified-high + playwright)
└── Task F4: Scope fidelity check (deep)
→ Present results → Get explicit user okay
```

### Dependency Matrix

| Task | Depends On | Blocks |
|------|-----------|--------|
| 1 | - | 4, 6 |
| 2 | 1 | 4, 5 |
| 3 | - | 5 |
| 4 | 1, 2 | 11 |
| 5 | 2, 3 | 7, 8, 9, 10 |
| 6 | 1 | 7, 8, 9, 10, 12 |
| 7 | 5, 6 | 11, 12 |
| 8 | 5, 6 | 11, 12 |
| 9 | 5, 6 | 11, 12 |
| 10 | 5, 6 | 12 |
| 11 | 7, 8, 9 | - |
| 12 | 6-10 | - |

### Agent Dispatch Summary

- **Wave 1**: 3 tasks — T1 `quick`, T2 `quick`, T3 `quick`
- **Wave 2**: 3 tasks — T4 `deep`, T5 `unspecified-high`, T6 `visual-engineering`
- **Wave 3**: 4 tasks — T7 `visual-engineering`, T8 `visual-engineering`, T9 `visual-engineering`, T10 `unspecified-high`
- **Wave 4**: 2 tasks — T11 `unspecified-high`, T12 `visual-engineering`
- **FINAL**: 4 tasks — F1 `oracle`, F2 `unspecified-high`, F3 `unspecified-high`, F4 `deep`

---

## TODOs

- [ ] 1. Environment Setup + Package Installation

  **What to do**:
  - Update `.env` from SQLite to MySQL: set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=salesinsight`, `DB_USERNAME=root`, `DB_PASSWORD=` (or user's MySQL credentials)
  - Run `php artisan key:generate` to set APP_KEY
  - Install composer package: `composer require maatwebsite/excel:^3.1.68`
  - Install npm packages: `npm install alpinejs chart.js html2canvas jspdf`
  - Update `resources/js/app.js` to import and initialize Alpine.js and Chart.js:
    ```js
    import Alpine from 'alpinejs';
    import Chart from 'chart.js/auto';
    window.Alpine = Alpine;
    window.Chart = Chart;
    Alpine.start();
    ```
  - Verify `vite.config.js` already includes TailwindCSS v4 plugin (it does)
  - Update `resources/css/app.css` to add any custom chart card styles if needed (keep minimal)

  **Must NOT do**:
  - Do NOT install wkhtmltopdf or dompdf
  - Do NOT install Inertia.js or Vue
  - Do NOT install PHPUnit test files
  - Do NOT modify composer.json manually — use `composer require`

  **Recommended Agent Profile**:
  - **Category**: `quick`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES
  - **Parallel Group**: Wave 1 (with Tasks 2, 3)
  - **Blocks**: Tasks 4, 6
  - **Blocked By**: None

  **References**:
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\.env.example` — Current env template showing SQLite config to replace
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\composer.json` — Current composer config to install maatwebsite/excel into
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\package.json` — Current npm config to install Alpine/Chart.js/html2canvas/jsPDF into
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\vite.config.js` — Vite config with TailwindCSS v4 already set up
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\resources\js\app.js` — Currently empty (`//`), needs Alpine+Chart.js imports
  - Metis research: maatwebsite/excel ^3.1.68 required for Laravel 13 compatibility

  **Acceptance Criteria**:
  - [ ] `php artisan key:generate` succeeds and `.env` has `APP_KEY` set
  - [ ] `.env` contains `DB_CONNECTION=mysql` (not sqlite)
  - [ ] `composer show maatwebsite/excel` returns version 3.1.x
  - [ ] `npm ls alpinejs chart.js html2canvas jspdf` shows all 4 packages
  - [ ] `resources/js/app.js` imports Alpine and Chart.js

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Environment packages installed correctly
    Tool: Bash
    Preconditions: Working directory is project root
    Steps:
      1. Run: php artisan key:generate --ansi
      2. Run: grep DB_CONNECTION .env
      3. Run: composer show maatwebsite/excel | grep versions
      4. Run: npm ls alpinejs chart.js html2canvas jspdf 2>/dev/null | grep -E "alpinejs|chart.js|html2canvas|jspdf"
      5. Run: cat resources/js/app.js
    Expected Result: APP_KEY set, DB_CONNECTION=mysql, maatwebsite 3.1.x, all 4 npm packages present, app.js has Alpine+Chart imports
    Failure Indicators: APP_KEY empty, DB_CONNECTION=sqlite, package not found, missing imports
    Evidence: .sisyphus/evidence/task-1-env-setup.txt

  Scenario: MySQL connection works
    Tool: Bash
    Preconditions: MySQL server running with salesinsight database
    Steps:
      1. Run: php artisan migrate:status
    Expected Result: Migration table created successfully, no connection errors
    Failure Indicators: "Connection refused", "Access denied", "Unknown database"
    Evidence: .sisyphus/evidence/task-1-mysql-connection.txt
  ```

  **Commit**: YES (group with Tasks 2, 3)
  - Message: `feat(setup): add MySQL config, packages, and foundation`
  - Files: `.env`, `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `resources/js/app.js`
  - Pre-commit: `php artisan config:clear`

- [ ] 2. Database Migration + SalesData Model

  **What to do**:
  - Create migration: `php artisan make:migration create_sales_data_table`
  - Define the schema:
    ```php
    $table->id();
    $table->date('date');                    // synthesized from row order during import
    $table->tinyUnsignedInteger('day_of_week');  // 0=Sun, 1=Mon, ..., 6=Sat
    $table->tinyUnsignedInteger('day_of_month'); // 1-31
    $table->boolean('has_event')->default(false); // Kegiatan 0/1
    $table->decimal('rainfall_mm', 6, 1)->default(0); // Curah Hujan, up to 9999.9
    $table->unsignedInteger('sales_qty')->default(0);  // Penjualan in pieces
    $table->timestamps();

    $table->index('date');
    $table->index('has_event');
    $table->index('rainfall_mm');
    ```
  - Create `app/Models/SalesData.php` Eloquent model:
    - Set `$table = 'sales_data'`
    - Set `$fillable = ['date', 'day_of_week', 'day_of_month', 'has_event', 'rainfall_mm', 'sales_qty']`
    - Cast `date` as `date`, `has_event` as `boolean`, `rainfall_mm` as `decimal:6,1`, `sales_qty` as `integer`
    - Add scope for date range: `scopeDateBetween($query, $start, $end)`
    - Add scope for event: `scopeHasEvent($query, $hasEvent)`
    - Add scope for rainfall: `scopeRainfallAbove($query, $threshold)`
  - Run `php artisan migrate`

  **Must NOT do**:
  - Do NOT create dimension tables (star schema overkill for this dataset)
  - Do NOT add user_id or authentication-related columns
  - Do NOT add soft deletes (not needed for this use case)
  - Do NOT use FLOAT for monetary/rainfall — use DECIMAL for precision

  **Recommended Agent Profile**:
  - **Category**: `quick`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES
  - **Parallel Group**: Wave 1 (with Tasks 1, 3)
  - **Blocks**: Tasks 4, 5
  - **Blocked By**: None (but migration requires MySQL connection from Task 1)

  **References**:
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\app\Models\User.php` — Laravel model pattern to follow
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\database\migrations\` — Existing migration pattern
  - Metis analysis: Schema requires `date` (DATE type synthesized from row order), `day_of_week`, `day_of_month`, `has_event` (BOOLEAN), `rainfall_mm` (DECIMAL 6,1 for type-safe coercion), `sales_qty` (INT UNSIGNED)

  **Acceptance Criteria**:
  - [ ] `php artisan migrate` succeeds
  - [ ] `sales_data` table exists with columns: id, date, day_of_week, day_of_month, has_event, rainfall_mm, sales_qty, created_at, updated_at
  - [ ] `php artisan tinker --execute="App\Models\SalesData::create(['date'=>'2024-01-01','day_of_week'=>1,'day_of_month'=>1,'has_event'=>false,'rainfall_mm'=>0,'sales_qty'=>0])"` succeeds

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Migration creates correct table schema
    Tool: Bash
    Preconditions: MySQL connection configured (Task 1)
    Steps:
      1. Run: php artisan migrate --force
      2. Run: php artisan tinker --execute="echo implode(', ', Schema::getColumnListing('sales_data'))"
    Expected Result: Column list includes: id, date, day_of_week, day_of_month, has_event, rainfall_mm, sales_qty, created_at, updated_at
    Failure Indicators: "Column not found", missing columns, wrong types
    Evidence: .sisyphus/evidence/task-2-migration-schema.txt

  Scenario: Model create and read works with correct type casting
    Tool: Bash
    Steps:
      1. Run: php artisan tinker --execute="App\Models\SalesData::create(['date'=>'2024-01-01','day_of_week'=>1,'day_of_month'=>1,'has_event'=>false,'rainfall_mm'=>12.5,'sales_qty'=>100])"
      2. Run: php artisan tinker --execute="$s=App\Models\SalesData::first(); echo get_class($s->date).'|'.gettype($s->has_event).'|'.gettype($s->rainfall_mm).'|'.gettype($s->sales_qty);"
      3. Run: php artisan tinker --execute="App\Models\SalesData::query()->delete();"
    Expected Result: Date is Carbon object, has_event is boolean, rainfall_mm is string (decimal), sales_qty is integer. Row count returns to 0 after delete.
    Failure Indicators: Wrong types, create fails, delete fails
    Evidence: .sisyphus/evidence/task-2-model-casting.txt
  ```

  **Commit**: YES (group with Tasks 1, 3)
  - Message: `feat(setup): add MySQL config, packages, and foundation`
  - Files: `database/migrations/*_create_sales_data_table.php`, `app/Models/SalesData.php`

- [ ] 3. SalesData Filter Class

  **What to do**:
  - Create `app/Filters/SalesDataFilter.php` with `__invoke` pattern:
    ```php
    class SalesDataFilter
    {
        public function __construct(
            private ?string $startDate = null,
            private ?string $endDate = null,
            private ?bool $hasEvent = null,
            private ?float $rainfallThreshold = null,
        ) {}

        public function __invoke(Builder $query): Builder
        {
            return $query
                ->when($this->startDate, fn($q) => $q->whereDate('date', '>=', $this->startDate))
                ->when($this->endDate, fn($q) => $q->whereDate('date', '<=', $this->endDate))
                ->when($this->hasEvent !== null, fn($q) => $q->where('has_event', $this->hasEvent))
                ->when($this->rainfallThreshold !== null, function($q) {
                    return $this->rainfallThreshold > 0
                        ? $q->where('rainfall_mm', '>', $this->rainfallThreshold)
                        : $q->where('rainfall_mm', '<=', abs($this->rainfallThreshold));
                });
        }
    }
    ```
  - The rainfall threshold logic: positive value = "above threshold" (high rainfall), negative value = "at or below threshold" (low rainfall). The default threshold is 10mm (configurable in UI).
  - Create `app/Filters/RainfallClassification.php` helper:
    ```php
    class RainfallClassification
    {
        public static function classify(float $rainfall, float $threshold = 10.0): string
        {
            return $rainfall > $threshold ? 'tinggi' : 'rendah';  // Indonesian: high/low
        }

        public static function averageByCategory(Illuminate\Database\Eloquent\Builder $query, float $threshold = 10.0): array
        {
            return [
                'rendah' => (clone $query)->where('rainfall_mm', '<=', $threshold)->avg('sales_qty'),
                'tinggi' => (clone $query)->where('rainfall_mm', '>', $threshold)->avg('sales_qty'),
            ];
        }
    }
    ```

  **Must NOT do**:
  - Do NOT use query scopes on the model for complex multi-parameter filtering — use invokable Filter class
  - Do NOT hard-code the rainfall threshold (10mm) — make it a parameter with default
  - Do NOT create scope methods that duplicate the filter class logic

  **Recommended Agent Profile**:
  - **Category**: `quick`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES
  - **Parallel Group**: Wave 1 (with Tasks 1, 2)
  - **Blocks**: Task 5
  - **Blocked By**: None

  **References**:
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\app\Models\User.php` — Laravel model pattern (for reference on naming conventions)
  - Laravel docs: Filter class with `__invoke` pattern — `Builder $query->tap(new SalesDataFilter(...))`
  - Metis research: Use `when()` for conditional filtering, `__invoke` pattern from Laravel docs

  **Acceptance Criteria**:
  - [ ] `app/Filters/SalesDataFilter.php` exists and accepts all 4 filter parameters
  - [ ] `app/Filters/RainfallClassification.php` exists with `classify()` and `averageByCategory()` methods
  - [ ] Filter correctly chains all conditions using `when()`

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Filter class works with all parameters
    Tool: Bash
    Preconditions: SalesData table exists with sample data (can use tinker create)
    Steps:
      1. php artisan tinker --execute="App\Models\SalesData::create(['date'=>'2024-01-01','day_of_week'=>1,'day_of_month'=>1,'has_event'=>true,'rainfall_mm'=>15.5,'sales_qty'=>200])"
      2. php artisan tinker --execute="App\Models\SalesData::create(['date'=>'2024-01-02','day_of_week'=>2,'day_of_month'=>2,'has_event'=>false,'rainfall_mm'=>2.1,'sales_qty'=>50])"
      3. php artisan tinker --execute="App\Models\SalesData::tap(new App\Filters\SalesDataFilter(startDate:'2024-01-01', endDate:'2024-01-01'))->count()"
      4. php artisan tinker --execute="App\Models\SalesData::tap(new App\Filters\SalesDataFilter(hasEvent:true))->count()"
      5. php artisan tinker --execute="App\Models\SalesData::tap(new App\Filters\SalesDataFilter(rainfallThreshold:10.0))->count()"
      6. php artisan tinker --execute="App\Models\SalesData::query()->delete();"
    Expected Result: Step 3 returns 1, Step 4 returns 1, Step 5 returns 1 (only rainfall > 10). Step 6 cleans up.
    Failure Indicators: Wrong counts, filter not applying conditions, method not found
    Evidence: .sisyphus/evidence/task-3-filter-class.txt

  Scenario: RainfallClassification helper works
    Tool: Bash
    Steps:
      1. php artisan tinker --execute="echo App\Filters\RainfallClassification::classify(15.5, 10.0);"
      2. php artisan tinker --execute="echo App\Filters\RainfallClassification::classify(2.1, 10.0);"
    Expected Result: Step 1 outputs "tinggi", Step 2 outputs "rendah"
    Failure Indicators: Wrong classification, method not found
    Evidence: .sisyphus/evidence/task-3-rainfall-classification.txt
  ```

  **Commit**: YES (group with Tasks 1, 2)
  - Message: `feat(setup): add MySQL config, packages, and foundation`
  - Files: `app/Filters/SalesDataFilter.php`, `app/Filters/RainfallClassification.php`

- Files: `app/Filters/SalesDataFilter.php`, `app/Filters/RainfallClassification.php`

- [ ] 4. Excel Import with Type Coercion

  **What to do**:
  - Create `app/Imports/SalesDataImport.php` implementing `ToCollection`, `WithHeadingRow`, `WithBatchInserts`:
    ```php
    class SalesDataImport implements ToCollection, WithHeadingRow, WithBatchInserts
    {
        public function batchSize(): int { return 50; }
        
        public function collection(Collection $rows)
        {
            // CRITICAL: Map by INDEX position, not heading name,
            // because maatwebsite normalizes headers like 
            // "Curah Hujan (mm)" → "curah_hujan_mm" which is fragile
            
            $startDate = Carbon::parse('2024-01-01'); // Synthesized start date
            $data = [];
            foreach ($rows as $index => $row) {
                $data[] = [
                    'date'          => $startDate->copy()->addDays($index)->format('Y-m-d'),
                    'day_of_week'   => (int) $row[0],     // Hari (0-6)
                    'day_of_month'  => (int) $row[1],     // Tanggal (1-31)
                    'has_event'     => (bool) $row[2],    // Kegiatan (0/1)
                    'rainfall_mm'   => (float) $row[3],   // Curah Hujan — CRITICAL: coerce mixed types to float
                    'sales_qty'     => (int) $row[4],      // Penjualan
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];
            }
            SalesData::truncate(); // Truncate before insert (replace, not append)
            SalesData::insert($data);
        }
    }
    ```
  - Create `app/Http/Controllers/ImportController.php` with `upload()` method:
    - Validate uploaded file (xlsx, xls, csv, max 10MB)
    - Call `Excel::import(new SalesDataImport, $file)`
    - Return redirect with success message including row count
  - Add route: `Route::post('/import', [ImportController::class, 'upload'])->name('import.upload');`

  **Must NOT do**:
  - Do NOT use `WithChunkReading` — 121 rows is trivially fast synchronously
  - Do NOT use `ShouldQueue` — unnecessary overhead for 121 rows
  - Do NOT map columns by maatwebsite-normalized heading names — use index position (`$row[0]`, `$row[1]`, etc.)
  - Do NOT append data on re-import — always truncate + insert
  - Do NOT use a custom ValueBinder class — coerce types inline with `(float)` and `(int)` casts
  - Do NOT forget to handle the mixed-type rainfall column — every value MUST be cast to `(float)`

  **Recommended Agent Profile**:
  - **Category**: `deep`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: NO
  - **Parallel Group**: Wave 2 (sequential with Task 5, parallel with Task 2 completion)
  - **Blocks**: Task 11
  - **Blocked By**: Tasks 1, 2

  **References**:
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\Dataset.xlsx` — Source data file with 121 rows, 5 columns ("Hari", "Tanggal", "Kegiatan", "Curah Hujan (mm)", "Penjualan (pcs)")
  - `app/Models/SalesData.php` — Model created in Task 2, target for insert
  - `app/Filters/SalesDataFilter.php` — Filter class created in Task 3
  - Metis research: maatwebsite/excel ^3.1.68 required, `WithHeadingRow` + `WithBatchInserts` with batch size 50
  - CRITICAL: rainfall column has 59 int + 62 string cells — MUST cast all to `(float)`
  - CRITICAL: No year/month in dataset — synthesize `date` column from row order starting 2024-01-01

  **Acceptance Criteria**:
  - [ ] Importing `Dataset.xlsx` creates exactly 121 rows in `sales_data` table
  - [ ] `rainfall_mm` column stores floats correctly (e.g., 1.4 not "1.4")
  - [ ] `date` column contains synthesized dates starting from 2024-01-01
  - [ ] Re-importing the same file still results in 121 rows (not 242)
  - [ ] Upload validation rejects non-xlsx/xls/csv files

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Import Dataset.xlsx successfully
    Tool: Bash
    Preconditions: MySQL connection active, sales_data table exists
    Steps:
      1. Copy Dataset.xlsx to storage: php artisan storage:link (if not linked)
      2. Run: php artisan tinker --execute="Excel::import(new App\Imports\SalesDataImport, 'D:\\web_analitik_pt6\\curah-hujan-app-pt6\\Dataset.xlsx')"
      3. Run: php artisan tinker --execute="echo App\Models\SalesData::count();"
      4. Run: php artisan tinker --execute="$r=App\Models\SalesData::where('rainfall_mm',1.4)->first(); echo $r?'OK rain='.$r->rainfall_mm:'FAIL';"
      5. Run: php artisan tinker --execute="echo App\Models\SalesData::first()->date;"
    Expected Result: Step 3 outputs 121, Step 4 outputs "OK rain=1.4", Step 5 shows a date like "2024-01-01"
    Failure Indicators: Wrong count, rainfall stored as string, date is null
    Evidence: .sisyphus/evidence/task-4-import-success.txt

  Scenario: Re-import replaces data (no duplicates)
    Tool: Bash
    Preconditions: Data already imported (121 rows)
    Steps:
      1. Run: php artisan tinker --execute="Excel::import(new App\Imports\SalesDataImport, 'D:\\web_analitik_pt6\\curah-hujan-app-pt6\\Dataset.xlsx')"
      2. Run: php artisan tinker --execute="echo App\Models\SalesData::count();"
    Expected Result: Count is 121 (not 242)
    Failure Indicators: Count is 242 (data appended instead of replaced)
    Evidence: .sisyphus/evidence/task-4-import-replace.txt

  Scenario: Mixed-type rainfall values are stored as floats
    Tool: Bash
    Preconditions: Data imported
    Steps:
      1. Run: php artisan tinker --execute="echo App\Models\SalesData::where('rainfall_mm','15.2')->count() + App\Models\SalesData::where('rainfall_mm',0)->count();"
      2. Run: php artisan tinker --execute="$r=App\Models\SalesData::where('rainfall_mm','>',0)->first(); echo gettype($r->rainfall_mm);"
    Expected Result: Both string and int rainfall sources are stored correctly as floats
    Failure Indicators: Type errors, missing values, string storage
    Evidence: .sisyphus/evidence/task-4-type-coercion.txt
  ```

  **Commit**: YES (group with Task 5)
  - Message: `feat(core): add import, controller, and route scaffolding`
  - Files: `app/Imports/SalesDataImport.php`, `app/Http/Controllers/ImportController.php`, `routes/web.php`

- [ ] 5. Controllers + API Routes

  **What to do**:
  - Create `app/Http/Controllers/SalesDataController.php` with methods:
    - `dashboard()` — Returns main dashboard view with initial chart data
    - `apiIndex(Request $request)` — Returns paginated, filtered JSON data for AJAX
    - `apiChartData(Request $request)` — Returns aggregated data for charts (sales trend, event impact, rainfall impact)
  - Create `app/Http/Controllers/ExportController.php` with methods:
    - `exportCsv(Request $request)` — Streams CSV with filtered data
    - `exportPng(Request $request)` — Returns chart image data (endpoint for client-side PNG)
    - `exportPdf(Request $request)` — Returns PDF-ready HTML view
  - Update `routes/web.php`:
    ```php
    Route::get('/', [SalesDataController::class, 'dashboard'])->name('dashboard');
    Route::post('/import', [ImportController::class, 'upload'])->name('import.upload');
    Route::get('/api/sales-data', [SalesDataController::class, 'apiIndex'])->name('api.sales-data');
    Route::get('/api/chart-data', [SalesDataController::class, 'apiChartData'])->name('api.chart-data');
    Route::get('/export/csv', [ExportController::class, 'exportCsv'])->name('export.csv');
    ```
  - `apiChartData()` must return 3 datasets in one response:
    - `sales_trend`: `[{date, sales_qty}]` sorted by date
    - `event_impact`: `{with_event: {avg, median, count}, without_event: {avg, median, count}}`
    - `rainfall_impact`: `{high: {avg, median, count, threshold}, low: {avg, median, count, threshold}}`
  - Apply `SalesDataFilter` via `$query->tap(new SalesDataFilter(...))` in both `apiIndex` and `apiChartData`

  **Must NOT do**:
  - Do NOT add authentication middleware
  - Do NOT create API token authentication
  - Do NOT use `Route::apiResource` — these are web routes with API-style responses
  - Do NOT duplicate filter logic — use the Filter class from Task 3

  **Recommended Agent Profile**:
  - **Category**: `unspecified-high`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: NO
  - **Parallel Group**: Wave 2 (after Tasks 2, 3)
  - **Blocks**: Tasks 7, 8, 9, 10
  - **Blocked By**: Tasks 2, 3

  **References**:
  - `app/Models/SalesData.php` — Eloquent model with scopes (Task 2)
  - `app/Filters/SalesDataFilter.php` — Filter class with `__invoke` (Task 3)
  - `app/Filters/RainfallClassification.php` — Helper for rainfall categorization (Task 3)
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\routes\web.php` — Current routes (single welcome route)
  - Laravel docs: `$query->tap(new Filter(...))` pattern for applying filter classes

  **Acceptance Criteria**:
  - [ ] `php artisan route:list` shows: GET /, POST /import, GET /api/sales-data, GET /api/chart-data, GET /export/csv
  - [ ] `curl http://localhost:8000/api/sales-data` returns paginated JSON
  - [ ] `curl http://localhost:8000/api/chart-data` returns JSON with `sales_trend`, `event_impact`, `rainfall_impact` keys
  - [ ] Filter parameters work: `?start_date=2024-01-01&has_event=1&rainfall_threshold=10`

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: API endpoints return correct response structure
    Tool: Bash
    Preconditions: Data imported (121 rows), app server running
    Steps:
      1. Run: curl -s http://localhost:8000/api/sales-data | python -m json.tool | head -20
      2. Run: curl -s http://localhost:8000/api/chart-data | python -m json.tool | head -20
      3. Run: curl -s "http://localhost:8000/api/sales-data?has_event=1" | python -m json.tool | head -5
      4. Run: curl -s "http://localhost:8000/api/chart-data?start_date=2024-01-01&end_date=2024-01-31" | python -m json.tool | head -5
    Expected Result: Step 1 has paginated data with keys (data, current_page, total), Step 2 has sales_trend/event_impact/rainfall_impact, Steps 3-4 return filtered data
    Failure Indicators: 404, 500, missing keys, unfiltered data
    Evidence: .sisyphus/evidence/task-5-api-endpoints.txt

  Scenario: Filtering works correctly
    Tool: Bash
    Steps:
      1. curl -s "http://localhost:8000/api/sales-data?has_event=1&per_page=5" | python -m json.tool
      2. Verify all returned rows have has_event=true
      3. curl -s "http://localhost:8000/api/chart-data?rainfall_threshold=10" | python -m json.tool
      4. Verify rainfall_impact.high.threshold is 10 and values are calculated
    Expected Result: Filtered results match filter criteria, chart data properly split by event/rainfall
    Failure Indicators: Unfiltered data returned, wrong calculation, threshold not applied
    Evidence: .sisyphus/evidence/task-5-filtering.txt
  ```

  **Commit**: YES (group with Task 4)
  - Message: `feat(core): add import, controller, and route scaffolding`
  - Files: `app/Http/Controllers/SalesDataController.php`, `app/Http/Controllers/ExportController.php`, `routes/web.php`

- [ ] 6. Dashboard Layout + Blade Scaffolding

  **What to do**:
  - Create main layout: `resources/views/layouts/app.blade.php`
    - HTML5 boilerplate with TailwindCSS v4, Alpine.js, Chart.js, proper meta tags
    - Navigation bar with app title "SalesInsight" in Indonesian
    - Content yield (`@yield('content')`)
  - Create dashboard view: `resources/views/dashboard.blade.php`
    - Import form with file input (accept .xlsx,.xls,.csv) and submit button ("Unggah Data" in Indonesian)
    - 3 chart card containers (placeholder canvases):
      - "Tren Penjualan" (Sales Trends) — line chart placeholder
      - "Dampak Kegiatan" (Event Impact) — bar chart placeholder
      - "Dampak Curah Hujan" (Rainfall Impact) — bar chart placeholder
    - Filter form section (placeholder):
      - Date range (start/end date inputs)
      - Event filter (dropdown: Semua/Dengan Kegiatan/Tanpa Kegiatan)
      - Rainfall threshold (number input, default 10mm)
      - "Terapkan Filter" (Apply Filter) button
    - Data table placeholder (will be implemented in Task 10)
  - Create chart card Blade component: `resources/views/components/chart-card.blade.php`
    - Card wrapper with title slot, canvas slot, export buttons slot
    - Export buttons: PNG, CSV, PDF icons with Indonesian labels
  - All labels in Indonesian (Bahasa Indonesia)
  - Use TailwindCSS v4 utility classes for styling

  **Must NOT do**:
  - Do NOT implement chart JavaScript yet (Tasks 7-9)
  - Do NOT implement AJAX filtering yet (Task 10)
  - Do NOT implement export handlers yet (Task 11)
  - Do NOT use Inertia.js or Vue — Blade + Alpine only
  - Do NOT hard-code CSS — use Tailwind utilities only

  **Recommended Agent Profile**:
  - **Category**: `visual-engineering`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES (independent of Tasks 4, 5)
  - **Parallel Group**: Wave 2
  - **Blocks**: Tasks 7, 8, 9, 10, 12
  - **Blocked By**: Task 1 (needs npm packages installed)

  **References**:
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\resources\views\welcome.blade.php` — Current default Blade template pattern
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\vite.config.js` — Vite config with TailwindCSS v4 plugin
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\resources\js\app.js` — Alpine.js + Chart.js imports (Task 1)
  - `D:\web_analitik_pt6\curah-hujan-app-pt6\resources\css\app.css` — TailwindCSS entry point
  - Indonesian labels: "Unggah Data" (Upload Data), "Tren Penjualan" (Sales Trends), "Dampak Kegiatan" (Event Impact), "Dampak Curah Hujan" (Rainfall Impact), "Terapkan Filter" (Apply Filter), "Semua" (All), "Dengan Kegiatan" (With Event), "Tanpa Kegiatan" (Without Event), "Curah Hujan Tinggi" (High Rainfall), "Curah Hujan Rendah" (Low Rainfall)

  **Acceptance Criteria**:
  - [ ] `resources/views/layouts/app.blade.php` exists with Tailwind + Alpine + Chart.js includes
  - [ ] `resources/views/dashboard.blade.php` exists with import form, 3 chart card placeholders, filter form
  - [ ] `resources/views/components/chart-card.blade.php` exists as a Blade component
  - [ ] `curl http://localhost:8000/` returns HTML with Indonesian labels visible

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Dashboard loads with correct structure
    Tool: Bash (curl) + visual check via Playwright
    Preconditions: App server running, data imported
    Steps:
      1. curl -s http://localhost:8000/ | grep -c "Tren Penjualan"
      2. curl -s http://localhost:8000/ | grep -c "Dampak Kegiatan"
      3. curl -s http://localhost:8000/ | grep -c "Dampak Curah Hujan"
      4. curl -s http://localhost:8000/ | grep -c "Unggah Data"
      5. curl -s http://localhost:8000/ | grep -c "Terapkan Filter"
    Expected Result: Each grep returns count >= 1 (all Indonesian labels present)
    Failure Indicators: Label not found, English labels instead of Indonesian
    Evidence: .sisyphus/evidence/task-6-dashboard-structure.txt

  Scenario: Dashboard renders visually correct
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Take screenshot of full dashboard
      3. Verify 3 chart card containers exist (CSS selector: .chart-card or equivalent)
      4. Verify file upload input exists with accept=".xlsx,.xls,.csv"
      5. Verify filter form with date inputs and dropdown exists
    Expected Result: Dashboard shows import form, 3 chart cards, filter section, all in Indonesian
    Failure Indicators: Missing elements, English labels, broken layout
    Evidence: .sisyphus/evidence/task-6-dashboard-screenshot.png
  ```

  **Commit**: YES (separate from Tasks 4, 5)
  - Message: `feat(ui): add dashboard layout and blade scaffolding`
  - Files: `resources/views/layouts/app.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/components/chart-card.blade.php`

- Files: `resources/views/layouts/app.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/components/chart-card.blade.php`

- [ ] 7. Line Chart — Sales Trends (Tren Penjualan)

  **What to do**:
  - Add Alpine.js component for the sales trend line chart in `resources/views/dashboard.blade.php` or a dedicated Blade partial
  - Initialize Chart.js line chart with:
    - X-axis: dates (formatted as "1 Jan", "2 Jan", etc. in Indonesian locale)
    - Y-axis: sales quantity (Penjualan)
    - Line color: blue (#3B82F6)
    - `spanGaps: false` to honor Month 4 data gap (days 9-16 missing)
  - Load initial data from `@json($salesTrend)` passed from controller
  - On filter change, fetch via AJAX from `/api/chart-data?start_date=...&end_date=...` and call `chart.destroy()` then recreate (NOT `chart.update()`, because axis may change)
  - Chart instance MUST be stored outside Alpine reactive scope: `let salesChart;` in `x-data` init method
  - Update `SalesDataController::dashboard()` to pass `$salesTrend` data to view
  - Title: "Tren Penjualan" with subtitle showing date range

  **Must NOT do**:
  - Do NOT use `this.chart` inside Alpine `x-data` — causes reactive proxy issues
  - Do NOT interpolate missing data points (Month 4 gap) — let Chart.js spanGaps: false handle it
  - Do NOT store chart instance in Alpine reactive data
  - Do NOT hard-code data in JavaScript — always fetch from API

  **Recommended Agent Profile**:
  - **Category**: `visual-engineering`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES (with Tasks 8, 9)
  - **Parallel Group**: Wave 3
  - **Blocks**: Task 11
  - **Blocked By**: Tasks 5, 6

  **References**:
  - `resources/views/dashboard.blade.php` — Dashboard layout from Task 6
  - `resources/views/components/chart-card.blade.php` — Chart card component from Task 6
  - `app/Http/Controllers/SalesDataController.php` — Controller with `apiChartData()` from Task 5
  - Chart.js docs: Line chart config, `spanGaps: false` (default), destroy+recreate pattern
  - Metis research: Keep Chart.js instance outside Alpine scope, use `chart.destroy()` before recreating

  **Acceptance Criteria**:
  - [ ] Line chart renders on dashboard with correct data
  - [ ] Chart title "Tren Penjualan" is visible
  - [ ] X-axis shows dates, Y-axis shows sales quantity
  - [ ] Data gap (Month 4 days 9-16) is visible as a break in the line
  - [ ] Filter changes update chart via AJAX without page reload

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Line chart renders with correct data
    Tool: Playwright
    Preconditions: Data imported, app server running
    Steps:
      1. Navigate to http://localhost:8000/
      2. Wait for chart canvas to render (selector: canvas or #salesTrendChart)
      3. Take screenshot
      4. Use JavaScript evaluation: verify Chart.js instance exists and has data points
      5. Verify chart title contains "Tren Penjualan"
    Expected Result: Line chart visible with 121 data points, title in Indonesian
    Failure Indicators: Empty canvas, no chart rendered, English title, wrong data count
    Evidence: .sisyphus/evidence/task-7-sales-trend-chart.png

  Scenario: Chart updates on filter change
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Set start_date to 2024-01-01 and end_date to 2024-01-31
      3. Click "Terapkan Filter"
      4. Wait for chart to update (2 second timeout)
      5. Evaluate JS: verify chart data only includes January dates
      6. Take screenshot
    Expected Result: Chart shows only January data, X-axis limited to Jan dates
    Failure Indicators: Chart unchanged, full 121 points still shown, page reload instead of AJAX
    Evidence: .sisyphus/evidence/task-7-filter-update.png

  Scenario: Data gap is visible (Month 4)
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Evaluate JS: check that chart dataset has null/undefined values in Month 4 range
    Expected Result: Line chart shows a visible gap/break around Month 4, Days 9-16
    Failure Indicators: Line connects continuously through gap (interpolation)
    Evidence: .sisyphus/evidence/task-7-gap-visibility.png
  ```

  **Commit**: YES (group with Tasks 8, 9, 10)
  - Message: `feat(charts): add interactive charts and data table`
  - Files: `resources/views/dashboard.blade.php`, `resources/js/app.js` (or chart-specific JS)

- [ ] 8. Bar Chart — Event Impact (Dampak Kegiatan)

  **What to do**:
  - Add Alpine.js component for the event impact bar chart
  - Initialize Chart.js bar chart with:
    - Two bars: "Dengan Kegiatan" (With Event, green #10B981) and "Tanpa Kegiatan" (Without Event, red #EF4444)
    - Y-axis: average sales quantity (rata-rata penjualan)
    - Display both average AND median on tooltip
    - Label count as subtitle: "n=99 dengan kegiatan, n=22 tanpa kegiatan"
    - Note: data is imbalanced (81.8% event vs 18.2% no-event), make this visible in the UI
  - Load initial data from `@json($eventImpact)` from controller
  - On filter change, fetch via AJAX from `/api/chart-data`
  - Chart instance outside Alpine scope: `let eventChart;`
  - Title: "Dampak Kegiatan terhadap Penjualan" with count labels

  **Must NOT do**:
  - Do NOT use `this.chart` inside Alpine `x-data`
  - Do NOT hide the sample size imbalance — show counts prominently
  - Do NOT calculate averages on the frontend — use server-side data from `apiChartData`

  **Recommended Agent Profile**:
  - **Category**: `visual-engineering`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES (with Tasks 7, 9)
  - **Parallel Group**: Wave 3
  - **Blocks**: Task 11
  - **Blocked By**: Tasks 5, 6

  **References**:
  - Same as Task 7 references
  - `app/Filters/RainfallClassification.php` — Pattern for classification logic (Task 3)
  - Dataset: 99 rows with events (81.8%), 22 rows without events (18.2%) — show counts

  **Acceptance Criteria**:
  - [ ] Bar chart renders with 2 bars: "Dengan Kegiatan" and "Tanpa Kegiatan"
  - [ ] Y-axis shows average sales (rata-rata)
  - [ ] Count labels ("n=99" and "n=22") are visible
  - [ ] Filter changes update chart via AJAX

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Event impact bar chart renders correctly
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Verify canvas element exists for event chart
      3. Take screenshot
      4. Evaluate JS: verify Chart.js instance has 2 data points (with event, without event)
      5. Verify "Dengan Kegiatan" and "Tanpa Kegiatan" labels visible
    Expected Result: 2 bars rendered with correct labels in Indonesian
    Failure Indicators: Missing bars, English labels, wrong data
    Evidence: .sisyphus/evidence/task-8-event-impact.png

  Scenario: Event chart shows correct averages
    Tool: Bash
    Steps:
      1. curl -s http://localhost:8000/api/chart-data | python -m json.tool
      2. Verify event_impact.with_event.avg > 0 and event_impact.without_event.avg >= 0
      3. Verify event_impact.with_event.count equals 99 (approximately) and event_impact.without_event.count equals 22 (approximately)
    Expected Result: With-event avg sales ~155, without-event avg sales ~27, counts match dataset
    Failure Indicators: Wrong averages, wrong counts, JSON parse errors
    Evidence: .sisyphus/evidence/task-8-event-data.txt
  ```

  **Commit**: YES (group with Tasks 7, 9, 10)
  - Message: `feat(charts): add interactive charts and data table`

- [ ] 9. Bar Chart — Rainfall Impact (Dampak Curah Hujan)

  **What to do**:
  - Add Alpine.js component for the rainfall impact bar chart
  - Initialize Chart.js bar chart with:
    - Two bars: "Curah Hujan Tinggi" (High Rainfall, blue #3B82F6) and "Curah Hujan Rendah" (Low Rainfall, yellow #F59E0B)
    - Y-axis: average sales quantity
    - Rainfall threshold default: 10mm (configurable via filter)
    - Display both average AND median on tooltip
    - Show threshold value and count labels: "n=X tinggi (>10mm), n=Y rendah (≤10mm)"
  - Load initial data from `@json($rainfallImpact)` from controller
  - On filter change (including threshold change), fetch via AJAX from `/api/chart-data?rainfall_threshold=...`
  - Chart instance outside Alpine scope: `let rainfallChart;`
  - Title: "Dampak Curah Hujan terhadap Penjualan"
  - Add threshold input to filter form: number input with default 10mm, label "Ambang Batas Curah Hujan (mm)"

  **Must NOT do**:
  - Do NOT hard-code the 10mm threshold — make it configurable
  - Do NOT use `this.chart` inside Alpine `x-data`
  - Do NOT calculate averages on the frontend

  **Recommended Agent Profile**:
  - **Category**: `visual-engineering`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: YES (with Tasks 7, 8)
  - **Parallel Group**: Wave 3
  - **Blocks**: Task 11
  - **Blocked By**: Tasks 5, 6

  **References**:
  - Same as Task 7 references
  - `app/Filters/RainfallClassification.php` — Rainfall classification helper (Task 3): `classify()` and `averageByCategory()`
  - Dataset: using 10mm threshold → ~37% high, ~63% low rainfall days

  **Acceptance Criteria**:
  - [ ] Bar chart renders with "Curah Hujan Tinggi" and "Curah Hujan Rendah" bars
  - [ ] Threshold input (default 10mm) is visible in filter form
  - [ ] Changing threshold updates chart via AJAX
  - [ ] Count labels show sample sizes for each category

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Rainfall impact bar chart renders correctly
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Verify canvas element exists for rainfall chart
      3. Take screenshot
      4. Verify "Curah Hujan Tinggi" and "Curah Hujan Rendah" labels visible
      5. Verify threshold input shows default value 10
    Expected Result: 2 bars rendered with Indonesian labels, threshold input shows 10
    Failure Indicators: Missing bars, English labels, no threshold input
    Evidence: .sisyphus/evidence/task-9-rainfall-impact.png

  Scenario: Threshold change updates chart
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Change threshold input from 10 to 20
      3. Click "Terapkan Filter"
      4. Wait for chart update (2s timeout)
      5. Take screenshot
      6. Verify chart labels reflect >20mm threshold
    Expected Result: Chart updates with new threshold, counts change, bars resize
    Failure Indicators: Chart unchanged after filter, threshold ignored
    Evidence: .sisyphus/evidence/task-9-threshold-change.png
  ```

  **Commit**: YES (group with Tasks 7, 8, 10)
  - Message: `feat(charts): add interactive charts and data table`

- [ ] 10. Data Table + AJAX Filtering

  **What to do**:
  - Create `resources/views/components/data-table.blade.php` Blade component:
    - Sortable columns: Tanggal, Hari, Kegiatan, Curah Hujan, Penjualan
    - Column headers in Indonesian: "Tanggal", "Hari", "Kegiatan", "Curah Hujan (mm)", "Penjualan (pcs)"
    - Paginated at 25 rows per page using Laravel `paginate(25)`
    - Day-of-week display mapping: 0→Minggu, 1→Senin, 2→Selasa, 3→Rabu, 4→Kamis, 5→Jumat, 6→Sabtu
    - Event display: 1→"Ya" (Yes), 0→"Tidak" (No)
    - Alternating row colors for readability
  - Update filter form in dashboard:
    - Date range: two date inputs (Dari/Tanggal Mulai and Sampai/Tanggal Akhir)
    - Event filter: dropdown with options "Semua" (All), "Dengan Kegiatan" (With Event), "Tanpa Kegiatan" (Without Event)
    - Rainfall threshold: number input (default 10mm) — labeled "Ambang Batas Curah Hujan (mm)"
    - "Terapkan Filter" (Apply) button and "Reset" button
  - Implement AJAX filtering:
    - On filter submit, fetch from `/api/sales-data?...` and re-render table
    - On filter submit, also fetch `/api/chart-data?...` and update all 3 charts
    - Use Alpine.js `x-on:submit.prevent` to prevent page reload
    - Show loading indicator (spinner) during AJAX requests
  - Wire up filter form to all 3 charts and data table simultaneously

  **Must NOT do**:
  - Do NOT use full page reload for filtering — Alpine.js AJAX only
  - Do NOT show raw numeric day-of-week (0-6) — display Indonesian day names
  - Do NOT show raw 0/1 for events — display "Ya"/"Tidak"
  - Do NOT fetch data separately per chart — single `/api/chart-data` endpoint returns all 3 datasets
  - Do NOT implement sorting yet (nice-to-have, out of scope)

  **Recommended Agent Profile**:
  - **Category**: `unspecified-high`
  - **Skills**: []

  **Parallelization**:
  - **Can Run In Parallel**: NO
  - **Parallel Group**: Wave 3 (can start alongside chart tasks since it uses same controller but different UI)
  - **Blocks**: Task 12
  - **Blocked By**: Tasks 5, 6

  **References**:
  - `resources/views/dashboard.blade.php` — Main dashboard (Task 6)
  - `app/Http/Controllers/SalesDataController.php` — Controller with `apiIndex()` and `apiChartData()` (Task 5)
  - `app/Filters/SalesDataFilter.php` — Filter class (Task 3)
  - Indonesian day names: 0=Minggu, 1=Senin, 2=Selasa, 3=Rabu, 4=Kamis, 5=Jumat, 6=Sabtu
  - Indonesian labels: "Dari" (From), "Sampai" (To), "Semua" (All), "Dengan Kegiatan" (With Event), "Tanpa Kegiatan" (Without Event), "Terapkan Filter" (Apply Filter), "Reset" (Reset)

  **Acceptance Criteria**:
  - [ ] Data table displays 25 rows per page with Indonesian column headers
  - [ ] Day-of-week displayed as Indonesian names (Minggu, Senin, etc.)
  - [ ] Events displayed as "Ya"/"Tidak" not 0/1
  - [ ] Filter form submits via AJAX without page reload
  - [ ] All 3 charts update simultaneously when filters change
  - [ ] Pagination works correctly

  **QA Scenarios (MANDATORY)**:

  ```
  Scenario: Data table displays with Indonesian labels
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Verify table headers: "Tanggal", "Hari", "Kegiatan", "Curah Hujan (mm)", "Penjualan (pcs)"
      3. Verify first row shows Indonesian day name (e.g., "Selasa" not "2")
      4. Verify event column shows "Ya" or "Tidak" (not 0/1)
      5. Verify pagination shows 25 rows per page
    Expected Result: Table with Indonesian headers, day names, event labels, 25 rows visible
    Failure Indicators: English headers, numeric day/event values, wrong row count
    Evidence: .sisyphus/evidence/task-10-data-table.png

  Scenario: AJAX filtering updates table and charts
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Select "Dengan Kegiatan" from event dropdown
      3. Click "Terapkan Filter"
      4. Wait for update (2s timeout)
      5. Verify table only shows rows where Kegiatan = "Ya"
      6. Verify all 3 charts have updated data
      7. Click "Reset"
      8. Verify all data is shown again
    Expected Result: Filtered view shows only event rows, charts reflect filtered data, reset restores full view
    Failure Indicators: Page reload, table unchanged, charts unchanged, reset doesn't work
    Evidence: .sisyphus/evidence/task-10-ajax-filtering.png

  Scenario: Pagination works correctly
    Tool: Playwright
    Steps:
      1. Navigate to http://localhost:8000/
      2. Verify page 1 shows 25 rows
      3. Click page 2
      4. Verify next 25 rows shown (rows 26-50)
      5. Verify total count display shows 121 rows
    Expected Result: 5 pages total (25+25+25+25+21), correct row count
    Failure Indicators: All 121 rows on one page, wrong row counts, pagination links broken
    Evidence: .sisyphus/evidence/task-10-pagination.png
  ```

  **Commit**: YES (group with Tasks 7, 8, 9)
  - Message: `feat(charts): add interactive charts and data table`
  - Files: `resources/views/dashboard.blade.php`, `resources/views/components/data-table.blade.php`, `resources/js/app.js`

---

## Final Verification Wave (MANDATORY — after ALL implementation tasks)

> 4 review agents run in PARALLEL. ALL must APPROVE. Present consolidated results to user and get explicit "okay" before completing.

- [ ] F1. **Plan Compliance Audit** — `oracle`
  Read the plan end-to-end. For each "Must Have": verify implementation exists (read file, curl endpoint, run command). For each "Must NOT Have": search codebase for forbidden patterns — reject with file:line if found. Check evidence files exist in .sisyphus/evidence/. Compare deliverables against plan.
  Output: `Must Have [N/N] | Must NOT Have [N/N] | Tasks [N/N] | VERDICT: APPROVE/REJECT`

- [ ] F2. **Code Quality Review** — `unspecified-high`
  Run `php artisan route:list` + `php artisan migrate:status`. Review all changed files for: `as any`/`@ts-ignore` equivalents in PHP, empty catches, dump/dd/dd_var_dump left in code, commented-out code, unused imports. Check AI slop: excessive comments, over-abstraction, generic names ($data/$result/$item/$temp). Verify no `this.chart` in Alpine scope.
  Output: `Routes [N] | Migrations [PASS/FAIL] | Files [N clean/N issues] | VERDICT`

- [ ] F3. **Real Manual QA** — `unspecified-high` (+ `playwright` skill)
  Start from clean state. Execute EVERY QA scenario from EVERY task. Test cross-task integration: import → filter → chart update → export. Test edge cases: empty state, re-import, filter with no results. Save screenshots to `.sisyphus/evidence/final-qa/`.
  Output: `Scenarios [N/N pass] | Integration [N/N] | Edge Cases [N tested] | VERDICT`

- [ ] F4. **Scope Fidelity Check** — `deep`
  For each task: read "What to do", read actual diff. Verify 1:1 — everything in spec was built (no missing), nothing beyond spec was built (no creep). Check "Must NOT do" compliance. Detect cross-task contamination.
  Output: `Tasks [N/N compliant] | Contamination [CLEAN/N issues] | Unaccounted [CLEAN/N files] | VERDICT`

---

## Commit Strategy

- **Wave 1**: `feat(setup): add MySQL config, packages, and foundation` — .env, composer.json, package.json, migrations, model, filter
- **Wave 2**: `feat(core): add import, controller, and layout scaffolding` — import class, controller, routes, dashboard layout
- **Wave 3**: `feat(charts): add interactive charts and data table` — chart implementations, table, AJAX filtering
- **Wave 4**: `feat(export): add chart export and localization` — export buttons, Indonesian labels, PDF/PNG/CSV

---

## Success Criteria

### Verification Commands
```bash
php artisan migrate:status          # All migrations applied
php artisan tinker --execute="App\Models\SalesData::count()"  # Returns 121 after import
php artisan tinker --execute="App\Models\SalesData::where('rainfall_mm', 1.4)->first()->rainfall_mm"  # Returns 1.4 (float)
php artisan route:list              # Shows all CRUD + export routes
curl http://localhost:8000/         # Dashboard loads with 3 canvas elements
curl http://localhost:8000/api/sales-data  # Returns JSON with 121 rows
curl http://localhost:8000/api/sales-data?has_event=1  # Returns filtered JSON
```

### Final Checklist
- [ ] All "Must Have" present
- [ ] All "Must NOT Have" absent
- [ ] Dashboard renders 3 charts with Indonesian labels
- [ ] Filtering works via AJAX without page reload
- [ ] Each chart has working PNG, CSV, PDF export
- [ ] Re-import replaces data (121 rows, not 242)
- [ ] Rainfall threshold is configurable in UI