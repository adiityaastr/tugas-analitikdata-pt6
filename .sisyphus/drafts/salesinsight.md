# Draft: SalesInsight - Data Visualization Platform

## Requirements (confirmed)
- **Core Goal**: Business Analysts need to import sales data (CSV/Excel) and visualize trends, event impact, and rainfall impact
- **Stack**: Laravel 13 (PHP 8.3), MySQL, Vite, TailwindCSS v4
- **Current State**: Fresh Laravel install - no application code exists yet
- **Data Import**: CSV/Excel upload → MySQL database with validation
- **Visualizations**: Line chart (sales trends), Bar chart (event impact), Bar chart (rainfall impact)
- **Filtering**: By date range, event presence, rainfall level (high/low)
- **Export**: PDF, PNG, CSV formats for visualizations

## Technical Decisions
- **Framework**: Laravel 13 (confirmed from composer.json)
- **Frontend**: Blade + Alpine.js + Chart.js ✅ (user confirmed)
- **CSS**: TailwindCSS v4 + Vite (confirmed from package.json/vite.config.js)
- **Database**: Switch from SQLite to MySQL ✅ (PRD requirement)
- **Authentication**: No auth - single user ✅ (user confirmed)
- **Chart library**: Chart.js ✅ (paired with Alpine.js for interactivity)
- **Import library**: maatwebsite/excel ✅ (with WithChunkReading + WithBatchInserts)
- **Filtering**: Server-side AJAX ✅ (user confirmed - necessary for 100k rows)
- **Export**: Individual chart export (PDF, PNG, CSV) ✅ (user confirmed)
- **Filter pattern**: Filter classes with `when()` + `__invoke` pattern (from research)
- **PNG export**: Chart.js `.toBase64Image()` 
- **CSV export**: Backend controller streaming
- **PDF export**: Server-side rendering needed (wkhtmltopdf has Chart.js v3+ incompatibilities)

## Research Findings
- **CONFIRMED**: Completely fresh Laravel 13 install. Zero application code.
- No custom controllers, models, migrations, routes, or Blade templates
- Database: SQLite configured in .env (PRD requires MySQL)
- No api.php routes file exists
- Only default Laravel Vite + TailwindCSS v4 setup
- No chart libraries, Excel parsers, or data viz packages installed
- Project name "curah-hujan" (rainfall in Indonesian) aligns with PRD's rainfall focus
- **maatwebsite/excel**: De-facto standard for Laravel import (150M+ downloads). Use WithChunkReading + WithBatchInserts + ShouldQueue for large files
- **Chart.js + Blade**: Pass JSON-encoded data from controller, render in Blade with `<canvas>` + Alpine.js for reactivity
- **Filter classes**: Use `__invoke` + `when()` pattern from Laravel docs for server-side filtering
- **PNG**: Chart.js `.toBase64Image()` - straightforward
- **CSV**: Backend streaming from controller
- **PDF**: wkhtmltopdf has known incompatibilities with Chart.js v3+ (requires v2.9.x + polyfills). Better: use Puppeteer/headless Chrome or dompdf with server-side rendering
- **Star schema recommended** for MySQL time-series (fact table + dimension tables) but may be overkill for this single-table use case

## Dataset Schema (CONFIRMED from Dataset.xlsx)
**File**: `D:\web_analitik_pt6\curah-hujan-app-pt6\Dataset.xlsx`
**Rows**: 121 | **Columns**: 5

| Column | Indonesian | English | Type | Values/Range |
|--------|-----------|---------|------|-------------|
| Hari | Hari | Day of week | Integer 0-6 | 0=Sun, 1=Mon, ..., 6=Sat |
| Tanggal | Tanggal | Day of month | Integer 1-31 | Day number only, no year/month |
| Kegiatan | Kegiatan | Event flag | Binary 0/1 | 0=no event, 1=has event |
| Curah Hujan (mm) | Curah Hujan | Rainfall | Mixed string/int | 0.0 - 170.6 mm, 36 zeros |
| Penjualan (pcs) | Penjualan | Sales qty | Integer | 0 - 458 pcs, 24 zeros |

**Key observations**:
- Column names in Indonesian - UI should use Indonesian labels
- Rainfall values are mixed types in Excel (strings and ints) - need type coercion on import
- "Tanggal" is day-of-month only (1-31), no year/month - will add auto-increment ID as primary key
- "Kegiatan" is binary (0/1) - no event name, just presence/absence
- "High vs low rainfall" in PRD → threshold comparison (use dataset median/mean)
- 121 rows is small - no heavy optimization needed
- Data likely represents ~4 months of daily observations

## Open Questions
1. ~~DATA SCHEMA~~ → RESOLVED from Dataset.xlsx
2. MySQL vs SQLite for dev: Will use MySQL per PRD, configurable in .env
3. PDF export: Will use dompdf (simpler setup) or client-side html2canvas + jsPDF (no server binary dependency)

## Scope Boundaries
- INCLUDE: Data import (Excel/CSV), data table view, 3 chart types (line sales trend, bar event impact, bar rainfall impact), interactive filtering (date, event, rainfall), per-chart export (PDF, PNG, CSV)
- EXCLUDE: Authentication, role-based access, scheduled imports, real-time updates, multi-user support